<?php
require_once __DIR__ . '/includes/init.php'; require_once __DIR__ . '/includes/product_card.php';
$st = $pdo->prepare("SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.slug=? AND p.status='published'");
$st->execute([$_GET['slug'] ?? '']); $p = $st->fetch();
if (!$p) { http_response_code(404); $pageTitle = 'Product not found'; require __DIR__ . '/includes/header.php'; page_hero('Product not found'); echo '<div class="container section"><div class="empty-state"><i class="bi bi-box-seam"></i><p class="mt-3">This product is not available.</p><a class="btn btn-primary" href="' . url('products.php') . '">Browse products</a></div></div>'; require __DIR__ . '/includes/footer.php'; exit; }
$pid = (int)$p['id'];
if (empty($_SESSION['viewed'][$pid])) { $_SESSION['viewed'][$pid] = 1; $pdo->prepare('UPDATE products SET view_count=view_count+1 WHERE id=?')->execute([$pid]); }

/* ---- review submit ---- */
if (is_post() && post('action') === 'review') {
    csrf_check(); $u = current_user();
    if (!$u || $u['role'] !== 'customer') { flash('warning', 'Please log in to write a review.'); redirect('login.php'); }
    $own = $pdo->prepare("SELECT 1 FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.user_id=? AND oi.product_id=? AND o.status='completed' LIMIT 1"); $own->execute([$u['id'], $pid]);
    if (!$own->fetch()) { flash('warning', 'Reviews can only be written by customers who have received this product.'); redirect('product-details.php?slug=' . urlencode($p['slug']) . '#reviews'); }
    $rating = max(1, min(5, (int)post('rating', '5'))); $comment = post('comment');
    if (mb_strlen($comment) < 5) flash('danger', 'Please write a short review.');
    else {
        $dup = $pdo->prepare('SELECT 1 FROM reviews WHERE product_id=? AND user_id=?'); $dup->execute([$pid, $u['id']]);
        if ($dup->fetch()) flash('info', 'You have already reviewed this product.');
        else {
            try {
                $pdo->prepare("INSERT INTO reviews (product_id,user_id,customer_name,rating,title,comment,status) VALUES (?,?,?,?,?,?, 'pending')")->execute([$pid, $u['id'], $u['full_name'], $rating, mb_substr(post('title'), 0, 160) ?: null, mb_substr($comment, 0, 3000)]);
                try { notify_admin('review', 'New review awaiting approval', $p['name'], 'reviews.php'); } catch (Throwable $notifyError) { error_log('ARK review notification failed: ' . $notifyError->getMessage()); }
                flash('success', 'Thanks! Your review will appear after approval.');
            } catch (Throwable $reviewError) { error_log('ARK review save failed: ' . $reviewError->getMessage()); flash('danger', 'Sorry, your review could not be saved. Please try again.'); }
        }
    }
    redirect('product-details.php?slug=' . urlencode($p['slug']) . '#reviews');
}

