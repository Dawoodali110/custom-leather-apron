<?php
/* Custom Leather Apron — backend core: config, database, helpers. */
declare(strict_types=1);

if (!defined('CLA_API')) { http_response_code(403); exit; }

const ORDER_STATUSES = ['new', 'awaiting_payment', 'paid', 'in_production', 'shipped', 'delivered', 'cancelled', 'refunded'];
const MESSAGE_STATUSES = ['new', 'replied', 'closed'];
const ENGRAVING_FEE = 15;
const FREE_SHIPPING_FROM = 99;
const US_SHIPPING = 10;
// Server-side price list. The browser never decides what an apron costs.
const PRICES = ['classic' => 119, 'barber' => 129, 'workshop' => 139, 'chefpro' => 149];
const CUSTOM_BASE_PRICE = 119; // aprons made on the Design page (ids start with "ai-")

$CFG = require __DIR__ . '/config.php';

/* ---------- output ---------- */
function out(array $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function fail(string $msg, int $code = 400): never { out(['ok' => false, 'error' => $msg], $code); }

function body(): array {
    $raw = file_get_contents('php://input', false, null, 0, 300000) ?: '';
    $j = json_decode($raw, true);
    return is_array($j) ? $j : [];
}

/* ---------- input cleaning ---------- */
function s($v, int $max = 200): string {
    if (!is_scalar($v)) return '';
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)$v) ?? '';
    $v = trim($v);
    return mb_substr($v, 0, $max);
}
function s1($v, int $max = 200): string { return trim(preg_replace('/\s+/u', ' ', s($v, $max)) ?? ''); } // single line
function nul(string $v): ?string { return $v === '' ? null : $v; }
function valid_email(string $e): bool { return (bool)filter_var($e, FILTER_VALIDATE_EMAIL) && mb_strlen($e) <= 160; }
function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64); }
function now(): string { return gmdate('Y-m-d\TH:i:s\Z'); }

/* ---------- database ---------- */
function data_dir(): string {
    $candidates = [dirname(__DIR__, 3) . '/cla-data', dirname(__DIR__) . '/data'];
    foreach ($candidates as $i => $d) {
        if (!is_dir($d)) @mkdir($d, 0700, true);
        if (is_dir($d) && is_writable($d)) {
            if ($i === 1 && !file_exists("$d/.htaccess")) {
                @file_put_contents("$d/.htaccess", "Require all denied\nDeny from all\n");
                @file_put_contents("$d/index.html", '');
            }
            return $d;
        }
    }
    fail('Storage is not writable', 500);
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO('sqlite:' . data_dir() . '/store.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA journal_mode=WAL; PRAGMA foreign_keys=ON; PRAGMA busy_timeout=4000;');
    migrate($pdo);
    return $pdo;
}

function migrate(PDO $db): void {
    $db->exec(<<<SQL
CREATE TABLE IF NOT EXISTS orders (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  order_no TEXT NOT NULL UNIQUE,
  created_at TEXT NOT NULL, updated_at TEXT,
  status TEXT NOT NULL DEFAULT 'new',
  email TEXT NOT NULL, phone TEXT, first_name TEXT NOT NULL, last_name TEXT NOT NULL, company TEXT,
  address1 TEXT NOT NULL, address2 TEXT, city TEXT NOT NULL, state TEXT, zip TEXT NOT NULL, country TEXT NOT NULL,
  items TEXT NOT NULL, subtotal REAL NOT NULL, shipping REAL, total REAL NOT NULL,
  notes TEXT, newsletter INTEGER NOT NULL DEFAULT 0,
  carrier TEXT, tracking TEXT, admin_notes TEXT, paid_at TEXT, shipped_at TEXT, ip TEXT
);
CREATE INDEX IF NOT EXISTS orders_created ON orders(created_at);
CREATE INDEX IF NOT EXISTS orders_email ON orders(email);
CREATE TABLE IF NOT EXISTS order_events (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
  created_at TEXT NOT NULL, actor TEXT, type TEXT NOT NULL, message TEXT
);
CREATE INDEX IF NOT EXISTS events_order ON order_events(order_id);
CREATE TABLE IF NOT EXISTS messages (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  created_at TEXT NOT NULL, updated_at TEXT,
  status TEXT NOT NULL DEFAULT 'new',
  name TEXT NOT NULL, email TEXT NOT NULL, phone TEXT, topic TEXT, business TEXT, quantity TEXT, order_no TEXT,
  message TEXT NOT NULL, attachment_name TEXT, admin_notes TEXT, replies TEXT, ip TEXT
);
CREATE TABLE IF NOT EXISTS subscribers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  created_at TEXT NOT NULL, email TEXT NOT NULL UNIQUE COLLATE NOCASE, source TEXT
);
CREATE TABLE IF NOT EXISTS admins (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  email TEXT NOT NULL UNIQUE COLLATE NOCASE, name TEXT, pass_hash TEXT NOT NULL,
  created_at TEXT NOT NULL, last_login TEXT
);
CREATE TABLE IF NOT EXISTS hits (kind TEXT NOT NULL, ip TEXT NOT NULL, ts INTEGER NOT NULL);
CREATE INDEX IF NOT EXISTS hits_k ON hits(kind, ip, ts);
CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT);
SQL);
}

