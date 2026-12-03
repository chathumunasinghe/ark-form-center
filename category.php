<?php
require_once __DIR__ . '/includes/init.php'; require_once __DIR__ . '/includes/product_card.php'; require_once __DIR__ . '/includes/listing.php';
$st = $pdo->prepare("SELECT * FROM categories WHERE slug=? AND status='active'"); $st->execute([$_GET['slug'] ?? '']); $cat = $st->fetch();
if (!$cat) { http_response_code(404); $pageTitle = 'Category not found'; require __DIR__ . '/includes/header.php'; page_hero('Category not found'); echo '<div class="container section"><div class="empty-state"><i class="bi bi-folder-x"></i><p class="mt-3">This category is not available.</p><a class="btn btn-primary" href="' . url('products.php') . '">Browse all products</a></div></div>'; require __DIR__ . '/includes/footer.php'; exit; }
$pageTitle = $cat['name']; $metaDesc = (string)$cat['description'];
require __DIR__ . '/includes/header.php';
page_hero($cat['name'], ['Products' => 'products.php'], (string)$cat['description']);
render_listing($cat);
require __DIR__ . '/includes/footer.php';
