<?php
require_once __DIR__ . '/_auth.php'; require_staff('products');
$id = (int)($_GET['id'] ?? 0); $p = null; $errors = [];
if ($id) { $s = $pdo->prepare('SELECT * FROM products WHERE id=?'); $s->execute([$id]); $p = $s->fetch(); if (!$p) { flash('danger', 'Product not found.'); redirect('admin/products.php'); } }
$cats = $pdo->query('SELECT id,name FROM categories ORDER BY display_order,name')->fetchAll();
$levels = $pdo->query('SELECT id,name FROM education_levels ORDER BY display_order')->fetchAll();
$selLv = $id ? array_map('intval', $pdo->query('SELECT level_id FROM product_levels WHERE product_id=' . $id)->fetchAll(PDO::FETCH_COLUMN)) : [];
if (is_post()) {
    csrf_check();
    $d = ['name' => post('name'), 'category_id' => (int)post('category_id') ?: null, 'sku' => post('sku') ?: null, 'short_description' => post('short_description') ?: null, 'description' => post('description') ?: null, 'specifications' => post('specifications') ?: null,
          'price' => post('price') === '' ? null : post('price'), 'sale_price' => post('sale_price') === '' ? null : post('sale_price'), 'availability' => post('availability'), 'is_featured' => isset($_POST['is_featured']) ? 1 : 0, 'status' => post('status')];
    if (mb_strlen($d['name']) < 2) $errors[] = 'Product name is required.';
    foreach (['price', 'sale_price'] as $f) if ($d[$f] !== null && (!is_numeric($d[$f]) || $d[$f] < 0)) $errors[] = ucfirst(str_replace('_', ' ', $f)) . ' must be a positive number.';
    if (!$errors && $d['sale_price'] !== null && ($d['price'] === null || (float)$d['sale_price'] >= (float)$d['price'])) $errors[] = 'Sale price must be lower than the regular price.';
    if (!in_array($d['availability'], ['in_stock', 'out_of_stock', 'enquire'], true)) $errors[] = 'Invalid availability.';
    if (!in_array($d['status'], ['published', 'draft', 'archived'], true)) $errors[] = 'Invalid status.';
    if (!$errors && $d['availability'] === 'in_stock' && $d['price'] === null && !array_filter((array)($_POST['variant_price'] ?? []), fn($x) => $x !== '')) $errors[] = 'An “In stock” product needs a price (or variant prices). Use “Enquire for price” otherwise.';
    if (!$errors && $d['sku']) { $c = $pdo->prepare('SELECT 1 FROM products WHERE sku=? AND id<>?'); $c->execute([$d['sku'], $id]); if ($c->fetch()) $errors[] = 'That SKU is already used.'; }
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $d['slug'] = unique_slug('products', $d['name'], $id ?: null);
            if ($id) { $pdo->prepare('UPDATE products SET ' . implode(',', array_map(fn($k) => "`$k`=?", array_keys($d))) . ' WHERE id=?')->execute([...array_values($d), $id]); }
            else { $pdo->prepare('INSERT INTO products (' . implode(',', array_map(fn($k) => "`$k`", array_keys($d))) . ') VALUES (' . implode(',', array_fill(0, count($d), '?')) . ')')->execute(array_values($d)); $id = (int)$pdo->lastInsertId(); }
            /* existing images: remove + reorder */
            $toDelete = array_map('intval', (array)($_POST['img_remove'] ?? []));
            foreach ((array)($_POST['img_order'] ?? []) as $iid => $ord) { $iid = (int)$iid;
                if (in_array($iid, $toDelete, true)) { $g = $pdo->prepare('SELECT image_path FROM product_images WHERE id=? AND product_id=?'); $g->execute([$iid, $id]); if ($pth = $g->fetchColumn()) { delete_upload($pth); $pdo->prepare('DELETE FROM product_images WHERE id=?')->execute([$iid]); } }
                else $pdo->prepare('UPDATE product_images SET display_order=? WHERE id=? AND product_id=?')->execute([(int)$ord, $iid, $id]); }
            /* new uploads */
            if (!empty($_FILES['new_images']['name'][0])) { $next = (int)$pdo->query('SELECT COALESCE(MAX(display_order),0)+1 FROM product_images WHERE product_id=' . $id)->fetchColumn();
                foreach ($_FILES['new_images']['name'] as $i => $nm) { if ($_FILES['new_images']['error'][$i] === UPLOAD_ERR_NO_FILE) continue; $path = upload_image('new_images', 'products', null, $i); if ($path) $pdo->prepare('INSERT INTO product_images (product_id,image_path,display_order) VALUES (?,?,?)')->execute([$id, $path, $next++]); } }
            /* variants */
            $pdo->prepare('DELETE FROM product_variants WHERE product_id=?')->execute([$id]);
            foreach ((array)($_POST['variant_name'] ?? []) as $i => $vn) { $vn = trim((string)$vn); if ($vn === '') continue; $vp = trim((string)($_POST['variant_price'][$i] ?? ''));
                $pdo->prepare('INSERT INTO product_variants (product_id,variant_name,price) VALUES (?,?,?)')->execute([$id, mb_substr($vn, 0, 120), ($vp !== '' && is_numeric($vp)) ? $vp : null]); }
            $pdo->prepare('DELETE FROM product_levels WHERE product_id=?')->execute([$id]);
            foreach (array_unique(array_map('intval', (array)($_POST['levels'] ?? []))) as $lid) $pdo->prepare('INSERT IGNORE INTO product_levels (product_id,level_id) VALUES (?,?)')->execute([$id, $lid]);
            $pdo->commit(); log_activity($p ? 'update' : 'create', 'products', $id, $d['name']); flash('success', 'Product saved.'); redirect('admin/products.php');
        } catch (RuntimeException $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $errors[] = $ex->getMessage(); }
        catch (PDOException $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $errors[] = 'Could not save the product.'; if (APP_DEBUG) $errors[] = $ex->getMessage(); }
    }
    $p = array_merge($p ?? [], $_POST); $p['is_featured'] = isset($_POST['is_featured']); $selLv = array_map('intval', (array)($_POST['levels'] ?? []));
}
$imgs = $id ? $pdo->query('SELECT * FROM product_images WHERE product_id=' . $id . ' ORDER BY display_order,id')->fetchAll() : [];
$vars = $id ? $pdo->query('SELECT * FROM product_variants WHERE product_id=' . $id . ' ORDER BY id')->fetchAll() : [];
if (is_post() && $errors) { $vars = []; foreach ((array)($_POST['variant_name'] ?? []) as $i => $vn) $vars[] = ['variant_name' => $vn, 'price' => $_POST['variant_price'][$i] ?? '']; }
$v = fn($k, $d = '') => e($p[$k] ?? $d);
admin_header($id ? 'Edit product' : 'Add product', 'products', '<a class="btn btn-light" href="' . admin_url('products.php') . '"><i class="bi bi-arrow-left"></i> Back</a>');
foreach ($errors as $er) echo '<div class="alert alert-danger py-2">' . e($er) . '</div>';
?>
<form method="post" enctype="multipart/form-data" class="needs-validation" novalidate><?= csrf_field() ?>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="card-a mb-3"><h2>Basic information</h2><div class="row g-3">
      <div class="col-12"><label class="form-label">Product name *</label><input class="form-control" name="name" required value="<?= $v('name') ?>"></div>
      <div class="col-md-6"><label class="form-label">Category</label><select class="form-select" name="category_id"><option value="">- None -</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= ($p['category_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-6"><label class="form-label">SKU / code <small class="text-muted">(optional)</small></label><input class="form-control" name="sku" value="<?= $v('sku') ?>"></div>
      <div class="col-12"><label class="form-label">Short description</label><input class="form-control" name="short_description" maxlength="500" value="<?= $v('short_description') ?>"></div>
      <div class="col-12"><label class="form-label">Full description</label><textarea class="form-control" name="description" rows="5"><?= $v('description') ?></textarea></div>
      <div class="col-12"><label class="form-label">Specifications</label><textarea class="form-control" name="specifications" rows="4" placeholder="Size: A4&#10;Pages: 100"><?= $v('specifications') ?></textarea><div class="form-text">One per line, in “Label: value” format.</div></div></div></div>
    <div class="card-a mb-3"><h2>Images</h2>
      <?php if ($imgs): ?><div class="d-flex flex-wrap gap-3 mb-3"><?php foreach ($imgs as $im): ?><div><div class="img-tile"><img src="<?= img($im['image_path']) ?>" alt=""></div>
        <input type="number" class="form-control form-control-sm mt-1" style="width:110px" name="img_order[<?= $im['id'] ?>]" value="<?= (int)$im['display_order'] ?>" title="Display order (lower first)">
        <div class="form-check small mt-1"><input class="form-check-input" type="checkbox" name="img_remove[]" value="<?= $im['id'] ?>" id="rm<?= $im['id'] ?>"><label class="form-check-label text-danger" for="rm<?= $im['id'] ?>">Remove</label></div></div><?php endforeach; ?></div><?php endif; ?>
      <label class="form-label">Add images</label><input class="form-control" type="file" name="new_images[]" multiple accept="image/jpeg,image/png,image/webp,image/gif" data-preview="#newPrev"><div class="form-text">JPG, PNG, WEBP or GIF · max <?= MAX_UPLOAD_MB ?> MB each. The image with the lowest order is the cover.</div><div class="d-flex flex-wrap gap-2 mt-2" id="newPrev"></div></div>
    <div class="card-a mb-3"><h2>Suitable for student levels</h2><p class="small text-muted">Tick every level this product suits - it will appear in the Students section.</p><div class="row g-1"><?php foreach ($levels as $lv): ?><div class="col-md-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="levels[]" value="<?= $lv['id'] ?>" id="lv<?= $lv['id'] ?>" <?= in_array((int)$lv['id'], $selLv, true) ? 'checked' : '' ?>><label class="form-check-label" for="lv<?= $lv['id'] ?>"><?= e($lv['name']) ?></label></div></div><?php endforeach; ?></div></div>
    <div class="card-a" data-repeat="#varTpl"><div class="d-flex justify-content-between"><h2>Variants / sizes</h2><button type="button" class="btn btn-sm btn-outline-primary" data-add-row><i class="bi bi-plus"></i> Add variant</button></div>
      <p class="small text-muted">Optional. Leave price empty to use the product price.</p><div class="repeat-list"><?php foreach ($vars as $x): ?><div class="repeat-row"><input class="form-control" name="variant_name[]" placeholder="e.g. A4 / Blue" value="<?= e($x['variant_name']) ?>"><input class="form-control" style="max-width:160px" type="number" step="0.01" min="0" name="variant_price[]" placeholder="Price" value="<?= e($x['price']) ?>"><button type="button" class="btn btn-outline-danger" data-del-row><i class="bi bi-x"></i></button></div><?php endforeach; ?></div></div>
    <template id="varTpl"><div class="repeat-row"><input class="form-control" name="variant_name[]" placeholder="e.g. A4 / Blue"><input class="form-control" style="max-width:160px" type="number" step="0.01" min="0" name="variant_price[]" placeholder="Price"><button type="button" class="btn btn-outline-danger" data-del-row><i class="bi bi-x"></i></button></div></template>
  </div>
  <div class="col-lg-4">
    <div class="card-a mb-3"><h2>Publish</h2>
      <label class="form-label">Status</label><select class="form-select mb-3" name="status"><?php foreach (['published' => 'Published', 'draft' => 'Draft (hidden)', 'archived' => 'Archived'] as $k => $l): ?><option value="<?= $k ?>" <?= ($p['status'] ?? 'draft') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" name="is_featured" id="feat" <?= !empty($p['is_featured']) ? 'checked' : '' ?>><label class="form-check-label" for="feat">Featured on homepage</label></div>
      <button class="btn btn-primary w-100"><i class="bi bi-check2"></i> Save product</button></div>
    <div class="card-a"><h2>Price &amp; availability</h2>
      <label class="form-label">Availability</label><select class="form-select mb-3" name="availability"><?php foreach (['in_stock' => 'In stock (can be ordered)', 'out_of_stock' => 'Out of stock', 'enquire' => 'Enquire for price / quote only'] as $k => $l): ?><option value="<?= $k ?>" <?= ($p['availability'] ?? 'in_stock') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      <label class="form-label">Regular price</label><input class="form-control mb-3" type="number" step="0.01" min="0" name="price" value="<?= $v('price') ?>" placeholder="Leave empty = enquire">
      <label class="form-label">Sale price <small class="text-muted">(optional)</small></label><input class="form-control" type="number" step="0.01" min="0" name="sale_price" value="<?= $v('sale_price') ?>"></div>
  </div>
</div></form>
<?php admin_footer();
