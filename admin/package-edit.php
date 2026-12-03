<?php
require_once __DIR__ . '/_auth.php'; require_staff('packages');
$id = (int)($_GET['id'] ?? 0); $p = null; $errors = [];
if ($id) { $s = $pdo->prepare('SELECT * FROM packages WHERE id=?'); $s->execute([$id]); $p = $s->fetch(); if (!$p) { flash('danger', 'Package not found.'); redirect('admin/packages.php'); } }
$levels = $pdo->query('SELECT id,name FROM education_levels ORDER BY display_order')->fetchAll();
$prods = $pdo->query("SELECT id,name FROM products WHERE status<>'archived' ORDER BY name")->fetchAll();
if (is_post()) {
    csrf_check();
    $d = ['title' => post('title'), 'description' => post('description') ?: null, 'conditions_text' => post('conditions_text') ?: null, 'normal_price' => post('normal_price') === '' ? null : post('normal_price'), 'package_price' => post('package_price') === '' ? null : post('package_price'),
          'valid_from' => post('valid_from') ?: null, 'valid_until' => post('valid_until') ?: null, 'audience' => post('audience'), 'level_id' => (int)post('level_id') ?: null, 'is_featured' => isset($_POST['is_featured']) ? 1 : 0, 'status' => post('status')];
    if (mb_strlen($d['title']) < 2) $errors[] = 'Package title is required.';
    foreach (['normal_price', 'package_price'] as $f) if ($d[$f] !== null && (!is_numeric($d[$f]) || $d[$f] < 0)) $errors[] = 'Prices must be positive numbers.';
    if (!$errors && $d['normal_price'] !== null && $d['package_price'] !== null && (float)$d['package_price'] > (float)$d['normal_price']) $errors[] = 'Package price should not be higher than the normal price.';
    if ($d['valid_from'] && $d['valid_until'] && $d['valid_until'] < $d['valid_from']) $errors[] = 'Valid-until date must be after the start date.';
    if (!in_array($d['status'], ['active', 'inactive', 'expired'], true)) $errors[] = 'Invalid status.';
    if (!in_array($d['audience'], ['general', 'student', 'office'], true)) $errors[] = 'Invalid audience.';
    if ($d['audience'] !== 'student') $d['level_id'] = null;
    if ($d['audience'] === 'student' && !$d['level_id']) $errors[] = 'Please choose the student level for a student package.';
    $items = []; foreach ((array)($_POST['item_name'] ?? []) as $i => $nm) { $nm = trim((string)$nm); if ($nm === '') continue; $items[] = [mb_substr($nm, 0, 180), max(1, (int)($_POST['item_qty'][$i] ?? 1)), (int)($_POST['item_product'][$i] ?? 0) ?: null]; }
    if (!$errors && !$items) $errors[] = 'Add at least one included item.';
    if (!$errors) {
        try {
            $d['image_path'] = upload_image('image', 'packages', $p['image_path'] ?? null);
            if ($d['valid_until'] && $d['valid_until'] < date('Y-m-d') && $d['status'] === 'active') $d['status'] = 'expired';
            $pdo->beginTransaction(); $d['slug'] = unique_slug('packages', $d['title'], $id ?: null);
            if ($id) $pdo->prepare('UPDATE packages SET ' . implode(',', array_map(fn($k) => "`$k`=?", array_keys($d))) . ' WHERE id=?')->execute([...array_values($d), $id]);
            else { $pdo->prepare('INSERT INTO packages (' . implode(',', array_map(fn($k) => "`$k`", array_keys($d))) . ') VALUES (' . implode(',', array_fill(0, count($d), '?')) . ')')->execute(array_values($d)); $id = (int)$pdo->lastInsertId(); }
            $pdo->prepare('DELETE FROM package_items WHERE package_id=?')->execute([$id]);
            foreach ($items as [$nm, $q, $pr]) $pdo->prepare('INSERT INTO package_items (package_id,product_id,item_name,quantity) VALUES (?,?,?,?)')->execute([$id, $pr, $nm, $q]);
            $pdo->commit(); log_activity($p ? 'update' : 'create', 'packages', $id, $d['title']); flash('success', 'Package saved.'); redirect('admin/packages.php');
        } catch (RuntimeException $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $errors[] = $ex->getMessage(); }
        catch (PDOException $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $errors[] = 'Could not save the package.'; if (APP_DEBUG) $errors[] = $ex->getMessage(); }
    }
    $p = array_merge($p ?? [], $_POST);
}
$its = $id ? $pdo->query('SELECT * FROM package_items WHERE package_id=' . $id . ' ORDER BY id')->fetchAll() : [['item_name' => '', 'quantity' => 1, 'product_id' => null]];
if (is_post() && $errors) { $its = []; foreach ((array)($_POST['item_name'] ?? []) as $i => $nm) $its[] = ['item_name' => $nm, 'quantity' => $_POST['item_qty'][$i] ?? 1, 'product_id' => $_POST['item_product'][$i] ?? null]; }
$v = fn($k, $d = '') => e($p[$k] ?? $d);
$row = function (array $it = []) use ($prods) { $o = '<option value="">- custom item -</option>'; foreach ($prods as $x) $o .= '<option value="' . $x['id'] . '" ' . (($it['product_id'] ?? '') == $x['id'] ? 'selected' : '') . '>' . e($x['name']) . '</option>';
    return '<div class="repeat-row"><select class="form-select" style="max-width:240px" name="item_product[]">' . $o . '</select><input class="form-control" name="item_name[]" placeholder="Item name" value="' . e($it['item_name'] ?? '') . '"><input class="form-control" style="max-width:90px" type="number" min="1" name="item_qty[]" value="' . (int)($it['quantity'] ?? 1) . '" title="Quantity"><button type="button" class="btn btn-outline-danger" data-del-row><i class="bi bi-x"></i></button></div>'; };
