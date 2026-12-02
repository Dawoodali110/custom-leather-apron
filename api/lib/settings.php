<?php
/* Store settings: defaults, which ones are secret, validation and the public subset sent to the website. */
declare(strict_types=1);
if (!defined('CLA_API')) { http_response_code(403); exit; }

const DEFAULT_SITE_URL = 'https://customleatherapron.us';
const DEFAULT_CONTACT = ['email' => 'sales@customleatherapron.com', 'phone' => '(424) 531-3585', 'address' => '2638 28th St W, Rosamond, CA 93560'];

/** Keys that are never sent back to the browser. */
const SECRET_KEYS = ['stripe_secret', 'stripe_webhook_secret', 'square_token', 'square_webhook_key', 'paypal_client_id', 'paypal_secret', 'smtp_pass', 'openai_key'];

/** key => [type, max length] — type drives validation. */
const SETTING_FIELDS = [
    // website & SEO
    'site_url' => ['url', 200], 'blocked_countries' => ['countries', 300], 'social_image' => ['path', 300],
    'gsc_code' => ['token', 120], 'bing_code' => ['token', 120], 'ga4_id' => ['ga4', 30], 'gtm_id' => ['gtm', 30], 'social_links' => ['urls', 2000],
    // ads & merchant
    'meta_pixel' => ['digits', 20], 'gads_id' => ['gads', 30], 'gads_label' => ['token', 80], 'merchant_id' => ['digits', 20], 'merchant_verify' => ['token', 120],
    // storefront
    'announce_title' => ['text', 80], 'announce_text' => ['text', 200], 'announce_hide' => ['bool', 1],
    'banner_desktop' => ['path', 300], 'banner_mobile' => ['path', 300], 'banner_alt' => ['text', 300], 'product_photos' => ['json', 6000],
    // contact
    'contact_email' => ['email', 160], 'contact_phone' => ['text', 40], 'contact_address' => ['text', 200], 'whatsapp' => ['text', 40], 'phone_hours' => ['text', 120], 'email_hours' => ['text', 120],
    // payments
    'pay_stripe' => ['bool', 1], 'pay_square' => ['bool', 1], 'pay_paypal' => ['bool', 1], 'pay_later' => ['bool', 1],
    'stripe_secret' => ['secret', 300], 'stripe_webhook_secret' => ['secret', 300],
    'square_token' => ['secret', 300], 'square_location' => ['token', 80], 'square_webhook_key' => ['secret', 300], 'square_mode' => ['mode', 10],
    'paypal_client_id' => ['secret', 300], 'paypal_secret' => ['secret', 300], 'paypal_mode' => ['mode', 10], 'paylater_text' => ['longtext', 2000],
    // email
    'store_name' => ['text', 80], 'notify_email' => ['email', 160], 'from_email' => ['email', 160], 'reply_to' => ['email0', 160],
    'smtp_host' => ['host', 120], 'smtp_port' => ['digits', 5], 'smtp_user' => ['text', 160], 'smtp_pass' => ['secret', 300],
    'notify_orders' => ['bool', 1], 'notify_messages' => ['bool', 1], 'customer_confirmation' => ['bool', 1], 'payment_instructions' => ['longtext', 1000],
    // AI studio
    'ai_enabled' => ['bool', 1], 'openai_key' => ['secret', 300], 'ai_model' => ['token', 60], 'ai_per_visitor' => ['digits', 4], 'ai_per_day' => ['digits', 5],
    // alerts & reviews
    'alert_webhook' => ['url0', 500], 'reviews_name' => ['text', 60], 'reviews_link' => ['url0', 300], 'trustpilot_link' => ['url0', 300], 'google_reviews_link' => ['url0', 300],
];

function settings(): array {
    global $CFG;
    $d = [
        'site_url' => DEFAULT_SITE_URL, 'store_name' => 'Custom Leather Apron',
        'notify_email' => $CFG['notify_email'], 'from_email' => $CFG['from_email'], 'reply_to' => $CFG['notify_email'],
        'notify_orders' => '1', 'notify_messages' => '1', 'customer_confirmation' => '1',
        'payment_instructions' => "We'll email you a secure payment link once we've confirmed your engraving and shipping details.",
        'contact_email' => DEFAULT_CONTACT['email'], 'contact_phone' => DEFAULT_CONTACT['phone'], 'contact_address' => DEFAULT_CONTACT['address'],
        'square_mode' => 'live', 'paypal_mode' => 'live', 'smtp_port' => '587', 'ai_model' => 'gpt-image-1', 'ai_per_visitor' => '4', 'ai_per_day' => '100',
    ];
    foreach (db()->query('SELECT key, value FROM settings') as $r) $d[$r['key']] = $r['value'];
    foreach (SETTING_FIELDS as $k => $_) if (!isset($d[$k])) $d[$k] = '';
    return $d;
}
function setting(string $k): string { static $c = null; if ($c === null || $k === '__reset') { $c = settings(); } return (string)($c[$k] ?? ''); }
function save_setting(string $k, string $v): void {
    db()->prepare('INSERT INTO settings(key,value) VALUES(?,?) ON CONFLICT(key) DO UPDATE SET value=excluded.value')->execute([$k, $v]);
}
function site_url(): string { return rtrim(setting('site_url') ?: DEFAULT_SITE_URL, '/'); }
function abs_url(string $path): string { return preg_match('#^https?://#', $path) ? $path : site_url() . '/' . ltrim($path, '/'); }

