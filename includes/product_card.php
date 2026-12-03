<?php
/** Renders one product card. $p must contain product row + cover (image path) */
function product_card(array $p, string $cols = 'col-6 col-md-4 col-xl-3'): void {
    $price = effective_price($p); $onSale = $p['sale_price'] !== null && (float)$p['sale_price'] > 0 && $p['price'] !== null && (float)$p['sale_price'] < (float)$p['price'];
    $wish = in_array((int)$p['id'], wishlist_ids(), true);
    $canBuy = $p['availability'] === 'in_stock' && $price !== null && empty($p['has_variants']);
    $href = url('product-details.php?slug=' . urlencode($p['slug']));
    ?>
    <div class="<?= e($cols) ?>">
      <article class="p-card h-100">
        <a class="p-media" href="<?= $href ?>">
          <img src="<?= img($p['cover'] ?? null, 'assets/img/site/placeholder.svg') ?>" alt="<?= e($p['name']) ?>" loading="lazy">
          <?php if ($onSale): ?><span class="p-flag sale">Sale</span><?php elseif ($p['availability'] === 'out_of_stock'): ?><span class="p-flag out">Sold out</span><?php endif; ?>
        </a>
        <button class="p-wish <?= $wish ? 'on' : '' ?>" data-wish="<?= (int)$p['id'] ?>" aria-label="Add to wishlist"><i class="bi bi-heart<?= $wish ? '-fill' : '' ?>"></i></button>
        <div class="p-body">
          <?php if (!empty($p['category_name'])): ?><div class="p-cat"><?= e($p['category_name']) ?></div><?php endif; ?>
          <h3 class="p-title"><a href="<?= $href ?>"><?= e($p['name']) ?></a></h3>
          <div class="p-price">
            <?php if ($price === null): ?><span class="enq">Enquire for price</span>
            <?php else: ?><?php if (!empty($p['has_variants'])): ?><small class="text-muted">From</small> <?php endif; ?><b><?= money($price) ?></b><?php if ($onSale): ?><s><?= money($p['price']) ?></s><?php endif; ?><?php endif; ?>
          </div>
          <div class="p-actions">
            <?php if ($canBuy): ?>
              <button class="btn btn-primary btn-sm flex-fill" data-add-cart="<?= (int)$p['id'] ?>"><i class="bi bi-bag-plus"></i> Add</button>
            <?php elseif ($p['availability'] === 'out_of_stock'): ?>
              <a class="btn btn-outline-secondary btn-sm flex-fill" href="<?= $href ?>">Out of stock</a>
            <?php else: ?>
              <a class="btn btn-outline-primary btn-sm flex-fill" href="<?= $href ?>#quote"><?= (!empty($p['has_variants']) && $price !== null) ? 'Choose options' : 'Request quote' ?></a>
            <?php endif; ?>
            <a class="btn btn-light btn-sm" href="<?= $href ?>" aria-label="View details"><i class="bi bi-eye"></i></a>
          </div>
        </div>
      </article>
    </div>
    <?php
}
/** Product query helper shared by shop & home. */
function fetch_products(string $where = '1', array $params = [], string $order = 'p.created_at DESC', ?int $limit = null, int $offset = 0): array {
    global $pdo;
    $sql = "SELECT p.*, c.name AS category_name,
              (SELECT image_path FROM product_images i WHERE i.product_id=p.id ORDER BY i.display_order,i.id LIMIT 1) AS cover,
              (SELECT COUNT(*) FROM product_variants v WHERE v.product_id=p.id AND v.is_active=1) AS has_variants
            FROM products p LEFT JOIN categories c ON c.id=p.category_id
            WHERE p.status='published' AND (c.id IS NULL OR c.status='active') AND $where ORDER BY $order" . ($limit ? " LIMIT $limit OFFSET $offset" : '');
    $st = $pdo->prepare($sql); $st->execute($params); return $st->fetchAll();
}
