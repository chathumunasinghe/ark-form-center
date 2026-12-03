<?php
require_once __DIR__ . '/includes/init.php';
header('Content-Type: application/xml; charset=utf-8');
$base=rtrim(url(''),'/');
$urls=['','about.php','products.php','students.php','office.php','packages.php','offers.php','contact.php','faqs.php','privacy-policy.php','terms.php','return-policy.php'];
$cats=$pdo->query("SELECT slug FROM categories WHERE status='active'")->fetchAll(PDO::FETCH_COLUMN); foreach($cats as $slug) $urls[]='category.php?slug='.rawurlencode($slug);
$prods=$pdo->query("SELECT slug FROM products WHERE status='published'")->fetchAll(PDO::FETCH_COLUMN); foreach($prods as $slug) $urls[]='product-details.php?slug='.rawurlencode($slug);
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
foreach(array_unique($urls) as $path){$loc=$base.($path===''?'/':'/'.$path); echo '<url><loc>'.htmlspecialchars($loc,ENT_XML1,'UTF-8').'</loc></url>';}
echo '</urlset>';
