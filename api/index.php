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
if ($method === 'POST' && stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') === false) fail('Expected JSON', 415);
$in = $method === 'POST' ? body() : [];

switch ("$method $route") {

/* ================= public ================= */

case 'GET health':
    db();
    out(['ok' => true, 'php' => PHP_VERSION]);

case 'POST order': {
    if (!empty($in['website'])) out(['ok' => true, 'order_no' => 'CLA-' . strtoupper(bin2hex(random_bytes(3)))]); // honeypot
    limit('order', 6, 3600);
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
        $base = PRICES[$id] ?? (str_starts_with($id, 'ai-') ? CUSTOM_BASE_PRICE : null);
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
    $no = s1($in['order_no'] ?? '', 24);
    if (!preg_match('/^CLA-\d{6}-[A-Z0-9]{4}$/', $no)) $no = 'CLA-' . gmdate('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
    $exists = db()->prepare('SELECT 1 FROM orders WHERE order_no=?');
    $exists->execute([$no]);
    if ($exists->fetchColumn()) $no = 'CLA-' . gmdate('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
    $st = db()->prepare('INSERT INTO orders(order_no,created_at,status,email,phone,first_name,last_name,company,address1,address2,city,state,zip,country,items,subtotal,shipping,total,notes,newsletter,ip)
        VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $st->execute([$no, now(), 'new', $f['email'], nul($f['phone']), $f['first_name'], $f['last_name'], nul($f['company']), $f['address1'], nul($f['address2']),
        $f['city'], nul($f['state']), $f['zip'], $f['country'], json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), round($sub, 2), $ship, round($total, 2),
        nul($f['notes']), !empty($in['newsletter']) ? 1 : 0, client_ip()]);
    $oid = (int)db()->lastInsertId();
    order_event($oid, 'created', 'Order placed on the website');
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
            $cfg['payment_instructions'] . "\n\nNothing has been charged yet. If anything above needs changing, just reply to this email.\n\n" . $cfg['store_name'] . "\n" . $cfg['reply_to']);
        order_event($oid, 'email', $ok ? 'Order confirmation sent to customer' : 'Order confirmation email failed');
    }
    out(['ok' => true, 'order_no' => $no, 'subtotal' => round($sub, 2), 'shipping' => $ship, 'total' => round($total, 2)]);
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
    $orders = array_map('decode_order', db()->query('SELECT * FROM orders ORDER BY created_at DESC, id DESC')->fetchAll());
    $events = db()->query('SELECT id, order_id, created_at, actor, type, message FROM order_events ORDER BY created_at ASC, id ASC')->fetchAll();
    $messages = array_map(function ($m) { unset($m['ip']); $m['replies'] = $m['replies'] ? json_decode($m['replies'], true) : []; return $m; },
        db()->query('SELECT * FROM messages ORDER BY created_at DESC, id DESC')->fetchAll());
    $subs = db()->query('SELECT * FROM subscribers ORDER BY created_at DESC')->fetchAll();
    $admins = db()->query('SELECT id, email, name, created_at, last_login FROM admins ORDER BY id')->fetchAll();
    out(['ok' => true, 'me' => $a, 'orders' => $orders, 'events' => $events, 'messages' => $messages, 'subscribers' => $subs, 'admins' => $admins, 'settings' => settings(), 'server_time' => now()]);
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
    if (!$ok) fail('The server could not send this email. Check the sender address in Settings.', 502);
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
    foreach (['store_name' => 80, 'notify_email' => 160, 'from_email' => 160, 'reply_to' => 160, 'payment_instructions' => 1000] as $k => $max) {
        if (!array_key_exists($k, $in)) continue;
        $v = $k === 'payment_instructions' ? s($in[$k], $max) : s1($in[$k], $max);
        if (in_array($k, ['notify_email', 'from_email', 'reply_to'], true) && !valid_email($v)) fail('Check the email addresses.');
        save_setting($k, $v);
    }
    foreach (['notify_orders', 'notify_messages', 'customer_confirmation'] as $k) if (array_key_exists($k, $in)) save_setting($k, $in[$k] ? '1' : '0');
    out(['ok' => true, 'settings' => settings()]);
}

case 'POST admin/test_email': {
    $a = require_admin();
    limit('admin_email', 120, 3600);
    $cfg = settings();
    $ok = send_mail($cfg['notify_email'], 'Test email from your store dashboard', "This is a test from the " . $cfg['store_name'] . " dashboard.\n\nIf you're reading this, new order and message alerts will reach this inbox.\n\nSent by " . ($a['name'] ?: $a['email']) . '.');
    $ok ? out(['ok' => true]) : fail('The server could not send the test email.', 502);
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