/** Settings for the admin screen: secrets are replaced by a "saved" flag. */
function admin_settings(): array {
    $s = settings();
    $set = [];
    foreach (SECRET_KEYS as $k) { $set[$k] = $s[$k] !== ''; $s[$k] = ''; }
    $s['_secrets'] = $set;
    $s['_payments'] = payment_methods();
    return $s;
}

/** Validate and store a batch of settings. Throws a readable message on bad input. */
function update_settings(array $in): array {
    $errors = [];
    foreach ($in as $k => $raw) {
        if (!isset(SETTING_FIELDS[$k])) continue;
        [$type, $max] = SETTING_FIELDS[$k];
        if ($type === 'bool') { save_setting($k, $raw ? '1' : '0'); continue; }
        if ($type === 'json') {
            $j = is_array($raw) ? $raw : json_decode((string)$raw, true);
            $clean = [];
            foreach ((array)$j as $jk => $jv) { $jk = s1($jk, 40); $jv = s1($jv, 300); if ($jv !== '' && valid_path($jv)) $clean[$jk] = $jv; }
            save_setting($k, json_encode($clean, JSON_UNESCAPED_SLASHES)); continue;
        }
        $v = in_array($type, ['longtext', 'urls'], true) ? s($raw, $max) : s1($raw, $max);
        if ($type === 'secret') { if ($v !== '') save_setting($k, $v); continue; } // empty = keep the saved one
        if ($v === '') { if (in_array($k, ['site_url', 'notify_email', 'from_email', 'store_name'], true)) { $errors[] = "$k can't be empty"; continue; } save_setting($k, ''); continue; }
        $ok = match ($type) {
            'url' => (bool)preg_match('#^https?://[a-z0-9.-]+(:\d+)?$#i', rtrim($v, '/')),
            'url0' => (bool)preg_match('#^https://\S+$#i', $v),
            'urls' => !array_filter(preg_split('/\s+/', trim($v)), fn($u) => !preg_match('#^https://\S+$#i', $u)),
            'email', 'email0' => valid_email($v),
            'countries' => (bool)preg_match('/^[A-Za-z]{2}(\s*,\s*[A-Za-z]{2})*$/', $v),
            'path' => valid_path($v),
            'token' => (bool)preg_match('/^[A-Za-z0-9_\-.:\/=+]+$/', $v),
            'ga4' => (bool)preg_match('/^G-[A-Z0-9]{4,20}$/i', $v),
            'gtm' => (bool)preg_match('/^GTM-[A-Z0-9]{4,12}$/i', $v),
            'gads' => (bool)preg_match('/^AW-\d{6,14}$/i', $v),
            'digits' => ctype_digit($v),
            'host' => (bool)preg_match('/^[a-z0-9.-]+$/i', $v),
            'mode' => in_array($v, ['live', 'sandbox'], true),
            default => true,
        };
        if (!$ok) { $errors[] = $k; continue; }
        if ($type === 'url') $v = rtrim($v, '/');
        if ($type === 'countries') $v = strtoupper(preg_replace('/\s+/', '', $v));
        if (in_array($type, ['ga4', 'gtm', 'gads'], true)) $v = strtoupper($v);
        if ($type === 'urls') $v = implode("\n", preg_split('/\s+/', trim($v)));
        save_setting($k, $v);
    }
    setting('__reset');
    return $errors;
}
function valid_path(string $v): bool { return (bool)preg_match('#^(uploads/[\w.-]+|assets/img/[\w.-]+|https://\S+)$#', $v); }

/** Payment methods that are switched on AND have the keys they need. */
function payment_methods(): array {
    $s = settings();
    $m = [];
    if ($s['pay_stripe'] === '1' && $s['stripe_secret'] !== '') $m[] = 'stripe';
    if ($s['pay_square'] === '1' && $s['square_token'] !== '' && $s['square_location'] !== '') $m[] = 'square';
    if ($s['pay_paypal'] === '1' && $s['paypal_client_id'] !== '' && $s['paypal_secret'] !== '') $m[] = 'paypal';
    if ($s['pay_later'] === '1') $m[] = 'later';
    return $m;
}

/** The non-secret settings the website needs, written to assets/site-settings.js. */
function public_settings(): array {
    $s = settings();
    $photos = json_decode($s['product_photos'] ?: '{}', true) ?: [];
    return [
        'site' => site_url(),
        'blocked' => $s['blocked_countries'] ? explode(',', $s['blocked_countries']) : [],
        'announce' => ['title' => $s['announce_title'], 'text' => $s['announce_text'], 'hide' => $s['announce_hide'] === '1'],
        'contact' => ['email' => $s['contact_email'], 'phone' => $s['contact_phone'], 'address' => $s['contact_address'], 'whatsapp' => $s['whatsapp'], 'phoneHours' => $s['phone_hours'], 'emailHours' => $s['email_hours']],
        'social' => $s['social_links'] ? explode("\n", $s['social_links']) : [],
        'reviews' => ['name' => $s['reviews_name'], 'link' => $s['reviews_link'], 'trustpilot' => $s['trustpilot_link'], 'google' => $s['google_reviews_link']],
        'photos' => $photos,
        'payments' => payment_methods(),
        'payLaterText' => $s['paylater_text'],
        'ai' => $s['ai_enabled'] === '1' && $s['openai_key'] !== '',
        'track' => ['pixel' => $s['meta_pixel'], 'ga4' => $s['ga4_id'], 'gtm' => $s['gtm_id'], 'gads' => $s['gads_id'], 'gadsLabel' => $s['gads_label']],
    ];
}