admin_header($id ? 'Edit package' : 'Create package', 'packages', '<a class="btn btn-light" href="' . admin_url('packages.php') . '"><i class="bi bi-arrow-left"></i> Back</a>');
foreach ($errors as $er) echo '<div class="alert alert-danger py-2">' . e($er) . '</div>';
?>
<form method="post" enctype="multipart/form-data" class="needs-validation" novalidate><?= csrf_field() ?><div class="row g-3">
  <div class="col-lg-8">
    <div class="card-a mb-3"><h2>Package details</h2><div class="row g-3">
      <div class="col-12"><label class="form-label">Title *</label><input class="form-control" name="title" required value="<?= $v('title') ?>"></div>
      <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"><?= $v('description') ?></textarea></div>
      <div class="col-12"><label class="form-label">Conditions</label><textarea class="form-control" name="conditions_text" rows="2" placeholder="e.g. Valid while stock lasts"><?= $v('conditions_text') ?></textarea></div></div></div>
    <div class="card-a" data-repeat="#itemTpl"><div class="d-flex justify-content-between"><h2>Included items / services</h2><button type="button" class="btn btn-sm btn-outline-primary" data-add-row><i class="bi bi-plus"></i> Add item</button></div>
      <div class="repeat-list"><?php foreach ($its as $it) echo $row($it); ?></div></div>
    <template id="itemTpl"><?= $row() ?></template>
  </div>
  <div class="col-lg-4">
    <div class="card-a mb-3"><h2>Publish</h2><label class="form-label">Status</label><select class="form-select mb-3" name="status"><?php foreach (['active' => 'Active', 'inactive' => 'Inactive', 'expired' => 'Expired'] as $k => $l): ?><option value="<?= $k ?>" <?= ($p['status'] ?? 'inactive') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      <label class="form-label">Audience</label><select class="form-select mb-2" name="audience" id="audSel"><?php foreach (['student' => 'Students', 'office' => 'Office / business', 'general' => 'General / gift'] as $k => $l): ?><option value="<?= $k ?>" <?= ($p['audience'] ?? 'general') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      <div id="lvBox"><label class="form-label">Student level</label><select class="form-select mb-3" name="level_id"><option value="">- choose -</option><?php foreach ($levels as $lv): ?><option value="<?= $lv['id'] ?>" <?= ($p['level_id'] ?? '') == $lv['id'] ? 'selected' : '' ?>><?= e($lv['name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" name="is_featured" id="feat" <?= !empty($p['is_featured']) ? 'checked' : '' ?>><label class="form-check-label" for="feat">Featured</label></div><button class="btn btn-primary w-100">Save package</button></div>
    <script>(function(){const a=document.getElementById('audSel'),b=document.getElementById('lvBox');const f=()=>b.style.display=a.value==='student'?'':'none';a.addEventListener('change',f);f();})();</script>
    <div class="card-a mb-3"><h2>Pricing &amp; validity</h2><label class="form-label">Normal price</label><input class="form-control mb-2" type="number" step="0.01" min="0" name="normal_price" value="<?= $v('normal_price') ?>"><label class="form-label">Package price</label><input class="form-control mb-2" type="number" step="0.01" min="0" name="package_price" value="<?= $v('package_price') ?>"><div class="form-text mb-2">Leave both empty for “Custom quote”.</div>
      <label class="form-label">Valid from</label><input class="form-control mb-2" type="date" name="valid_from" value="<?= $v('valid_from') ?>"><label class="form-label">Valid until</label><input class="form-control" type="date" name="valid_until" value="<?= $v('valid_until') ?>"></div>
    <div class="card-a"><h2>Image</h2><?php if (!empty($p['image_path'])): ?><img class="mb-2 rounded-3" style="width:100%" src="<?= img($p['image_path']) ?>" alt=""><?php endif; ?><input class="form-control" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif"></div>
  </div></div></form>
<?php admin_footer();
