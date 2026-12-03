<?php
require_once __DIR__ . '/../../includes/init.php';
header('Access-Control-Allow-Origin: *');
$type = $_GET['type'] ?? 'products';
$limit = min(100, max(1, (int)($_GET['limit'] ?? 30)));
try {
  if ($type === 'categories') {
    $q=$pdo->query("SELECT id,name,slug,description,image_path FROM categories WHERE status='active' ORDER BY display_order,name LIMIT ".$limit);
    $rows=$q->fetchAll(); foreach($rows as &$r) $r['image_url']=$r['image_path'] ? url($r['image_path']) : null; unset($r);
  } elseif ($type === 'packages') {
    $q=$pdo->prepare("SELECT id,title,slug,description,audience,normal_price,package_price,image_path,status FROM packages WHERE status='active' AND (valid_from IS NULL OR valid_from<=CURDATE()) AND (valid_until IS NULL OR valid_until>=CURDATE()) ORDER BY is_featured DESC,id DESC LIMIT ".$limit); $q->execute(); $rows=$q->fetchAll(); foreach($rows as &$r) $r['image_url']=$r['image_path'] ? url($r['image_path']) : null; unset($r);
  } elseif ($type === 'products') {
    $q=$pdo->prepare("SELECT p.id,p.name,p.slug,p.sku,p.short_description,p.price,p.sale_price,p.availability,p.is_featured,c.name category,(SELECT image_path FROM product_images i WHERE i.product_id=p.id ORDER BY display_order,id LIMIT 1) image_path FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.status='published' ORDER BY p.is_featured DESC,p.id DESC LIMIT ".$limit); $q->execute(); $rows=$q->fetchAll(); foreach($rows as &$r) $r['image_url']=$r['image_path'] ? url($r['image_path']) : null; unset($r);
  } else json_out(['ok'=>false,'error'=>'type must be products, categories or packages'],400);
  json_out(['ok'=>true,'type'=>$type,'count'=>count($rows),'data'=>$rows]);
} catch(Throwable $e) { json_out(['ok'=>false,'error'=>'Unable to load catalogue data'],500); }
