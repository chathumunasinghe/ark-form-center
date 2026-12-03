<?php
require_once __DIR__ . '/includes/init.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit; }
$raw = file_get_contents('php://input') ?: '';
$signature = (string)($_SERVER['HTTP_X_SFPY_SIGNATURE'] ?? '');
try {
    if (!safepay_handle_webhook($raw, $signature)) { http_response_code(400); echo 'Invalid webhook'; exit; }
    http_response_code(200); echo 'OK';
} catch (Throwable $e) {
    error_log('ARK Safepay webhook error: ' . $e->getMessage());
    http_response_code(500); echo 'Webhook processing failed';
}