/* ---------- settings ---------- */
function settings(): array {
    global $CFG;
    $d = [
        'store_name' => 'Custom Leather Apron',
        'notify_email' => $CFG['notify_email'],
        'from_email' => $CFG['from_email'],
        'reply_to' => $CFG['notify_email'],
        'notify_orders' => '1',
        'notify_messages' => '1',
        'customer_confirmation' => '1',
        'payment_instructions' => "We'll email you a secure payment link once we've confirmed your engraving and shipping details.",
    ];
    foreach (db()->query('SELECT key, value FROM settings') as $r) $d[$r['key']] = $r['value'];
    return $d;
}
function save_setting(string $k, string $v): void {
    db()->prepare('INSERT INTO settings(key,value) VALUES(?,?) ON CONFLICT(key) DO UPDATE SET value=excluded.value')->execute([$k, $v]);
}

/* ---------- rate limiting ---------- */
function hits(string $kind, int $window): int {
    $st = db()->prepare('SELECT COUNT(*) FROM hits WHERE kind=? AND ip=? AND ts>?');
    $st->execute([$kind, client_ip(), time() - $window]);
    return (int)$st->fetchColumn();
}
function hit(string $kind): void {
    db()->prepare('INSERT INTO hits(kind,ip,ts) VALUES(?,?,?)')->execute([$kind, client_ip(), time()]);
    if (random_int(1, 50) === 1) db()->prepare('DELETE FROM hits WHERE ts<?')->execute([time() - 86400]);
}
function limit(string $kind, int $max, int $window): void {
    if (hits($kind, $window) >= $max) fail('Too many requests. Please try again in a few minutes.', 429);
    hit($kind);
}

/* ---------- email ---------- */
function send_mail(string $to, string $subject, string $text, ?string $replyTo = null): bool {
    $st = settings();
    if (!valid_email($to)) return false;
    $from = valid_email($st['from_email']) ? $st['from_email'] : 'no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $name = mb_encode_mimeheader($st['store_name'], 'UTF-8', 'Q');
    $headers = [
        'From: ' . $name . ' <' . $from . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'X-Mailer: CLA',
    ];
    $rt = $replyTo ?: $st['reply_to'];
    if ($rt && valid_email($rt)) $headers[] = 'Reply-To: ' . $rt;
    $subject = mb_encode_mimeheader(str_replace(["\r", "\n"], ' ', $subject), 'UTF-8', 'B');
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    if (getenv('CLA_MAIL_LOG')) { // local testing: write mail to a file instead of sending
        file_put_contents(getenv('CLA_MAIL_LOG'), "TO: $to\nSUBJECT: $subject\n$text\n-----\n", FILE_APPEND);
        return true;
    }
    return @mail($to, $subject, $text, implode("\r\n", $headers), '-f' . $from);
}

function money(?float $n): string { return $n === null ? '—' : '$' . number_format($n, 2); }

/* ---------- admin session ---------- */
function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('cla_admin');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
    ini_set('session.use_strict_mode', '1');
    $dir = data_dir() . '/sessions';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    if (is_writable($dir)) session_save_path($dir);
    session_start();
    if (!empty($_SESSION['admin_id']) && (time() - ($_SESSION['seen'] ?? 0)) > 8 * 3600) { $_SESSION = []; session_regenerate_id(true); }
    $_SESSION['seen'] = time();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
}
function current_admin(): ?array {
    start_session();
    if (empty($_SESSION['admin_id'])) return null;
    $st = db()->prepare('SELECT id, email, name, last_login FROM admins WHERE id=?');
    $st->execute([$_SESSION['admin_id']]);
    return $st->fetch() ?: null;
}
function require_admin(bool $write = true): array {
    $a = current_admin();
    if (!$a) fail('Please sign in again.', 401);
    if ($write && !hash_equals($_SESSION['csrf'], (string)($_SERVER['HTTP_X_CSRF'] ?? ''))) fail('Your session expired. Refresh the page.', 403);
    return $a;
}
function login_admin(array $a): void {
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$a['id'];
    $_SESSION['csrf'] = bin2hex(random_bytes(24));
    db()->prepare('UPDATE admins SET last_login=? WHERE id=?')->execute([now(), $a['id']]);
}
function strong_password(string $p): ?string {
    if (mb_strlen($p) < 10) return 'Use at least 10 characters.';
    if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) return 'Use letters and at least one number.';
    return null;
}

/* ---------- orders ---------- */
function order_event(int $orderId, string $type, string $message, ?string $actor = null): void {
    db()->prepare('INSERT INTO order_events(order_id, created_at, actor, type, message) VALUES(?,?,?,?,?)')
        ->execute([$orderId, now(), $actor, $type, $message]);
}
function shipping_for(float $sub, string $country): ?float {
    if ($sub >= FREE_SHIPPING_FROM) return 0.0;
    return $country === 'United States' ? (float)US_SHIPPING : null;
}
function decode_order(array $o): array {
    $o['items'] = json_decode($o['items'], true) ?: [];
    $o['newsletter'] = (bool)$o['newsletter'];
    foreach (['subtotal', 'total'] as $k) $o[$k] = (float)$o[$k];
    $o['shipping'] = $o['shipping'] === null ? null : (float)$o['shipping'];
    unset($o['ip']);
    return $o;
}
