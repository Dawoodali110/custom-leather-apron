<?php
/* Email: SMTP when it's set up in Settings, otherwise the server's own mail(). */
declare(strict_types=1);
if (!defined('CLA_API')) { http_response_code(403); exit; }

$GLOBALS['MAIL_ERROR'] = '';

function send_mail(string $to, string $subject, string $text, ?string $replyTo = null): bool {
    $s = settings();
    $GLOBALS['MAIL_ERROR'] = '';
    if (!valid_email($to)) { $GLOBALS['MAIL_ERROR'] = 'Invalid recipient'; return false; }
    $from = valid_email($s['from_email']) ? $s['from_email'] : 'no-reply@' . preg_replace('/^www\./', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $name = $s['store_name'] ?: 'Custom Leather Apron';
    $rt = $replyTo ?: ($s['reply_to'] ?: $s['notify_email']);
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $subject = str_replace(["\r", "\n"], ' ', $subject);
    if (getenv('CLA_MAIL_LOG')) { // local testing only
        file_put_contents(getenv('CLA_MAIL_LOG'), "TO: $to\nSUBJECT: $subject\n$text\n-----\n", FILE_APPEND);
        if (!$s['smtp_host']) return true;
    }
    if ($s['smtp_host'] !== '') return smtp_send($s, $from, $name, $to, $subject, $text, $rt);
    $headers = ['From: ' . mb_encode_mimeheader($name, 'UTF-8', 'Q') . ' <' . $from . '>', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: 8bit'];
    if ($rt && valid_email($rt)) $headers[] = 'Reply-To: ' . $rt;
    $ok = @mail($to, mb_encode_mimeheader($subject, 'UTF-8', 'B'), $text, implode("\r\n", $headers), '-f' . $from);
    if (!$ok) $GLOBALS['MAIL_ERROR'] = 'The server could not send mail. Add SMTP details in Settings → Email.';
    return $ok;
}

/** Minimal SMTP client: SSL (465) or STARTTLS (587/25), AUTH LOGIN, one recipient, plain-text UTF-8. */
function smtp_send(array $s, string $from, string $name, string $to, string $subject, string $text, ?string $replyTo): bool {
    $host = $s['smtp_host']; $port = (int)($s['smtp_port'] ?: 587);
    $ssl = $port === 465;
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true, 'peer_name' => $host]]);
    $fp = @stream_socket_client(($ssl ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) { $GLOBALS['MAIL_ERROR'] = "Could not connect to $host:$port ($errstr)"; return false; }
    stream_set_timeout($fp, 20);
    $read = function () use ($fp): string { $out = ''; while (($line = fgets($fp, 1024)) !== false) { $out .= $line; if (strlen($line) < 4 || $line[3] === ' ') break; } return $out; };
    $cmd = function (string $c, array $ok) use ($fp, $read): string {
        if ($c !== '') fwrite($fp, $c . "\r\n");
        $r = $read();
        if (!in_array((int)substr($r, 0, 3), $ok, true)) throw new RuntimeException(trim(preg_replace('/^(AUTH|PASS).*/', 'AUTH', $c) . ' → ' . $r));
        return $r;
    };
    try {
        $cmd('', [220]);
        $helo = preg_replace('/[^a-z0-9.-]/i', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
        $ehlo = $cmd("EHLO $helo", [250]);
        if (!$ssl && stripos($ehlo, 'STARTTLS') !== false) {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) throw new RuntimeException('TLS handshake failed');
            $cmd("EHLO $helo", [250]);
        }
        if ($s['smtp_user'] !== '') {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode($s['smtp_user']), [334]);
            $cmd(base64_encode($s['smtp_pass']), [235]);
        }
        $cmd("MAIL FROM:<$from>", [250]);
        $cmd("RCPT TO:<$to>", [250, 251]);
        $cmd('DATA', [354]);
        $domain = substr(strrchr($from, '@'), 1);
        $h = ['Date: ' . date('r'), 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>', 'From: ' . mb_encode_mimeheader($name, 'UTF-8', 'Q') . " <$from>", "To: <$to>",
            'Subject: ' . mb_encode_mimeheader($subject, 'UTF-8', 'B'), 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: 8bit'];
        if ($replyTo && valid_email($replyTo)) $h[] = "Reply-To: <$replyTo>";
        $body = preg_replace('/^\./m', '..', str_replace("\n", "\r\n", $text));
        fwrite($fp, implode("\r\n", $h) . "\r\n\r\n" . $body . "\r\n.\r\n");
        $cmd('', [250]);
        fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return true;
    } catch (Throwable $e) {
        $GLOBALS['MAIL_ERROR'] = 'SMTP: ' . mb_substr($e->getMessage(), 0, 300);
        @fclose($fp);
        return false;
    }
}
