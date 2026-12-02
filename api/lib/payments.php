<?php
/* Online payments: Stripe Checkout, Square payment links and PayPal orders. Card details never touch this server. */
declare(strict_types=1);
if (!defined('CLA_API')) { http_response_code(403); exit; }

function cents(float $n): int { return (int)round($n * 100); }
function pay_error(string $provider, string $msg): string {
    $m = substr($msg, 0, 300);
    save_setting('last_payment_error', gmdate('Y-m-d H:i') . " UTC, $provider: $m");
    return $m;
}
function order_lines(array $o): array {
    $lines = [];
    foreach ($o['items'] as $i) $lines[] = ['name' => mb_substr($i['name'] . ($i['color'] ? ' (' . $i['color'] . ')' : '') . ($i['engraving'] ? ' — engraving "' . $i['engraving'] . '"' : ''), 0, 120), 'qty' => (int)$i['qty'], 'unit' => (float)$i['price']];
    if ((float)$o['shipping'] > 0) $lines[] = ['name' => 'Shipping', 'qty' => 1, 'unit' => (float)$o['shipping']];
    return $lines;
}
function return_url(string $provider, string $orderNo): string { return site_url() . '/checkout.html?return=' . $provider . '&order=' . rawurlencode($orderNo); }

/**
 * Start an online payment for an order.
 * @return array{url?:string, error?:string}
 */
function start_payment(string $method, array $o): array {
    $s = settings();
    try {
        if ($method === 'stripe') {
            $f = ['mode' => 'payment', 'customer_email' => $o['email'], 'client_reference_id' => $o['order_no'], 'metadata[order_no]' => $o['order_no'],
                'success_url' => return_url('stripe', $o['order_no']) . '&session_id={CHECKOUT_SESSION_ID}', 'cancel_url' => site_url() . '/checkout.html?cancelled=' . rawurlencode($o['order_no'])];
            foreach (order_lines($o) as $n => $l) {
                $f["line_items[$n][quantity]"] = $l['qty'];
                $f["line_items[$n][price_data][currency]"] = 'usd';
                $f["line_items[$n][price_data][unit_amount]"] = cents($l['unit']);
                $f["line_items[$n][price_data][product_data][name]"] = $l['name'];
            }
            $r = http('POST', 'https://api.stripe.com/v1/checkout/sessions', ['Authorization: Bearer ' . $s['stripe_secret']], $f);
            if (empty($r['json']['url'])) return ['error' => pay_error('stripe', 'Stripe: ' . ($r['json']['error']['message'] ?? $r['error'] ?: 'HTTP ' . $r['status']))];
            set_payment_ref($o['id'], 'stripe', $r['json']['id']);
            return ['url' => $r['json']['url']];
        }
        if ($method === 'square') {
            $base = $s['square_mode'] === 'sandbox' ? 'https://connect.squareupsandbox.com' : 'https://connect.squareup.com';
            $items = array_map(fn($l) => ['name' => $l['name'], 'quantity' => (string)$l['qty'], 'base_price_money' => ['amount' => cents($l['unit']), 'currency' => 'USD']], order_lines($o));
            $body = ['idempotency_key' => $o['order_no'] . '-' . bin2hex(random_bytes(4)),
                'order' => ['location_id' => $s['square_location'], 'reference_id' => $o['order_no'], 'line_items' => $items],
                'checkout_options' => ['redirect_url' => return_url('square', $o['order_no'])], 'pre_populated_data' => ['buyer_email' => $o['email']]];
            $r = http('POST', $base . '/v2/online-checkout/payment-links', ['Authorization: Bearer ' . $s['square_token'], 'Content-Type: application/json', 'Square-Version: 2024-10-17'], json_encode($body));
            $link = $r['json']['payment_link'] ?? null;
            if (!$link || empty($link['url'])) return ['error' => pay_error('square', 'Square: ' . ($r['json']['errors'][0]['detail'] ?? $r['error'] ?: 'HTTP ' . $r['status']))];
            set_payment_ref($o['id'], 'square', (string)$link['order_id']);
            return ['url' => $link['url']];
        }
        if ($method === 'paypal') {
            [$base, $tok] = paypal_token();
            if (!$tok) return ['error' => pay_error('paypal', 'PayPal: could not sign in with the client ID and secret')];
            $lines = order_lines($o);
            $itemTotal = 0.0; $items = [];
            foreach ($lines as $l) if ($l['name'] !== 'Shipping') { $itemTotal += $l['unit'] * $l['qty']; $items[] = ['name' => mb_substr($l['name'], 0, 127), 'quantity' => (string)$l['qty'], 'unit_amount' => ['currency_code' => 'USD', 'value' => number_format($l['unit'], 2, '.', '')]]; }
            $ship = (float)$o['shipping'];
            $body = ['intent' => 'CAPTURE', 'purchase_units' => [['reference_id' => $o['order_no'], 'custom_id' => $o['order_no'], 'invoice_id' => $o['order_no'],
                'amount' => ['currency_code' => 'USD', 'value' => number_format($itemTotal + $ship, 2, '.', ''), 'breakdown' => ['item_total' => ['currency_code' => 'USD', 'value' => number_format($itemTotal, 2, '.', '')], 'shipping' => ['currency_code' => 'USD', 'value' => number_format($ship, 2, '.', '')]]],
                'items' => $items]],
                'application_context' => ['brand_name' => mb_substr($s['store_name'], 0, 127), 'user_action' => 'PAY_NOW', 'shipping_preference' => 'NO_SHIPPING',
                    'return_url' => site_url() . '/api/?r=pay/paypal_return&order=' . rawurlencode($o['order_no']), 'cancel_url' => site_url() . '/checkout.html?cancelled=' . rawurlencode($o['order_no'])]];
            $r = http('POST', $base . '/v2/checkout/orders', ['Authorization: Bearer ' . $tok, 'Content-Type: application/json'], json_encode($body));
            $url = '';
            foreach ($r['json']['links'] ?? [] as $l) if (($l['rel'] ?? '') === 'approve' || ($l['rel'] ?? '') === 'payer-action') $url = $l['href'];
            if (!$url) return ['error' => pay_error('paypal', 'PayPal: ' . ($r['json']['details'][0]['description'] ?? $r['json']['message'] ?? $r['error'] ?: 'HTTP ' . $r['status']))];
            set_payment_ref($o['id'], 'paypal', (string)$r['json']['id']);
            return ['url' => $url];
        }
    } catch (Throwable $e) { return ['error' => pay_error($method, $e->getMessage())]; }
    return ['error' => 'Unknown payment method'];
}

