<?php
require_once __DIR__ . '/_auth.php'; require_staff('products');
if (is_post()) {
    csrf_check(); $id = (int)post('id'); $a = post('action');
    if ($a === 'delete') {
        $im = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id=?'); $im->execute([$id]);
        try { $pdo->prepare('DELETE FROM products WHERE id=?')->execute([$id]); foreach ($im->fetchAll(PDO::FETCH_COLUMN) as $p) delete_upload($p); log_activity('delete', 'products', $id); flash('success', 'Product deleted. (Past orders keep their item names.)'); }
        catch (PDOException $e) { flash('danger', 'Could not delete this product.'); }
    } elseif (in_array($a, ['published', 'draft', 'archived'], true)) {
        $pdo->prepare('UPDATE products SET status=? WHERE id=?')->execute([$a, $id]); log_activity($a === 'published' ? 'publish' : ($a === 'draft' ? 'unpublish' : 'archive'), 'products', $id); flash('success', 'Product status updated.');
    }
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? admin_url('products.php'))); exit;
}
$q = trim($_GET['q'] ?? ''); $cat = (int)($_GET['category'] ?? 0); $st = $_GET['status'] ?? ''; $av = $_GET['availability'] ?? '';
$w = '1'; $par = [];
$segment = $_GET['segment'] ?? '';
if ($segment === 'office') $w .= " AND p.category_id IN (SELECT id FROM categories WHERE LOWER(name) LIKE '%office%')";
if ($q !== '') { $w .= ' AND (p.name LIKE ? OR p.sku LIKE ?)'; array_push($par, "%$q%", "%$q%"); }
if ($cat) { $w .= ' AND p.category_id=?'; $par[] = $cat; }
if (in_array($st, ['published', 'draft', 'archived'], true)) { $w .= ' AND p.status=?'; $par[] = $st; }
if (in_array($av, ['in_stock', 'out_of_stock', 'enquire'], true)) { $w .= ' AND p.availability=?'; $par[] = $av; }
$cnt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $w"); $cnt->execute($par); $pg = paginate((int)$cnt->fetchColumn(), 15, (int)($_GET['page'] ?? 1));
$s = $pdo->prepare("SELECT p.*, c.name cat, (SELECT image_path FROM product_images i WHERE i.product_id=p.id ORDER BY display_order,id LIMIT 1) cover FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE $w ORDER BY p.created_at DESC, p.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"); $s->execute($par); $rows = $s->fetchAll();
$cats = $pdo->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
admin_header('Products', 'products', '<a class="btn btn-primary" href="' . admin_url('product-edit.php') . '"><i class="bi bi-plus-lg"></i> Add product</a>');
?>
<div class="card-a">
<div class="d-flex flex-wrap gap-2 mb-3"><a class="btn btn-sm <?= $segment === 'office' ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= admin_url('products.php?segment=office') ?>"><i class="bi bi-briefcase me-1"></i>Office items</a><a class="btn btn-sm <?= $segment !== 'office' ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= admin_url('products.php') ?>">All products</a></div><form class="row g-2 mb-3"><div class="col-md-3"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search name or SKU"></div>
  <div class="col-md-2"><select class="form-select" name="category"><option value="">All categories</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><select class="form-select" name="status"><option value="">Any status</option><?php foreach (['published', 'draft', 'archived'] as $x): ?><option value="<?= $x ?>" <?= $st === $x ? 'selected' : '' ?>><?= ucfirst($x) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><select class="form-select" name="availability"><option value="">Any availability</option><?php foreach (['in_stock' => 'In stock', 'out_of_stock' => 'Out of stock', 'enquire' => 'Enquire'] as $k => $v): ?><option value="<?= $k ?>" <?= $av === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
  <div class="col-auto"><button class="btn btn-primary">Filter</button> <a class="btn btn-light" href="<?= admin_url('products.php') ?>">Reset</a></div></form>
<div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th></th><th>Product</th><th>Category</th><th>Price</th><th>Availability</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td><img src="<?= img($r['cover']) ?>" style="width:52px;height:52px;object-fit:cover;border-radius:.6rem" alt=""></td>
  <td><a class="fw-semibold" href="<?= admin_url('product-edit.php?id=' . $r['id']) ?>"><?= e($r['name']) ?></a> <?= $r['is_featured'] ? '<i class="bi bi-star-fill text-warning" title="Featured"></i>' : '' ?><div class="small text-muted"><?= e($r['sku']) ?></div></td>
  <td><?= e($r['cat'] ?: '-') ?></td>
  <td><?= $r['price'] === null ? '<span class="text-muted">Enquire</span>' : ($r['sale_price'] ? '<b>' . money($r['sale_price']) . '</b> <s class="text-muted small">' . money($r['price']) . '</s>' : money($r['price'])) ?></td>
  <td><?= avail_badge($r['availability']) ?></td>
  <td><span class="badge text-bg-<?= ['published' => 'success', 'draft' => 'secondary', 'archived' => 'dark'][$r['status']] ?>"><?= ucfirst($r['status']) ?></span></td>
  <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-secondary" target="_blank" href="<?= url('product-details.php?slug=' . urlencode($r['slug'])) ?>" title="View on site"><i class="bi bi-eye"></i></a>
    <a class="btn btn-sm btn-outline-primary" href="<?= admin_url('product-edit.php?id=' . $r['id']) ?>" title="Edit"><i class="bi bi-pencil"></i></a>
    <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
      <?php if ($r['status'] !== 'published'): ?><button name="action" value="published" class="btn btn-sm btn-outline-success" title="Publish"><i class="bi bi-cloud-upload"></i></button><?php else: ?><button name="action" value="draft" class="btn btn-sm btn-outline-warning" title="Unpublish"><i class="bi bi-cloud-slash"></i></button><?php endif; ?>
      <?php if ($r['status'] !== 'archived'): ?><button name="action" value="archived" class="btn btn-sm btn-outline-dark" title="Archive"><i class="bi bi-archive"></i></button><?php endif; ?></form>
    <?= confirm_delete_form('products.php', (int)$r['id']) ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-5">No products found</td></tr><?php endif; ?></tbody></table></div>
<div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2"><small class="text-muted"><?= $pg['total'] ?> product(s)</small><?= pager($pg) ?></div></div>
<?php admin_footer();
