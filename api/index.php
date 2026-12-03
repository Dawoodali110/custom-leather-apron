<?php
/* Custom Leather Apron — JSON API. Call as api/?r=<route> */
declare(strict_types=1);
define('CLA_API', true);
require __DIR__ . '/lib/bootstrap.php';

set_exception_handler(function (Throwable $e) {
    error_log('[cla] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    fail('Something went wrong on our side. Please try again.', 500);
});

$route = preg_replace('/[^a-z_\/]/', '', (string)($_GET['r'] ?? ''));
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'GET' && $method !== 'POST') fail('Method not allowed', 405);
$multipart = in_array($route, ['admin/upload'], true);
if ($method === 'POST' && !$multipart && stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') === false) fail('Expected JSON', 415);
$in = $method === 'POST' && !$multipart ? body() : [];

switch ("$method $route") {

/* ================= public ================= */

case 'GET health':
    db();
    publish_if_needed(); // after a re-upload of the site files, put the saved settings back into the pages
    out(['ok' => true, 'php' => PHP_VERSION]);

case 'GET geo':
    out(['ok' => true, 'blocked' => country_blocked()]);

case 'POST order': {
    if (!empty($in['website'])) out(['ok' => true, 'order_no' => 'CLA-' . strtoupper(bin2hex(random_bytes(3)))]); // honeypot
    limit('order', 6, 3600);
    if (country_blocked()) fail('Sorry, we can’t take orders from your country right now. Please contact us.', 403);
    $pm = s1($in['payment_method'] ?? '', 20);
    $methods = payment_methods();
    if ($pm === '' || $pm === 'email') $pm = $methods ? 'later' : 'email';
    if ($pm !== 'email' && !in_array($pm, $methods, true)) fail('That payment method is not available. Please choose another.');
    $f = [
        'email' => s1($in['email'] ?? '', 160), 'phone' => s1($in['phone'] ?? '', 40),
        'first_name' => s1($in['first_name'] ?? '', 80), 'last_name' => s1($in['last_name'] ?? '', 80), 'company' => s1($in['company'] ?? '', 120),
        'address1' => s1($in['address1'] ?? '', 160), 'address2' => s1($in['address2'] ?? '', 160), 'city' => s1($in['city'] ?? '', 80),
        'state' => s1($in['state'] ?? '', 80), 'zip' => s1($in['zip'] ?? '', 20), 'country' => s1($in['country'] ?? '', 60),
        'notes' => s($in['notes'] ?? '', 2000),
    ];
    foreach (['first_name', 'last_name', 'address1', 'city', 'zip', 'country'] as $k) if ($f[$k] === '') fail('Please fill in all required fields.');
    if (!valid_email($f['email'])) fail('Please enter a valid email address.');
    $items = []; $sub = 0.0;
    foreach (array_slice(is_array($in['items'] ?? null) ? $in['items'] : [], 0, 30) as $it) {
        $id = s1($it['id'] ?? '', 40);
        $base = unit_price($id);
        if ($base === null) fail('One of the items in your cart needs a quote. Please contact us to order it.');
        $eng = s1($it['engraving'] ?? '', 60);
        $qty = max(1, min(50, (int)($it['qty'] ?? 1)));
        $unit = $base + ($eng !== '' ? ENGRAVING_FEE : 0);
        $photo = s1($it['photo'] ?? '', 120);
        $items[] = ['id' => $id, 'name' => s1($it['name'] ?? 'Leather apron', 100), 'color' => s1($it['color'] ?? '', 60), 'engraving' => $eng,
            'qty' => $qty, 'price' => (float)$unit, 'photo' => preg_match('#^assets/img/[\w.-]+$#', $photo) ? $photo : ''];
        $sub += $unit * $qty;
    }
    if (!$items) fail('Your cart is empty.');
    $ship = shipping_for($sub, $f['country']);
    $total = $sub + ($ship ?? 0);
    $online = in_array($pm, ['stripe', 'square', 'paypal'], true);
    if ($online && $ship === null) fail('Shipping to your country needs a quote, so online payment isn’t available yet. Choose “Pay later” and we’ll email you the total.');
    $no = s1($in['order_no'] ?? '', 24);
    if (!preg_match('/^CLA-\d{6}-[A-Z0-9]{4}$/', $no)) $no = 'CLA-' . gmdate('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
    $exists = db()->prepare('SELECT 1 FROM orders WHERE order_no=?');
    $exists->execute([$no]);
    if ($exists->fetchColumn()) $no = 'CLA-' . gmdate('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
    $st = db()->prepare('INSERT INTO orders(order_no,created_at,status,email,phone,first_name,last_name,company,address1,address2,city,state,zip,country,items,subtotal,shipping,total,notes,newsletter,ip,payment_method,payment_status)
        VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $st->execute([$no, now(), $online || $pm === 'later' ? 'awaiting_payment' : 'new', $f['email'], nul($f['phone']), $f['first_name'], $f['last_name'], nul($f['company']), $f['address1'], nul($f['address2']),
        $f['city'], nul($f['state']), $f['zip'], $f['country'], json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), round($sub, 2), $ship, round($total, 2),
        nul($f['notes']), !empty($in['newsletter']) ? 1 : 0, client_ip(), $pm, $online ? 'pending' : 'unpaid']);
    $oid = (int)db()->lastInsertId();
    $pmLabel = ['stripe' => 'card (Stripe)', 'square' => 'card (Square)', 'paypal' => 'PayPal', 'later' => 'pay later', 'email' => 'payment link by email'][$pm];
    order_event($oid, 'created', 'Order placed on the website · payment: ' . $pmLabel);
    if (!empty($in['newsletter'])) db()->prepare('INSERT OR IGNORE INTO subscribers(created_at,email,source) VALUES(?,?,?)')->execute([now(), $f['email'], 'checkout']);

    $cfg = settings();
    $lines = array_map(fn($i) => '- ' . $i['qty'] . ' x ' . $i['name'] . ($i['color'] ? ' (' . $i['color'] . ')' : '') . ($i['engraving'] ? ', engraving "' . $i['engraving'] . '"' : '') . ' — ' . money($i['price'] * $i['qty']), $items);
    $shipTxt = $ship === null ? 'To be quoted' : ($ship == 0 ? 'Free' : money($ship));
    $totTxt = money($total) . ($ship === null ? ' + shipping' : '');
    $addr = implode("\n", array_filter([$f['first_name'] . ' ' . $f['last_name'], $f['company'], $f['address1'], $f['address2'], implode(', ', array_filter([$f['city'], trim($f['state'] . ' ' . $f['zip'])])), $f['country']]));
    $summary = implode("\n", $lines) . "\n\nSubtotal: " . money($sub) . "\nShipping: $shipTxt\nTotal: $totTxt";
    if ($cfg['notify_orders'] === '1') {
        $ok = send_mail($cfg['notify_email'], "New order $no — " . $f['first_name'] . ' ' . $f['last_name'] . " ($totTxt)",
            "New order $no\n\n$summary\n\nCustomer: " . $f['first_name'] . ' ' . $f['last_name'] . "\nEmail: " . $f['email'] . ($f['phone'] ? "\nPhone: " . $f['phone'] : '') .
            "\n\nShip to:\n$addr" . ($f['notes'] ? "\n\nNotes: " . $f['notes'] : '') . "\n\nOpen it in the dashboard: https://" . ($_SERVER['HTTP_HOST'] ?? '') . "/admin.html#orders/$oid", $f['email']);
        order_event($oid, 'email', $ok ? 'Store notified at ' . $cfg['notify_email'] : 'Store notification email failed');
    }
    if ($cfg['customer_confirmation'] === '1') {
        $ok = send_mail($f['email'], "We've received your order $no",
            "Hi " . $f['first_name'] . ",\n\nThank you for your order with " . $cfg['store_name'] . ". Here's what we received:\n\n$summary\n\nShipping to:\n$addr\n\n" .
            ($pm === 'later' && $cfg['paylater_text'] ? $cfg['paylater_text'] : ($online ? "If you didn't finish paying online, just reply to this email and we'll send you a payment link." : $cfg['payment_instructions'])) . "\n\n" . ($online ? '' : 'Nothing has been charged yet. ') . "If anything above needs changing, just reply to this email.\n\n" . $cfg['store_name'] . "\n" . $cfg['reply_to']);
        order_event($oid, 'email', $ok ? 'Order confirmation sent to customer' : 'Order confirmation email failed');
    }
    alert_webhook("🛒 New order $no — $totTxt — " . $f['first_name'] . ' ' . $f['last_name'] . " ($pmLabel)");
    $res = ['ok' => true, 'order_no' => $no, 'subtotal' => round($sub, 2), 'shipping' => $ship, 'total' => round($total, 2), 'payment_method' => $pm];
    if ($online) {
        $pay = start_payment($pm, order_by('id', (string)$oid));
        if (!empty($pay['url'])) $res['redirect'] = $pay['url'];
        else { $res['payment_error'] = 'We saved your order, but the payment page could not be opened. We’ll email you a payment link.'; order_event($oid, 'payment', 'Could not start ' . $pmLabel . ' payment: ' . ($pay['error'] ?? '')); }
    }
    out($res);
}

case 'POST pay/confirm': {
    limit('pay_confirm', 30, 600);
    $o = order_by('order_no', s1($in['order'] ?? '', 30));
    if (!$o) fail('Order not found', 404);
    $paid = check_payment($o);
    out(['ok' => true, 'paid' => $paid, 'order_no' => $o['order_no'], 'total' => $o['total'], 'first_name' => $o['first_name'], 'email' => $o['email'], 'method' => $o['payment_method']]);
}

case 'GET pay/paypal_return': {
    $o = order_by('order_no', s1($_GET['order'] ?? '', 30));
    $ok = $o && $o['payment_method'] === 'paypal' && hash_equals((string)$o['payment_ref'], s1($_GET['token'] ?? '', 60)) && check_payment($o, 'capture');
    header('Location: ' . site_url() . '/checkout.html?return=paypal&order=' . rawurlencode($o['order_no'] ?? '') . ($ok ? '' : '&failed=1'), true, 302);
    exit;
}

case 'POST stripe/webhook': {
    $raw = (string)file_get_contents('php://input');
    $secret = setting('stripe_webhook_secret');
    if ($secret !== '') {
        $sig = []; foreach (explode(',', (string)($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '')) as $kv) { [$k, $v] = array_pad(explode('=', $kv, 2), 2, ''); $sig[$k][] = $v; }
        $t = $sig['t'][0] ?? ''; $good = false;
        foreach ($sig['v1'] ?? [] as $v) if (hash_equals(hash_hmac('sha256', "$t.$raw", $secret), $v)) $good = true;
        if (!$good || abs(time() - (int)$t) > 600) fail('Bad signature', 400);
    }
    $ev = json_decode($raw, true);
    if (($ev['type'] ?? '') === 'checkout.session.completed') {
        $o = order_by('order_no', (string)($ev['data']['object']['client_reference_id'] ?? ''));
        if ($o) check_payment($o); // re-checks with Stripe, so a forged event can't mark an order paid
    }
    out(['ok' => true]);
}

case 'POST square/webhook': {
    $raw = (string)file_get_contents('php://input');
    $key = setting('square_webhook_key');
    if ($key !== '') {
        $expect = base64_encode(hash_hmac('sha256', site_url() . '/api/?r=square/webhook' . $raw, $key, true));
        if (!hash_equals($expect, (string)($_SERVER['HTTP_X_SQUARE_HMACSHA256_SIGNATURE'] ?? ''))) fail('Bad signature', 400);
    }
    $ev = json_decode($raw, true);
    $pay = $ev['data']['object']['payment'] ?? [];
    if (($pay['status'] ?? '') === 'COMPLETED' && !empty($pay['order_id'])) {
        $o = order_by('payment_ref', (string)$pay['order_id']);
        if ($o) check_payment($o);
    }
    out(['ok' => true]);
}

case 'POST ai/preview': {
    $cfg = settings();
    if ($cfg['ai_enabled'] !== '1' || $cfg['openai_key'] === '') fail('AI previews are switched off.', 403);
    $perVisitor = max(1, (int)($cfg['ai_per_visitor'] ?: 4)); $perDay = max(1, (int)($cfg['ai_per_day'] ?: 100));
    if (hits('ai', 86400) >= $perVisitor) fail("You've used today's $perVisitor free AI previews. Please come back tomorrow, or adjust the design with the options.", 429);
    if (hits_all('ai', 86400) >= $perDay) fail('AI previews are busy today. Please try again tomorrow.', 429);
    $color = preg_replace('/[^a-z]/', '', strtolower(s1($in['color'] ?? 'cognac', 20))) ?: 'cognac';
    $prompt = s1($in['prompt'] ?? '', 500);
    $logo = (string)($in['image'] ?? '');
    $p = "Professional e-commerce product photo of a full-grain $color leather crossback apron with solid brass hardware, waxed stitching and a riveted leather chest patch, front view on a plain warm light-grey studio background, soft lighting, realistic leather texture.";
    if ($prompt !== '') $p .= " Customer request: $prompt.";
    $files = [];
    if ($logo !== '') {
        if (!preg_match('#^data:image/(png|jpe?g|webp);base64,(.+)$#', $logo, $m)) fail('Please upload a PNG, JPG or WEBP image.');
        $bin = base64_decode($m[2], true);
        if ($bin === false || strlen($bin) > 4 * 1024 * 1024 || !@getimagesizefromstring($bin)) fail('That image could not be read. Please use a PNG or JPG under 4 MB.');
        $tmp = tempnam(sys_get_temp_dir(), 'cla'); file_put_contents($tmp, $bin);
        $files[] = new CURLFile($tmp, 'image/' . ($m[1] === 'jpg' ? 'jpeg' : $m[1]), 'logo.' . $m[1]);
        $p .= ' Engrave the logo or artwork from the provided image onto the chest patch as a deep debossed/branded mark in the leather, keeping its shapes and any text exactly as in the image.';
    }
    hit('ai');
    $model = $cfg['ai_model'] ?: 'gpt-image-1';
    if ($files) {
        $body = ['model' => $model, 'prompt' => $p, 'size' => '1024x1536', 'image[]' => $files[0]];
        $r = http('POST', 'https://api.openai.com/v1/images/edits', ['Authorization: Bearer ' . $cfg['openai_key']], $body, 150);
        @unlink($tmp);
    } else {
        $r = http('POST', 'https://api.openai.com/v1/images/generations', ['Authorization: Bearer ' . $cfg['openai_key'], 'Content-Type: application/json'], json_encode(['model' => $model, 'prompt' => $p, 'size' => '1024x1536', 'n' => 1]), 150);
    }
    $b64 = $r['json']['data'][0]['b64_json'] ?? '';
    if ($b64 === '') {
        error_log('[cla] openai: ' . substr($r['body'] ?: $r['error'], 0, 400));
        save_setting('last_ai_error', gmdate('Y-m-d H:i') . ' UTC: ' . substr($r['json']['error']['message'] ?? $r['error'] ?: 'HTTP ' . $r['status'], 0, 300));
        fail('The AI preview could not be created right now. Please try again in a moment.', 502);
    }
    out(['ok' => true, 'image' => 'data:image/png;base64,' . $b64, 'left' => max(0, $perVisitor - hits('ai', 86400))]);
}

case 'POST message': {
    if (!empty($in['website'])) out(['ok' => true]);
    limit('message', 8, 3600);
    $m = ['name' => s1($in['name'] ?? '', 100), 'email' => s1($in['email'] ?? '', 160), 'phone' => s1($in['phone'] ?? '', 40), 'topic' => s1($in['topic'] ?? '', 80),
        'business' => s1($in['business'] ?? '', 120), 'quantity' => s1($in['quantity'] ?? '', 40), 'order_no' => s1($in['order_no'] ?? '', 40),
        'message' => s($in['message'] ?? '', 5000), 'attachment_name' => s1($in['attachment_name'] ?? '', 160)];
    if ($m['name'] === '' || $m['message'] === '') fail('Please add your name and a message.');
    if (!valid_email($m['email'])) fail('Please enter a valid email address.');
    db()->prepare('INSERT INTO messages(created_at,status,name,email,phone,topic,business,quantity,order_no,message,attachment_name,ip) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([now(), 'new', $m['name'], $m['email'], nul($m['phone']), nul($m['topic']), nul($m['business']), nul($m['quantity']), nul($m['order_no']), $m['message'], nul($m['attachment_name']), client_ip()]);
    $id = (int)db()->lastInsertId();
    $cfg = settings();
    if ($cfg['notify_messages'] === '1') {
        send_mail($cfg['notify_email'], 'New message' . ($m['topic'] ? ' (' . $m['topic'] . ')' : '') . ' — ' . $m['name'],
            "From: {$m['name']} <{$m['email']}>" . ($m['phone'] ? "\nPhone: {$m['phone']}" : '') . ($m['business'] ? "\nBusiness: {$m['business']}" : '') .
            ($m['quantity'] ? "\nQuantity: {$m['quantity']}" : '') . ($m['order_no'] ? "\nOrder: {$m['order_no']}" : '') . ($m['attachment_name'] ? "\nLogo file: {$m['attachment_name']} (customer will email it)" : '') .
            "\n\n{$m['message']}\n\nReply in the dashboard: https://" . ($_SERVER['HTTP_HOST'] ?? '') . "/admin.html#messages/$id", $m['email']);
    }
    out(['ok' => true]);
}

case 'POST subscribe': {
    if (!empty($in['website'])) out(['ok' => true]);
    limit('subscribe', 10, 3600);
    $e = s1($in['email'] ?? '', 160);
    if (!valid_email($e)) fail('Please enter a valid email address.');
    db()->prepare('INSERT OR IGNORE INTO subscribers(created_at,email,source) VALUES(?,?,?)')->execute([now(), $e, s1($in['source'] ?? 'footer', 30)]);
    out(['ok' => true]);
}

/* ================= admin: auth ================= */

case 'GET admin/session': {
    $a = current_admin();
    $none = !(int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    out(['ok' => true, 'admin' => $a, 'needs_setup' => $none, 'csrf' => $_SESSION['csrf']]);
}

case 'POST admin/setup': {
    start_session();
    limit('setup', 8, 900);
    if ((int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn()) fail('Setup is already complete. Please sign in.', 409);
    if ($CFG['setup_key'] === 'CHANGE-ME' || !hash_equals($CFG['setup_key'], s1($in['setup_key'] ?? '', 100))) fail('That setup code is not correct.', 403);
    $email = s1($in['email'] ?? '', 160); $name = s1($in['name'] ?? '', 80); $pw = (string)($in['password'] ?? '');
    if (!valid_email($email)) fail('Please enter a valid email address.');
    if ($e = strong_password($pw)) fail($e);
    db()->prepare('INSERT INTO admins(email,name,pass_hash,created_at) VALUES(?,?,?,?)')->execute([$email, $name ?: null, password_hash($pw, PASSWORD_DEFAULT), now()]);
    $a = ['id' => db()->lastInsertId()];
    login_admin($a);
    out(['ok' => true, 'csrf' => $_SESSION['csrf']]);
}

case 'POST admin/login': {
    start_session();
    if (hits('login', 900) >= 8) fail('Too many sign-in attempts. Please wait 15 minutes.', 429);
    $st = db()->prepare('SELECT * FROM admins WHERE email=?');
    $st->execute([s1($in['email'] ?? '', 160)]);
    $a = $st->fetch();
    if (!$a || !password_verify((string)($in['password'] ?? ''), $a['pass_hash'])) { hit('login'); usleep(400000); fail('Wrong email or password.', 401); }
    if (password_needs_rehash($a['pass_hash'], PASSWORD_DEFAULT)) db()->prepare('UPDATE admins SET pass_hash=? WHERE id=?')->execute([password_hash((string)$in['password'], PASSWORD_DEFAULT), $a['id']]);
    login_admin($a);
    out(['ok' => true, 'csrf' => $_SESSION['csrf']]);
}

case 'POST admin/logout':
    start_session();
    $_SESSION = [];
    session_destroy();
    out(['ok' => true]);

case 'POST admin/password': {
    $a = require_admin();
    $st = db()->prepare('SELECT pass_hash FROM admins WHERE id=?'); $st->execute([$a['id']]);
    if (!password_verify((string)($in['current'] ?? ''), (string)$st->fetchColumn())) fail('Your current password is not correct.');
    if ($e = strong_password((string)($in['new'] ?? ''))) fail($e);
    db()->prepare('UPDATE admins SET pass_hash=? WHERE id=?')->execute([password_hash((string)$in['new'], PASSWORD_DEFAULT), $a['id']]);
    session_regenerate_id(true);
    out(['ok' => true]);
}

/* ================= admin: data ================= */

case 'GET admin/data': {
    $a = require_admin(false);
    publish_if_needed();
    $orders = array_map('decode_order', db()->query('SELECT * FROM orders ORDER BY created_at DESC, id DESC')->fetchAll());
    $events = db()->query('SELECT id, order_id, created_at, actor, type, message FROM order_events ORDER BY created_at ASC, id ASC')->fetchAll();
    $messages = array_map(function ($m) { unset($m['ip']); $m['replies'] = $m['replies'] ? json_decode($m['replies'], true) : []; return $m; },
        db()->query('SELECT * FROM messages ORDER BY created_at DESC, id DESC')->fetchAll());
    $subs = db()->query('SELECT * FROM subscribers ORDER BY created_at DESC')->fetchAll();
    $admins = db()->query('SELECT id, email, name, created_at, last_login FROM admins ORDER BY id')->fetchAll();
    out(['ok' => true, 'me' => $a, 'orders' => $orders, 'events' => $events, 'messages' => $messages, 'subscribers' => $subs, 'admins' => $admins, 'settings' => admin_settings(), 'server_time' => now(), 'catalog' => CATALOG]);
}

case 'POST admin/order/update': {
    $a = require_admin();
    $id = (int)($in['id'] ?? 0);
    $st = db()->prepare('SELECT * FROM orders WHERE id=?'); $st->execute([$id]);
    $o = $st->fetch() ?: fail('Order not found', 404);
    $who = $a['name'] ?: $a['email'];
    $set = []; $vals = [];
    if (array_key_exists('status', $in)) {
        $ns = (string)$in['status'];
        if (!in_array($ns, ORDER_STATUSES, true)) fail('Unknown status');
        if ($ns !== $o['status']) {
            $set[] = 'status=?'; $vals[] = $ns;
            if ($ns === 'paid' && !$o['paid_at']) { $set[] = 'paid_at=?'; $vals[] = now(); }
            if ($ns === 'shipped' && !$o['shipped_at']) { $set[] = 'shipped_at=?'; $vals[] = now(); }
            order_event($id, 'status', 'Status changed from ' . str_replace('_', ' ', $o['status']) . ' to ' . str_replace('_', ' ', $ns), $who);
        }
    }
    foreach (['carrier' => 60, 'tracking' => 80, 'admin_notes' => 4000] as $k => $max) {
        if (!array_key_exists($k, $in)) continue;
        $v = nul($k === 'admin_notes' ? s($in[$k], $max) : s1($in[$k], $max));
        if ($v === $o[$k]) continue;
        $set[] = "$k=?"; $vals[] = $v;
        if ($k === 'tracking' && $v) {
            $car = array_key_exists('carrier', $in) ? s1($in['carrier'], 60) : (string)$o['carrier'];
            order_event($id, 'tracking', 'Tracking number set: ' . ($car !== '' ? "$car " : '') . $v, $who);
        }
    }
    if (array_key_exists('shipping', $in)) {
        $sh = $in['shipping'] === null || $in['shipping'] === '' ? null : round(max(0, (float)$in['shipping']), 2);
        if ($sh !== ($o['shipping'] === null ? null : (float)$o['shipping'])) {
            $set[] = 'shipping=?'; $vals[] = $sh;
            $set[] = 'total=?'; $vals[] = round((float)$o['subtotal'] + ($sh ?? 0), 2);
            order_event($id, 'edit', 'Shipping set to ' . ($sh === null ? 'to be quoted' : money($sh)), $who);
        }
    }
    if ($set) {
        $set[] = 'updated_at=?'; $vals[] = now(); $vals[] = $id;
        db()->prepare('UPDATE orders SET ' . implode(',', $set) . ' WHERE id=?')->execute($vals);
    }
    out(['ok' => true]);
}

case 'POST admin/order/bulk': {
    $a = require_admin();
    $ns = (string)($in['status'] ?? '');
    if (!in_array($ns, ORDER_STATUSES, true)) fail('Unknown status');
    $n = 0;
    foreach (array_slice((array)($in['ids'] ?? []), 0, 500) as $id) {
        $st = db()->prepare('SELECT status, paid_at, shipped_at FROM orders WHERE id=?'); $st->execute([(int)$id]);
        $o = $st->fetch(); if (!$o || $o['status'] === $ns) continue;
        db()->prepare('UPDATE orders SET status=?, updated_at=?, paid_at=COALESCE(paid_at, CASE WHEN ?=\'paid\' THEN ? END), shipped_at=COALESCE(shipped_at, CASE WHEN ?=\'shipped\' THEN ? END) WHERE id=?')
            ->execute([$ns, now(), $ns, now(), $ns, now(), (int)$id]);
        order_event((int)$id, 'status', 'Status changed from ' . str_replace('_', ' ', $o['status']) . ' to ' . str_replace('_', ' ', $ns), $a['name'] ?: $a['email']);
        $n++;
    }
    out(['ok' => true, 'updated' => $n]);
}

case 'POST admin/order/note': {
    $a = require_admin();
    $t = s($in['text'] ?? '', 2000);
    if ($t === '') fail('Write a note first.');
    order_event((int)($in['id'] ?? 0), 'note', $t, $a['name'] ?: $a['email']);
    out(['ok' => true]);
}

case 'POST admin/order/delete':
    require_admin();
    db()->prepare('DELETE FROM orders WHERE id=?')->execute([(int)($in['id'] ?? 0)]);
    out(['ok' => true]);

case 'POST admin/email': {
    $a = require_admin();
    $to = s1($in['to'] ?? '', 160); $subject = s1($in['subject'] ?? '', 200); $text = s($in['body'] ?? '', 20000);
    if (!valid_email($to) || $subject === '' || $text === '') fail('Add a recipient, subject and message.');
    limit('admin_email', 120, 3600);
    $ok = send_mail($to, $subject, $text);
    $who = $a['name'] ?: $a['email'];
    if (!empty($in['order_id'])) order_event((int)$in['order_id'], 'email', ($ok ? 'Email sent: ' : 'Email failed: ') . $subject, $who);
    if (!empty($in['message_id']) && $ok) {
        $st = db()->prepare('SELECT replies FROM messages WHERE id=?'); $st->execute([(int)$in['message_id']]);
        $r = json_decode((string)$st->fetchColumn(), true) ?: [];
        $r[] = ['at' => now(), 'by' => $who, 'subject' => $subject, 'body' => $text];
        db()->prepare("UPDATE messages SET replies=?, status=CASE WHEN status='new' THEN 'replied' ELSE status END, updated_at=? WHERE id=?")
            ->execute([json_encode($r, JSON_UNESCAPED_UNICODE), now(), (int)$in['message_id']]);
    }
    if (!$ok) fail('The email could not be sent. ' . $GLOBALS['MAIL_ERROR'], 502);
    out(['ok' => true]);
}

case 'POST admin/message/update': {
    require_admin();
    $id = (int)($in['id'] ?? 0); $set = []; $vals = [];
    if (isset($in['status'])) { if (!in_array($in['status'], MESSAGE_STATUSES, true)) fail('Unknown status'); $set[] = 'status=?'; $vals[] = $in['status']; }
    if (array_key_exists('admin_notes', $in)) { $set[] = 'admin_notes=?'; $vals[] = nul(s($in['admin_notes'], 4000)); }
    if ($set) { $set[] = 'updated_at=?'; $vals[] = now(); $vals[] = $id; db()->prepare('UPDATE messages SET ' . implode(',', $set) . ' WHERE id=?')->execute($vals); }
    out(['ok' => true]);
}

case 'POST admin/message/delete':
    require_admin();
    db()->prepare('DELETE FROM messages WHERE id=?')->execute([(int)($in['id'] ?? 0)]);
    out(['ok' => true]);

case 'POST admin/subscriber/add': {
    require_admin();
    $e = s1($in['email'] ?? '', 160);
    if (!valid_email($e)) fail('Enter a valid email address.');
    db()->prepare('INSERT OR IGNORE INTO subscribers(created_at,email,source) VALUES(?,?,?)')->execute([now(), $e, 'added by admin']);
    out(['ok' => true]);
}

case 'POST admin/subscriber/delete':
    require_admin();
    db()->prepare('DELETE FROM subscribers WHERE id=?')->execute([(int)($in['id'] ?? 0)]);
    out(['ok' => true]);

case 'POST admin/settings': {
    require_admin();
    $bad = update_settings($in);
    $pub = publish();
    out(['ok' => true, 'invalid' => $bad, 'published' => $pub, 'settings' => admin_settings()]);
}

case 'POST admin/publish':
    require_admin();
    out(['ok' => true, 'published' => publish()]);

case 'POST admin/upload': {
    require_admin();
    $f = $_FILES['file'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) fail('Upload failed. Please try a smaller image (max 8 MB).');
    if ($f['size'] > 8 * 1024 * 1024) fail('Please use an image under 8 MB.');
    $info = @getimagesize($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$info['mime'] ?? ''] ?? null;
    if (!$ext) fail('Please upload a JPG, PNG, WEBP or GIF image.');
    $dir = web_root() . '/uploads';
    if (!is_dir($dir)) @mkdir($dir, 0755);
    if (!is_file("$dir/.htaccess")) @file_put_contents("$dir/.htaccess", "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|pl|py|cgi|sh)$\">\n  Require all denied\n</FilesMatch>\n");
    $name = gmdate('Ym') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) fail('Could not save the image on the server.', 500);
    @chmod("$dir/$name", 0644);
    out(['ok' => true, 'path' => "uploads/$name", 'width' => $info[0], 'height' => $info[1]]);
}

case 'POST admin/test_email': {
    $a = require_admin();
    limit('admin_email', 120, 3600);
    $cfg = settings();
    $ok = send_mail($cfg['notify_email'], 'Test email from your store dashboard', "This is a test from the " . $cfg['store_name'] . " dashboard.\n\nIf you're reading this, new order and message alerts will reach this inbox.\n\nSent by " . ($a['name'] ?: $a['email']) . '.');
    $ok ? out(['ok' => true, 'to' => $cfg['notify_email'], 'via' => $cfg['smtp_host'] ?: 'server mail']) : fail('Test email failed. ' . $GLOBALS['MAIL_ERROR'], 502);
}

case 'POST admin/admins/add': {
    require_admin();
    $email = s1($in['email'] ?? '', 160); $pw = (string)($in['password'] ?? '');
    if (!valid_email($email)) fail('Enter a valid email address.');
    if ($e = strong_password($pw)) fail($e);
    try { db()->prepare('INSERT INTO admins(email,name,pass_hash,created_at) VALUES(?,?,?,?)')->execute([$email, nul(s1($in['name'] ?? '', 80)), password_hash($pw, PASSWORD_DEFAULT), now()]); }
    catch (PDOException $e) { fail('That email already has access.'); }
    out(['ok' => true]);
}

case 'POST admin/admins/remove': {
    $a = require_admin();
    $id = (int)($in['id'] ?? 0);
    if ($id === (int)$a['id']) fail("You can't remove your own access.");
    db()->prepare('DELETE FROM admins WHERE id=?')->execute([$id]);
    out(['ok' => true]);
}

case 'GET admin/export': {
    require_admin(false);
    $data = ['exported_at' => now(), 'orders' => array_map('decode_order', db()->query('SELECT * FROM orders')->fetchAll()),
        'order_events' => db()->query('SELECT * FROM order_events')->fetchAll(), 'messages' => db()->query('SELECT * FROM messages')->fetchAll(),
        'subscribers' => db()->query('SELECT * FROM subscribers')->fetchAll()];
    foreach ($data['messages'] as &$m) unset($m['ip']);
    header('Content-Disposition: attachment; filename="store-backup-' . gmdate('Y-m-d') . '.json"');
    out($data);
}

default:
    fail('Not found', 404);
}