function paypal_token(): array {
    $s = settings();
    $base = $s['paypal_mode'] === 'sandbox' ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
    $r = http('POST', $base . '/v1/oauth2/token', ['Authorization: Basic ' . base64_encode($s['paypal_client_id'] . ':' . $s['paypal_secret'])], ['grant_type' => 'client_credentials']);
    return [$base, $r['json']['access_token'] ?? ''];
}

function set_payment_ref(int $id, string $method, string $ref): void {
    db()->prepare("UPDATE orders SET payment_method=?, payment_ref=?, payment_status='pending', updated_at=? WHERE id=?")->execute([$method, $ref, now(), $id]);
}
function order_by(string $col, string $val): ?array {
    if (!in_array($col, ['order_no', 'payment_ref', 'id'], true)) return null;
    $st = db()->prepare("SELECT * FROM orders WHERE $col=?"); $st->execute([$val]);
    $o = $st->fetch();
    return $o ? decode_order($o) : null;
}

/** Ask the provider whether this order has been paid. Marks it paid when it has. */
function check_payment(array $o, string $hint = ''): bool {
    if ($o['payment_status'] === 'paid') return true;
    $s = settings();
    if ($o['payment_method'] === 'stripe' && $o['payment_ref']) {
        $r = http('GET', 'https://api.stripe.com/v1/checkout/sessions/' . rawurlencode($o['payment_ref']), ['Authorization: Bearer ' . $s['stripe_secret']]);
        if (($r['json']['payment_status'] ?? '') === 'paid' && ($r['json']['client_reference_id'] ?? '') === $o['order_no']) { mark_paid($o, 'Stripe', ($r['json']['amount_total'] ?? 0) / 100, (string)($r['json']['payment_intent'] ?? '')); return true; }
    }
    if ($o['payment_method'] === 'square' && $o['payment_ref']) {
        $base = $s['square_mode'] === 'sandbox' ? 'https://connect.squareupsandbox.com' : 'https://connect.squareup.com';
        $r = http('GET', $base . '/v2/orders/' . rawurlencode($o['payment_ref']), ['Authorization: Bearer ' . $s['square_token'], 'Square-Version: 2024-10-17']);
        $so = $r['json']['order'] ?? [];
        $due = $so['net_amount_due_money']['amount'] ?? null;
        if (($so['state'] ?? '') === 'COMPLETED' || (!empty($so['tenders']) && $due === 0)) { mark_paid($o, 'Square', ($so['total_money']['amount'] ?? 0) / 100, (string)($so['tenders'][0]['id'] ?? '')); return true; }
    }
    if ($o['payment_method'] === 'paypal' && $o['payment_ref'] && $hint === 'capture') {
        [$base, $tok] = paypal_token();
        if ($tok) {
            $r = http('POST', $base . '/v2/checkout/orders/' . rawurlencode($o['payment_ref']) . '/capture', ['Authorization: Bearer ' . $tok, 'Content-Type: application/json', 'PayPal-Request-Id: cap-' . $o['order_no']], '{}');
            $st = $r['json']['status'] ?? '';
            if ($st !== 'COMPLETED' && ($r['json']['details'][0]['issue'] ?? '') === 'ORDER_ALREADY_CAPTURED') {
                $g = http('GET', $base . '/v2/checkout/orders/' . rawurlencode($o['payment_ref']), ['Authorization: Bearer ' . $tok]); $st = $g['json']['status'] ?? ''; $r = $g;
            }
            if ($st === 'COMPLETED') {
                $cap = $r['json']['purchase_units'][0]['payments']['captures'][0] ?? [];
                mark_paid($o, 'PayPal', (float)($cap['amount']['value'] ?? $o['total']), (string)($cap['id'] ?? ''));
                return true;
            }
            pay_error('paypal', 'PayPal capture: ' . ($r['json']['details'][0]['description'] ?? $r['json']['message'] ?? 'not completed'));
        }
    }
    return false;
}

