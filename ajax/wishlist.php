<?php
require_once __DIR__ . '/../includes/init.php';
if (!is_post()) json_out(['ok' => false], 405);
csrf_check();
$u = current_user();
if (!$u || $u['role'] !== 'customer') json_out(['ok' => false, 'message' => 'Please log in with a customer account.'], 401);
$pid = (int)post('product_id');
$ok = $pdo->prepare("SELECT id FROM products WHERE id=? AND status='published'"); $ok->execute([$pid]);
if (!$ok->fetch()) json_out(['ok' => false, 'message' => 'Product not found'], 404);
$ex = $pdo->prepare('SELECT 1 FROM wishlists WHERE user_id=? AND product_id=?'); $ex->execute([$u['id'], $pid]);
if ($ex->fetch()) { $pdo->prepare('DELETE FROM wishlists WHERE user_id=? AND product_id=?')->execute([$u['id'], $pid]); json_out(['ok' => true, 'on' => false]); }
$pdo->prepare('INSERT INTO wishlists (user_id,product_id) VALUES (?,?)')->execute([$u['id'], $pid]);
json_out(['ok' => true, 'on' => true]);
