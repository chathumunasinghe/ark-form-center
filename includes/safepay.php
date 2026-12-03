<?php
/** Safepay Express Checkout helper. Never expose the private key to browser code. */
function safepay_base_url(): string {
    return SAFEPAY_ENV === 'production' ? 'https://api.getsafepay.com' : 'https://sandbox.api.getsafepay.com';
}
function safepay_request(string $method, string $path, ?array $payload = null, bool $secretAuth = false): array {
    if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL extension is required for Safepay.');
    $ch = curl_init(safepay_base_url() . '/' . ltrim($path, '/'));
    $headers = ['Accept: application/json', 'Content-Type: application/json'];
    if ($secretAuth) $headers[] = 'X-SFPY-MERCHANT-SECRET: ' . SAFEPAY_SECRET_KEY;
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => strtoupper($method), CURLOPT_HTTPHEADER => $headers, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 25]);
    if ($payload !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_SLASHES));
    $raw = curl_exec($ch); $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
    if ($raw === false) throw new RuntimeException('Safepay connection failed: ' . $err);
    $data = json_decode($raw, true);
    if ($status < 200 || $status >= 300 || !is_array($data)) throw new RuntimeException('Safepay API request failed (HTTP ' . $status . ').');
    if (isset($data['status']['errors']) && $data['status']['errors']) throw new RuntimeException('Safepay rejected the payment request. Check your merchant configuration.');
    return $data;
}
function safepay_start_checkout(array $order): array {
    if (!SAFEPAY_ENABLED) throw new RuntimeException('Safepay is not configured. Add the merchant API keys in config/config.php.');
    // Safepay expects amounts in the smallest currency denomination (PKR paisa).
    $trackerResponse = safepay_request('POST', '/order/payments/v3/', [
        'merchant_api_key' => SAFEPAY_PUBLIC_KEY,
        'intent' => 'CYBERSOURCE', 'mode' => 'payment', 'currency' => 'PKR',
        'amount' => (int)round(((float)$order['total_amount']) * 100),
        'entry_mode' => 'raw',
        'metadata' => ['source' => 'ark-form-center', 'order_id' => (string)$order['id'], 'order_number' => (string)$order['order_number']]
    ]);
    $tracker = $trackerResponse['data']['tracker']['token'] ?? $trackerResponse['tracker']['token'] ?? '';
    if (!$tracker) throw new RuntimeException('Safepay did not return a payment tracker.');
    $tokenResponse = safepay_request('POST', '/client/passport/v1/token', null, true);
    $tbt = $tokenResponse['data'] ?? '';
    if (is_array($tbt)) $tbt = $tbt['token'] ?? '';
    if (!$tbt) throw new RuntimeException('Safepay did not return a checkout authentication token.');
    $base = safepay_base_url();
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = preg_replace('/[^A-Za-z0-9.:-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $redirect = $scheme . '://' . $host . url('safepay-return.php');
    $cancel = $scheme . '://' . $host . url('safepay-return.php?cancel=1');
    $checkoutBase = SAFEPAY_ENV === 'production' ? 'https://getsafepay.com/checkout/pay' : 'https://sandbox.api.getsafepay.com/checkout/pay';
    $query = http_build_query(['tracker' => $tracker, 'tbt' => $tbt, 'environment' => SAFEPAY_ENV, 'source' => 'hosted', 'redirect_url' => $redirect, 'cancel_url' => $cancel]);
    return ['tracker' => $tracker, 'url' => $checkoutBase . '?' . $query];
}
function safepay_fetch_tracker(string $tracker): array {
    if (!SAFEPAY_ENABLED || !preg_match('/^track_[A-Za-z0-9-]+$/', $tracker)) throw new RuntimeException('Invalid payment tracker.');
    return safepay_request('GET', '/reporter/api/v1/payments/' . rawurlencode($tracker), null, true);
}
function safepay_confirm_order(string $tracker): bool {
    global $pdo;
    $result = safepay_fetch_tracker($tracker);
    $trackerData = $result['data']['tracker'] ?? $result['tracker'] ?? [];
    $state = $trackerData['state'] ?? '';
    if ($state !== 'TRACKER_ENDED') return false;
    $totals = $trackerData['purchase_totals'] ?? [];
    $base = $totals['base_amount'] ?? [];
    $quote = $totals['quote_amount'] ?? [];
    $gatewayCurrency = strtoupper((string)($base['currency'] ?? $quote['currency'] ?? ''));
    $gatewayAmount = isset($base['amount']) ? (float)$base['amount'] : (isset($quote['amount']) && $gatewayCurrency === 'PKR' ? (float)$quote['amount'] : -1);
    if ($gatewayCurrency !== 'PKR' || $gatewayAmount < 0) return false;
    $q = $pdo->prepare("SELECT p.order_id, p.amount, o.total_amount FROM payments p JOIN orders o ON o.id=p.order_id WHERE p.method='safepay' AND p.reference=? LIMIT 1");
    $q->execute([$tracker]); $row = $q->fetch();
    if (!$row || abs((float)$row['amount'] - (float)$row['total_amount']) > 0.01 || abs($gatewayAmount / 100 - (float)$row['total_amount']) > 0.01) return false;
    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE payments SET status='paid', paid_at=COALESCE(paid_at,NOW()) WHERE order_id=? AND method='safepay' AND reference=?")->execute([$row['order_id'], $tracker]);
        $pdo->prepare("UPDATE orders SET payment_status='paid' WHERE id=? AND payment_method='safepay'")->execute([$row['order_id']]);
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    return true;
}

/** Verify and apply a Safepay payment.succeeded webhook using the raw request body. */
function safepay_handle_webhook(string $raw, string $signature): bool {
    global $pdo;
    if (!defined('SAFEPAY_WEBHOOK_SECRET') || SAFEPAY_WEBHOOK_SECRET === '' || $signature === '') return false;
    $expected = hash_hmac('sha512', $raw, SAFEPAY_WEBHOOK_SECRET);
    if (!hash_equals($expected, strtolower(trim($signature)))) return false;
    $event = json_decode($raw, true);
    if (!is_array($event) || empty($event['token']) || empty($event['type'])) return false;
    $eventId = (string)$event['token'];
    try {
        $pdo->prepare('INSERT INTO safepay_webhook_events (event_token,event_type,payload) VALUES (?,?,?)')->execute([$eventId, (string)$event['type'], $raw]);
    } catch (PDOException $e) {
        // Duplicate deliveries are expected; continue so the idempotent payment update can be retried.
        if (($e->errorInfo[1] ?? 0) !== 1062) throw $e;
    }
    if ($event['type'] !== 'payment.succeeded') return true;
    $data = $event['data'] ?? [];
    if (($data['state'] ?? '') !== 'TRACKER_ENDED') return true;
    $tracker = (string)($data['tracker'] ?? '');
    $amount = isset($data['amount']) ? ((float)$data['amount'] / 100) : -1;
    $currency = strtoupper((string)($data['currency'] ?? ''));
    if (!preg_match('/^track_[A-Za-z0-9-]+$/', $tracker) || $currency !== 'PKR') return true;
    $q = $pdo->prepare("SELECT p.order_id,p.amount,o.total_amount FROM payments p JOIN orders o ON o.id=p.order_id WHERE p.method='safepay' AND p.reference=? LIMIT 1");
    $q->execute([$tracker]); $row = $q->fetch();
    if (!$row || abs((float)$row['amount'] - $amount) > 0.01 || abs((float)$row['total_amount'] - $amount) > 0.01) return true;
    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE payments SET status='paid',paid_at=COALESCE(paid_at,NOW()) WHERE order_id=? AND method='safepay' AND reference=?")->execute([$row['order_id'], $tracker]);
        $pdo->prepare("UPDATE orders SET payment_status='paid' WHERE id=? AND payment_method='safepay'")->execute([$row['order_id']]);
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    return true;
}