function mark_paid(array $o, string $provider, float $amount, string $ref): void {
    $fresh = order_by('id', (string)$o['id']);
    if (!$fresh || $fresh['payment_status'] === 'paid') return;
    $status = in_array($fresh['status'], ['new', 'awaiting_payment'], true) ? 'paid' : $fresh['status'];
    db()->prepare("UPDATE orders SET payment_status='paid', amount_paid=?, status=?, paid_at=COALESCE(paid_at, ?), updated_at=? WHERE id=?")->execute([$amount, $status, now(), now(), $o['id']]);
    order_event((int)$o['id'], 'payment', "Payment received via $provider: " . money($amount) . ($ref ? " (ref $ref)" : ''));
    if ($status !== $fresh['status']) order_event((int)$o['id'], 'status', 'Status changed from ' . str_replace('_', ' ', $fresh['status']) . ' to paid', $provider);
    $cfg = settings();
    if ($cfg['notify_orders'] === '1') send_mail($cfg['notify_email'], "Payment received for {$o['order_no']} (" . money($amount) . ")", "Payment received via $provider for order {$o['order_no']}: " . money($amount) . "\n\nCustomer: {$o['first_name']} {$o['last_name']} <{$o['email']}>\n\nOpen it in the dashboard: " . site_url() . "/admin.html#orders/{$o['id']}");
    if ($cfg['customer_confirmation'] === '1') {
        $ok = send_mail($o['email'], "Payment received — order {$o['order_no']}", "Hi {$o['first_name']},\n\nWe've received your payment of " . money($amount) . " for order {$o['order_no']}. Thank you!\n\n" .
            ((array_filter($o['items'], fn($i) => $i['engraving'] !== '')) ? "We'll email your engraving proof for approval before we engrave anything.\n\n" : "We'll start making your apron now and email you the tracking number when it ships.\n\n") . $cfg['store_name']);
        order_event((int)$o['id'], 'email', $ok ? 'Payment confirmation sent to customer' : 'Payment confirmation email failed');
    }
    alert_webhook("💳 Payment received: {$o['order_no']} — " . money($amount) . " via $provider ({$o['first_name']} {$o['last_name']})");
}
