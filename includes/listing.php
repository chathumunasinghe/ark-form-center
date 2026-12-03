<?php
/** Shared product listing for products.php and category.php. $cat = category row or null. */
function render_listing(?array $cat, ?array $level = null): void {
    global $pdo;
    $cats = $pdo->query("SELECT c.id,c.name,c.slug,(SELECT COUNT(*) FROM products p WHERE p.category_id=c.id AND p.status='published') n FROM categories c WHERE c.status='active' ORDER BY display_order,name")->fetchAll();
    $q = trim($_GET['q'] ?? ''); $sort = $_GET['sort'] ?? 'newest'; $stock = !empty($_GET['stock']);
    $catId = $cat['id'] ?? null;
    $levels = $pdo->query("SELECT id,name,slug FROM education_levels WHERE status='active' ORDER BY display_order")->fetchAll();
    if (!$level && !empty($_GET['level'])) { foreach ($levels as $lv) if ($lv['slug'] === $_GET['level']) $level = $lv; }
    if (!$cat && !empty($_GET['category'])) { foreach ($cats as $c) if ($c['slug'] === $_GET['category']) $catId = $c['id']; }
    $where = '1'; $par = [];
    if ($catId) { $where .= ' AND p.category_id=?'; $par[] = $catId; }
    if ($level) { $where .= ' AND p.id IN (SELECT product_id FROM product_levels WHERE level_id=?)'; $par[] = $level['id']; }
    if ($q !== '') { $where .= ' AND (p.name LIKE ? OR p.short_description LIKE ? OR p.sku LIKE ?)'; $l = '%' . $q . '%'; array_push($par, $l, $l, $l); }
    if ($stock) $where .= " AND p.availability='in_stock'";
    $pe = 'COALESCE(NULLIF(p.sale_price,0),p.price)';
    $orders = ['newest' => 'p.created_at DESC, p.id DESC', 'price_asc' => "($pe IS NULL), $pe ASC", 'price_desc' => "($pe IS NULL), $pe DESC", 'name' => 'p.name ASC'];
    $order = $orders[$sort] ?? $orders['newest'];
    $cnt = $pdo->prepare("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.status='published' AND (c.id IS NULL OR c.status='active') AND $where"); $cnt->execute($par);
    $isLevelPage = basename($_SERVER['PHP_SELF']) === 'student-level.php';
    $listingTotal = (int)$cnt->fetchColumn();
    // Student-level pages show a larger catalogue chunk to reduce paging for parents/students.
    $listingPerPage = $isLevelPage ? max(PER_PAGE, 60) : PER_PAGE;
    $pg = paginate($listingTotal, $listingPerPage, (int)($_GET['page'] ?? 1));
    $items = fetch_products($where, $par, $order, $pg['per'], $pg['offset']);
    $base = $cat ? url('category.php') : ($isLevelPage ? url('student-level.php') : url('products.php'));
    ?>
    <section class="section pt-5"><div class="container"><div class="row g-4">
      <aside class="col-lg-3">
        <form class="filter-card" method="get" action="<?= $base ?>">
          <?php if ($cat): ?><input type="hidden" name="slug" value="<?= e($cat['slug']) ?>"><?php elseif ($isLevelPage && $level): ?><input type="hidden" name="slug" value="<?= e($level['slug']) ?>"><?php elseif ($level): ?><input type="hidden" name="level" value="<?= e($level['slug']) ?>"><?php endif; ?>
          <h6 class="mb-2">Search</h6>
          <input class="form-control mb-3" type="search" name="q" value="<?= e($q) ?>" placeholder="Search products">
          <?php if (!$isLevelPage): ?><h6 class="mb-2">Categories</h6>
          <ul class="cat-list mb-3">
            <li><a href="<?= url('products.php') ?>" class="<?= !$catId ? 'active' : '' ?>"><span>All products</span></a></li>
            <?php foreach ($cats as $c): ?><li><a href="<?= url('category.php?slug=' . urlencode($c['slug'])) ?>" class="<?= $catId == $c['id'] ? 'active' : '' ?>"><span><?= e($c['name']) ?></span><small><?= (int)$c['n'] ?></small></a></li><?php endforeach; ?>
          </ul><?php endif; ?>
          <?php if ($isLevelPage): ?><h6 class="mb-2">Category</h6><select class="form-select mb-3" name="category"><option value="">All categories</option><?php foreach ($cats as $c): ?><option value="<?= e($c['slug']) ?>" <?= ($_GET['category'] ?? '') === $c['slug'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><?php endif; ?>
          <h6 class="mb-2">Student level</h6><ul class="cat-list mb-3"><li><a href="<?= url('products.php') ?>" class="<?= !$level ? 'active' : '' ?>"><span>All levels</span></a></li><?php foreach ($levels as $lv): ?><li><a href="<?= url('student-level.php?slug=' . urlencode($lv['slug'])) ?>" class="<?= $level && $level['id'] == $lv['id'] ? 'active' : '' ?>"><span><?= e($lv['name']) ?></span></a></li><?php endforeach; ?></ul>
          <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="stock" name="stock" value="1" <?= $stock ? 'checked' : '' ?>><label class="form-check-label" for="stock">In stock only</label></div>
          <h6 class="mb-2">Sort by</h6>
          <select class="form-select mb-3" name="sort"><?php foreach (['newest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'name' => 'Name A-Z'] as $k => $v): ?><option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
          <button class="btn btn-primary w-100">Apply filters</button>
        </form>
      </aside>
      <div class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
          <div class="text-muted"><b class="text-dark"><?= $pg['total'] ?></b> product<?= $pg['total'] == 1 ? '' : 's' ?><?= $q !== '' ? ' for “' . e($q) . '”' : '' ?></div>
          <?php if ($q !== '' || $stock): ?><a class="btn btn-sm btn-outline-secondary" href="<?= $cat ? $base . '?slug=' . urlencode($cat['slug']) : $base ?>"><i class="bi bi-x-lg"></i> Clear filters</a><?php endif; ?>
        </div>
        <?php if (!$items): ?>
          <div class="empty-state"><i class="bi bi-search"></i><h3 class="h5 mt-3">No products match your search</h3><p>Try a different keyword or clear the filters. Can’t find something? We can source it for you.</p><a href="<?= url('contact.php') ?>" class="btn btn-primary">Ask us</a></div>
        <?php else: ?>
          <div class="row g-4"><?php foreach ($items as $p) product_card($p, 'col-6 col-md-4'); ?></div>
          <div class="mt-5"><?= pager($pg) ?></div>
        <?php endif; ?>
      </div>
    </div></div></section>
    <?php
}