$imgs = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id=? ORDER BY display_order,id'); $imgs->execute([$pid]); $imgs = $imgs->fetchAll(PDO::FETCH_COLUMN);
if (!$imgs) $imgs = [null];
$vars = $pdo->prepare('SELECT * FROM product_variants WHERE product_id=? AND is_active=1 ORDER BY id'); $vars->execute([$pid]); $vars = $vars->fetchAll();
$revs = $pdo->prepare("SELECT * FROM reviews WHERE product_id=? AND status='approved' ORDER BY created_at DESC"); $revs->execute([$pid]); $revs = $revs->fetchAll();
$avg = $revs ? array_sum(array_column($revs, 'rating')) / count($revs) : 0;
$related = fetch_products('p.category_id=? AND p.id<>?', [$p['category_id'], $pid], 'p.is_featured DESC, p.view_count DESC', 4);
$price = effective_price($p); $onSale = $p['sale_price'] !== null && (float)$p['sale_price'] > 0 && $p['price'] !== null && (float)$p['sale_price'] < (float)$p['price'];
$canBuy = $p['availability'] === 'in_stock' && ($price !== null || $vars);
$wish = in_array($pid, wishlist_ids(), true);
$plv = $pdo->prepare('SELECT l.name,l.slug FROM product_levels pl JOIN education_levels l ON l.id=pl.level_id WHERE pl.product_id=? ORDER BY l.display_order'); $plv->execute([$pid]); $plv = $plv->fetchAll();
$canReview = false; if (($cu = current_user()) && $cu['role'] === 'customer') { $own = $pdo->prepare("SELECT 1 FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.user_id=? AND oi.product_id=? AND o.status='completed' LIMIT 1"); $own->execute([$cu['id'], $pid]); $canReview = (bool)$own->fetch(); }
$pageTitle = $p['name']; $metaDesc = (string)$p['short_description'];
require __DIR__ . '/includes/header.php';
page_hero($p['name'], ['Products' => 'products.php'] + ($p['category_name'] ? [$p['category_name'] => 'category.php?slug=' . $p['category_slug']] : []));
?>
<section class="section pt-5"><div class="container">
  <div class="row g-5">
    <div class="col-lg-6">
      <div class="gallery-main"><img id="galleryMain" src="<?= img($imgs[0]) ?>" alt="<?= e($p['name']) ?>"></div>
      <?php if (count($imgs) > 1): ?><div class="gallery-thumbs"><?php foreach ($imgs as $i => $im): ?><button type="button" class="<?= $i ? '' : 'on' ?>" data-thumb="<?= img($im) ?>" aria-label="Image <?= $i + 1 ?>"><img src="<?= img($im) ?>" alt=""></button><?php endforeach; ?></div><?php endif; ?>
    </div>
    <div class="col-lg-6">
      <div class="d-flex align-items-center gap-2 mb-2 flex-wrap"><?= avail_badge($p['availability']) ?><?php if ($p['sku']): ?><small class="text-muted">SKU: <?= e($p['sku']) ?></small><?php endif; ?><?php if ($revs): ?><span class="ms-auto"><?= stars($avg) ?> <small class="text-muted">(<?= count($revs) ?>)</small></span><?php endif; ?></div>
      <h2 class="display-font mb-2" style="font-size:clamp(1.7rem,3vw,2.4rem)"><?= e($p['name']) ?></h2>
      <p class="text-muted"><?= e($p['short_description']) ?></p>
      <div class="price-big my-3">
        <?php if ($price === null && !$vars): ?><span class="fs-4 text-orange">Enquire for price</span>
        <?php else: ?><?= $vars && $price === null ? '<small class="fs-6 text-muted fw-normal">From </small>' : '' ?><?= $price !== null ? money($price) : money(min(array_map(fn($v) => (float)$v['price'], array_filter($vars, fn($v) => $v['price'] !== null)) ?: [0])) ?><?php if ($onSale): ?><s><?= money($p['price']) ?></s><?php endif; ?><?php endif; ?>
      </div>
      <form onsubmit="return false" class="mb-3">
        <?php if ($vars && $canBuy): ?>
          <div class="mb-3"><div class="form-label">Choose option</div><div class="variant-pills d-flex flex-wrap gap-2">
            <?php foreach ($vars as $i => $v): ?><input type="radio" class="btn-check" name="variant_id" id="v<?= $v['id'] ?>" value="<?= $v['id'] ?>" <?= $i ? '' : 'checked' ?>><label class="btn rounded-pill" for="v<?= $v['id'] ?>"><?= e($v['variant_name']) ?><?= $v['price'] !== null ? ' · ' . money($v['price']) : '' ?></label><?php endforeach; ?></div></div>
        <?php endif; ?>
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <?php if ($canBuy): ?>
            <div class="qty"><button type="button" data-qty="-1" aria-label="Decrease">−</button><input type="number" name="qty" value="1" min="1" max="99" aria-label="Quantity"><button type="button" data-qty="1" aria-label="Increase">+</button></div>
            <button class="btn btn-primary btn-lg" data-add-cart="<?= $pid ?>"><i class="bi bi-bag-plus"></i> Add to cart</button>
          <?php endif; ?>
          <?php if (current_user() && current_user()['role'] === 'customer'): ?><button type="button" class="btn btn-lg <?= $canBuy ? 'btn-outline-primary' : 'btn-ark' ?>" id="quote" data-bs-toggle="modal" data-bs-target="#quoteModal" data-quote="<?= e($p['name']) ?>" data-product="<?= $pid ?>"><i class="bi bi-chat-square-text"></i> Request a quote</button><?php else: ?><a class="btn btn-lg btn-ark" href="<?= url('login.php?next=' . rawurlencode('product-details.php?id=' . $pid)) ?>"><i class="bi bi-lock"></i> Login to request a quote</a><?php endif; ?>
          <button type="button" class="btn btn-lg btn-wish <?= $wish ? 'on' : '' ?>" aria-label="Save to wishlist" data-wish="<?= $pid ?>"><i class="bi bi-heart<?= $wish ? '-fill' : '' ?>"></i></button>
        </div>
      </form>
      <?php if ($p['availability'] === 'out_of_stock'): ?><div class="alert alert-warning py-2">Currently out of stock - send a quote request and we’ll tell you when it’s back.</div><?php endif; ?>
      <ul class="list-unstyled small text-muted mt-4 mb-0">
        <li class="mb-1"><i class="bi bi-tag text-orange"></i> Category: <a href="<?= url('category.php?slug=' . urlencode((string)$p['category_slug'])) ?>"><?= e($p['category_name'] ?: 'Uncategorised') ?></a></li>
        <li class="mb-1"><i class="bi bi-shield-check text-orange"></i> Pickup or delivery options shown at checkout</li>
        <?php if ($plv): ?><li class="mb-2"><i class="bi bi-mortarboard text-orange"></i> Suitable for: <?php foreach ($plv as $lv): ?><a class="level-pill ms-1 mb-1" href="<?= url('student-level.php?slug=' . urlencode($lv['slug'])) ?>"><?= e($lv['name']) ?></a><?php endforeach; ?></li><?php endif; ?>
        <li><i class="bi bi-headset text-orange"></i> Questions? <a href="<?= url('contact.php') ?>">Contact our team</a></li>
      </ul>
    </div>
  </div>

  <div class="mt-5">
    <ul class="nav nav-tabs" role="tablist">
      <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tDesc" type="button">Description</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tSpec" type="button">Specifications</button></li>
      <li class="nav-item"><button class="nav-link" id="reviews" data-bs-toggle="tab" data-bs-target="#tRev" type="button">Reviews (<?= count($revs) ?>)</button></li>
    </ul>
    <div class="tab-content panel border-top-0 rounded-top-0">
      <div class="tab-pane fade show active prose" id="tDesc"><?= nl2p($p['description'] ?: $p['short_description']) ?></div>
      <div class="tab-pane fade" id="tSpec"><?php $specs = array_filter(array_map('trim', explode("\n", (string)$p['specifications']))); if ($specs): ?><table class="table spec-table mb-0"><?php foreach ($specs as $line): [$k, $v] = array_pad(explode(':', $line, 2), 2, ''); ?><tr><td class="fw-semibold" style="width:35%"><?= e($v !== '' ? $k : 'Detail') ?></td><td><?= e($v !== '' ? trim($v) : $k) ?></td></tr><?php endforeach; ?></table><?php else: ?><p class="text-muted mb-0">Specifications will be added soon.</p><?php endif; ?></div>
      <div class="tab-pane fade" id="tRev">
        <?php foreach ($revs as $r): ?><div class="border-bottom pb-3 mb-3"><?= stars((float)$r['rating']) ?> <b class="ms-2"><?= e($r['title']) ?></b> <?= $r['user_id'] ? '<span class="badge text-bg-success ms-1">Verified buyer</span>' : '' ?><p class="mb-1"><?= e($r['comment']) ?></p><small class="text-muted"><?= e($r['customer_name']) ?> · <?= dt($r['created_at'], 'd M Y') ?></small></div><?php endforeach; ?>
        <?php if (!$revs): ?><p class="text-muted">No reviews yet.</p><?php endif; ?>
        <?php if ($canReview): ?>
        <form method="post" class="mt-3 needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="review"><h6>Write a review</h6>
          <div class="row g-2"><div class="col-md-3"><select name="rating" class="form-select"><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> star<?= $i > 1 ? 's' : '' ?></option><?php endfor; ?></select></div><div class="col-md-9"><input class="form-control" name="title" placeholder="Title (optional)" maxlength="160"></div>
          <div class="col-12"><textarea class="form-control" name="comment" rows="3" required minlength="5" placeholder="Share your experience"></textarea></div><div class="col-12"><button class="btn btn-primary">Submit review</button> <small class="text-muted ms-2">Reviews appear after approval.</small></div></div></form>
        <?php else: ?><p class="small text-muted mb-0"><i class="bi bi-patch-check"></i> Reviews can be written by customers who have received this product, so every review is genuine.</p><?php endif; ?>
      </div>
    </div>
  </div>

  <?php if ($related): ?><div class="mt-5"><div class="section-head"><h2 class="h3">You may also like</h2></div><div class="row g-4"><?php foreach ($related as $r) product_card($r); ?></div></div><?php endif; ?>
</div></section>
<?php $related = $p['category_id'] ? fetch_products('p.category_id=? AND p.id<>?', [(int)$p['category_id'], $pid], 'p.is_featured DESC, p.created_at DESC', 4) : []; ?>
<?php if ($related): ?><section class="section section-tint"><div class="container"><div class="section-head"><div><h2>Related products</h2><p>More from <?= e($p['category_name'] ?? 'this category') ?>.</p></div></div><div class="row g-3"><?php foreach ($related as $rp) product_card($rp, 'col-6 col-md-3'); ?></div></div></section><?php endif; ?>
<?php require __DIR__ . '/includes/quote_modal.php'; require __DIR__ . '/includes/footer.php'; ?>
