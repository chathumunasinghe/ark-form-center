<?php
require_once __DIR__ . '/../includes/init.php';
if (!is_post()) json_out(['ok' => false, 'message' => 'Invalid request'], 405);
csrf_check();
if (!cart_user_id()) json_out(['ok' => false, 'login_required' => true, 'message' => 'Please log in or create an account to add products to your cart.'], 401);
$action = post('action');
if ($action === 'add') {
    $r = cart_add((int)post('product_id'), post('variant_id') !== '' ? (int)post('variant_id') : null, (int)post('qty', '1'));
    if ($r === true) json_out(['ok' => true, 'count' => cart_count(), 'message' => 'Added to your cart']);
    json_out(['ok' => false, 'message' => $r], 422);
}
json_out(['ok' => false, 'message' => 'Unknown action'], 400);
