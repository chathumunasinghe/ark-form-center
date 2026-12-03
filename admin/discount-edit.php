<?php
require_once __DIR__ . '/_auth.php'; require_staff('discounts');
$id = (int)($_GET['id'] ?? 0); $o = null; $errors = [];
if ($id) { $s = $pdo->prepare('SELECT * FROM offers WHERE id=?'); $s->execute([$id]); $o = $s->fetch(); if (!$o) { flash('danger', 'Offer not found.'); redirect('admin/discounts.php'); } }
$cats = $pdo->query('SELECT id,name FROM categories ORDER BY name')->fetchAll(); $prods = $pdo->query("SELECT id,name FROM products WHERE status<>'archived' ORDER BY name")->fetchAll();
$selC = $id ? array_map('intval', $pdo->query('SELECT category_id FROM offer_categories WHERE offer_id=' . $id)->fetchAll(PDO::FETCH_COLUMN)) : [];
$selP = $id ? array_map('intval', $pdo->query('SELECT product_id FROM offer_products WHERE offer_id=' . $id)->fetchAll(PDO::FETCH_COLUMN)) : [];
if (is_post()) {
    csrf_check();
    $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', post('coupon_code')));
    $d = ['title' => post('title'), 'description' => post('description') ?: null, 'coupon_code' => $code ?: null, 'discount_type' => post('discount_type'), 'discount_value' => post('discount_value'), 'minimum_spend' => post('minimum_spend') === '' ? 0 : post('minimum_spend'),
          'starts_at' => post('starts_at') ? str_replace('T', ' ', post('starts_at')) : null, 'expires_at' => post('expires_at') ? str_replace('T', ' ', post('expires_at')) : null, 'usage_limit' => post('usage_limit') === '' ? null : (int)post('usage_limit'), 'audience' => post('audience'), 'status' => post('status')];
    if (mb_strlen($d['title']) < 2) $errors[] = 'Offer title is required.';
    if (!in_array($d['discount_type'], ['percentage', 'fixed'], true)) $errors[] = 'Invalid discount type.';
    if (!is_numeric($d['discount_value']) || (float)$d['discount_value'] <= 0) $errors[] = 'Discount value must be greater than zero.';
    elseif ($d['discount_type'] === 'percentage' && (float)$d['discount_value'] > 100) $errors[] = 'A percentage discount cannot exceed 100.';
    if (!is_numeric($d['minimum_spend']) || $d['minimum_spend'] < 0) $errors[] = 'Minimum spend must be zero or more.';
    if ($d['starts_at'] && $d['expires_at'] && $d['expires_at'] <= $d['starts_at']) $errors[] = 'Expiry must be after the start date.';
    if ($d['usage_limit'] !== null && $d['usage_limit'] < 1) $errors[] = 'Usage limit must be at least 1 (or empty for unlimited).';
    if (!in_array($d['status'], ['active', 'inactive'], true)) $errors[] = 'Invalid status.';
    if (!in_array($d['audience'], ['all', 'student', 'office'], true)) $errors[] = 'Invalid audience.';
    if (!$errors && $d['coupon_code']) { $c = $pdo->prepare('SELECT 1 FROM offers WHERE coupon_code=? AND id<>?'); $c->execute([$d['coupon_code'], $id]); if ($c->fetch()) $errors[] = 'That coupon code is already used.'; }
    if (!$errors) {
        try {
            $d['banner_path'] = upload_image('banner', 'offers', $o['banner_path'] ?? null); $pdo->beginTransaction();
            if ($id) $pdo->prepare('UPDATE offers SET ' . implode(',', array_map(fn($k) => "`$k`=?", array_keys($d))) . ' WHERE id=?')->execute([...array_values($d), $id]);
            else { $pdo->prepare('INSERT INTO offers (' . implode(',', array_map(fn($k) => "`$k`", array_keys($d))) . ') VALUES (' . implode(',', array_fill(0, count($d), '?')) . ')')->execute(array_values($d)); $id = (int)$pdo->lastInsertId(); }
            $pdo->prepare('DELETE FROM offer_categories WHERE offer_id=?')->execute([$id]); $pdo->prepare('DELETE FROM offer_products WHERE offer_id=?')->execute([$id]);
            foreach (array_unique(array_map('intval', (array)($_POST['categories'] ?? []))) as $c) $pdo->prepare('INSERT INTO offer_categories (offer_id,category_id) VALUES (?,?)')->execute([$id, $c]);
            foreach (array_unique(array_map('intval', (array)($_POST['products'] ?? []))) as $c) $pdo->prepare('INSERT INTO offer_products (offer_id,product_id) VALUES (?,?)')->execute([$id, $c]);
            $pdo->commit(); log_activity($o ? 'update' : 'create', 'offers', $id, $d['title']); flash('success', 'Offer saved.'); redirect('admin/discounts.php');
        } catch (RuntimeException $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $errors[] = $ex->getMessage(); }
        catch (PDOException $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $errors[] = 'Could not save the offer.'; if (APP_DEBUG) $errors[] = $ex->getMessage(); }
    }
    $o = array_merge($o ?? [], $_POST); $selC = array_map('intval', (array)($_POST['categories'] ?? [])); $selP = array_map('intval', (array)($_POST['products'] ?? []));
}
$v = fn($k, $d = '') => e($o[$k] ?? $d); $dtv = fn($k) => !empty($o[$k]) ? e(date('Y-m-d\TH:i', strtotime((string)$o[$k]))) : '';
admin_header($id ? 'Edit offer' : 'New offer', 'discounts', '<a class="btn btn-light" href="' . admin_url('discounts.php') . '"><i class="bi bi-arrow-left"></i> Back</a>');
foreach ($errors as $er) echo '<div class="alert alert-danger py-2">' . e($er) . '</div>';
?>
<form method="post" enctype="multipart/form-data" class="needs-validation" novalidate><?= csrf_field() ?><div class="row g-3">
  <div class="col-lg-8">
    <div class="card-a mb-3"><h2>Offer details</h2><div class="row g-3">
      <div class="col-md-8"><label class="form-label">Title *</label><input class="form-control" name="title" required value="<?= $v('title') ?>"></div>
      <div class="col-md-4"><label class="form-label">Coupon code</label><input class="form-control text-uppercase" name="coupon_code" maxlength="30" value="<?= $v('coupon_code') ?>" placeholder="e.g. SAVE10"><div class="form-text">Empty = display-only promotion.</div></div>
      <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"><?= $v('description') ?></textarea></div>
      <div class="col-md-4"><label class="form-label">Discount type</label><select class="form-select" name="discount_type"><option value="percentage" <?= ($o['discount_type'] ?? '') === 'percentage' ? 'selected' : '' ?>>Percentage (%)</option><option value="fixed" <?= ($o['discount_type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Fixed amount</option></select></div>
      <div class="col-md-4"><label class="form-label">Value *</label><input class="form-control" type="number" step="0.01" min="0.01" name="discount_value" required value="<?= $v('discount_value') ?>"></div>
      <div class="col-md-4"><label class="form-label">Minimum spend</label><input class="form-control" type="number" step="0.01" min="0" name="minimum_spend" value="<?= $v('minimum_spend', '0') ?>"></div>
      <div class="col-md-4"><label class="form-label">Starts</label><input class="form-control" type="datetime-local" name="starts_at" value="<?= $dtv('starts_at') ?>"></div>
      <div class="col-md-4"><label class="form-label">Expires</label><input class="form-control" type="datetime-local" name="expires_at" value="<?= $dtv('expires_at') ?>"></div>
      <div class="col-md-4"><label class="form-label">Usage limit</label><input class="form-control" type="number" min="1" name="usage_limit" value="<?= $v('usage_limit') ?>" placeholder="Unlimited"></div></div></div>
    <div class="card-a"><h2>Eligible items</h2><p class="small text-muted">Leave both lists empty to apply the offer to every product. Hold Ctrl / Cmd to select several.</p><div class="row g-3">
      <div class="col-md-5"><label class="form-label">Categories</label><select class="form-select" name="categories[]" multiple size="7"><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= in_array((int)$c['id'], $selC, true) ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-7"><label class="form-label">Products</label><select class="form-select" name="products[]" multiple size="7"><?php foreach ($prods as $c): ?><option value="<?= $c['id'] ?>" <?= in_array((int)$c['id'], $selP, true) ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div></div></div>
  </div>
  <div class="col-lg-4">
    <div class="card-a mb-3"><h2>Publish</h2><label class="form-label">Shown to</label><select class="form-select mb-3" name="audience"><?php foreach (['all' => 'Everyone', 'student' => 'Students / parents', 'office' => 'Offices / businesses'] as $k => $l): ?><option value="<?= $k ?>" <?= ($o['audience'] ?? 'all') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select><label class="form-label">Status</label><select class="form-select mb-3" name="status"><option value="active" <?= ($o['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= ($o['status'] ?? 'inactive') === 'inactive' ? 'selected' : '' ?>>Inactive</option></select><button class="btn btn-primary w-100">Save offer</button>
      <?php if ($id): ?><div class="small text-muted mt-3">Used <?= (int)($o['usage_count'] ?? 0) ?> time(s).</div><?php endif; ?></div>
    <div class="card-a"><h2>Banner image</h2><?php if (!empty($o['banner_path'])): ?><img class="mb-2 rounded-3" style="width:100%" src="<?= img($o['banner_path']) ?>" alt=""><?php endif; ?><input class="form-control" type="file" name="banner" accept="image/jpeg,image/png,image/webp,image/gif"></div>
  </div></div></form>
<?php admin_footer();
