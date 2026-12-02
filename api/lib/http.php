<?php
/* Small HTTP client for payment providers, OpenAI, webhooks and the country lookup. */
declare(strict_types=1);
if (!defined('CLA_API')) { http_response_code(403); exit; }

/**
 * @param array|string|null $body  array = form-encoded (or multipart when it contains CURLFile), string = raw (JSON)
 * @return array{status:int, body:string, json:mixed, error:string}
 */
function http(string $method, string $url, array $headers = [], $body = null, int $timeout = 20): array {
    if (!function_exists('curl_init')) return ['status' => 0, 'body' => '', 'json' => null, 'error' => 'cURL is not available on this server'];
    $ch = curl_init($url);
    $opts = [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_HTTPHEADER => $headers, CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => 'CustomLeatherApron/1.0'];
    if ($body !== null) $opts[CURLOPT_POSTFIELDS] = is_array($body) && !array_filter($body, fn($v) => $v instanceof CURLFile) ? http_build_query($body) : $body;
    curl_setopt_array($ch, $opts);
    $res = curl_exec($ch);
    $err = $res === false ? curl_error($ch) : '';
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $res = (string)$res;
    return ['status' => $status, 'body' => $res, 'json' => json_decode($res, true), 'error' => $err];
}

/** Post a short message to Slack / Discord / Zapier style webhooks. Never throws. */
function alert_webhook(string $text): void {
    $url = setting('alert_webhook');
    if ($url === '') return;
    http('POST', $url, ['Content-Type: application/json'], json_encode(['text' => $text, 'content' => $text]), 6);
}

/** Two-letter country code for the visitor, or '' when unknown. Cached for a week per IP. */
function visitor_country(): string {
    foreach (['HTTP_CF_IPCOUNTRY', 'GEOIP_COUNTRY_CODE', 'HTTP_X_COUNTRY_CODE', 'MM_COUNTRY_CODE'] as $h)
        if (!empty($_SERVER[$h]) && preg_match('/^[A-Z]{2}$/', $_SERVER[$h])) return $_SERVER[$h];
    $ip = client_ip();
    if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return '';
    $st = db()->prepare('SELECT cc FROM geo WHERE ip=? AND ts>?');
    $st->execute([$ip, time() - 7 * 86400]);
    $cc = $st->fetchColumn();
    if ($cc !== false) return (string)$cc;
    $cc = '';
    $r = http('GET', 'https://ipapi.co/' . rawurlencode($ip) . '/country/', [], null, 4);
    if ($r['status'] === 200 && preg_match('/^[A-Z]{2}$/', trim($r['body']))) $cc = trim($r['body']);
    if ($cc === '') { $r = http('GET', 'http://ip-api.com/line/' . rawurlencode($ip) . '?fields=countryCode', [], null, 4); if ($r['status'] === 200 && preg_match('/^[A-Z]{2}$/', trim($r['body']))) $cc = trim($r['body']); }
    if ($cc !== '') db()->prepare('INSERT OR REPLACE INTO geo(ip, cc, ts) VALUES(?,?,?)')->execute([$ip, $cc, time()]);
    return $cc;
}
function country_blocked(): bool {
    $list = setting('blocked_countries');
    if ($list === '') return false;
    $cc = visitor_country();
    return $cc !== '' && in_array($cc, explode(',', $list), true);
}
