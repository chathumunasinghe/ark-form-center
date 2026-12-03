<?php
require_once __DIR__ . '/includes/init.php'; require_once __DIR__ . '/includes/product_card.php'; require_once __DIR__ . '/includes/listing.php';
$pageTitle = 'Products'; $metaDesc = 'Browse stationery, paper, printing supplies, office accessories, files and art & craft at ARK Form Center.';
require __DIR__ . '/includes/header.php';
page_hero('Products', [], 'Browse the full catalogue - filter by category, search, and sort by price.');
render_listing(null);
require __DIR__ . '/includes/footer.php';
