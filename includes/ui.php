<?php
/** Reusable cards: packages & offers (used on Home, Students, Office, Packages and Offers pages). */
function fetch_packages(string $where = '1', array $params = [], ?int $limit = null): array {
    global $pdo;
    $sql = "SELECT k.*, l.name AS level_name, l.slug AS level_slug FROM packages k LEFT JOIN education_levels l ON l.id=k.level_id
            WHERE k.status='active' AND (k.valid_from IS NULL OR k.valid_from<=CURDATE()) AND (k.valid_until IS NULL OR k.valid_until>=CURDATE()) AND ($where)
            ORDER BY k.is_featured DESC, COALESCE(l.display_order,99), k.id" . ($limit ? " LIMIT $limit" : '');
    $st = $pdo->prepare($sql); $st->execute($params); $rows = $st->fetchAll();
    foreach ($rows as &$k) { $s = $pdo->prepare('SELECT pi.*, p.slug FROM package_items pi LEFT JOIN products p ON p.id=pi.product_id WHERE pi.package_id=? ORDER BY pi.id'); $s->execute([$k['id']]); $k['items'] = $s->fetchAll(); }
    return $rows;
}
function package_card(array $k, string $cols = 'col-md-6 col-xl-4', int $maxItems = 5): void {
    [$amt, $pct] = saving_info($k['normal_price'], $k['package_price']);
    $tag = $k['audience'] === 'student' ? ($k['level_name'] ?: 'Student') : ($k['audience'] === 'office' ? 'Office' : 'Gift'); ?>
  <div class="<?= e($cols) ?>" id="pkg<?= (int)$k['id'] ?>"><article class="pkg-card">
    <div class="pkg-img"><img src="<?= img($k['image_path']) ?>" alt="<?= e($k['title']) ?>" loading="lazy"><span class="pkg-tag"><i class="bi bi-<?= $k['audience'] === 'office' ? 'briefcase' : ($k['audience'] === 'student' ? 'mortarboard' : 'gift') ?>"></i> <?= e($tag) ?></span>
      <?php if ($pct > 0): ?><span class="save-seal"><b><?= $pct ?>%</b><small>OFF</small></span><?php endif; ?></div>
    <div class="pkg-body">
      <h3><?= e($k['title']) ?></h3><p class="text-muted small mb-0"><?= e($k['description']) ?></p>
      <ul class="pkg-items"><?php foreach (array_slice($k['items'], 0, $maxItems) as $it): ?><li><i class="bi bi-check-circle-fill"></i><span><?= e($it['item_name']) ?><?= $it['quantity'] > 1 ? ' <b>× ' . (int)$it['quantity'] . '</b>' : '' ?></span></li><?php endforeach; ?>
        <?php if (count($k['items']) > $maxItems): ?><li class="more">+ <?= count($k['items']) - $maxItems ?> more item(s)</li><?php endif; ?></ul>
      <div class="pkg-price mt-auto"><?php if ($k['package_price'] !== null): ?><b><?= money($k['package_price']) ?></b><?php if ($k['normal_price']): ?><s><?= money($k['normal_price']) ?></s><?php endif; ?><?php else: ?><b class="quote">Custom quote</b><?php endif; ?></div>
      <?php if ($amt > 0): ?><div class="pkg-save"><i class="bi bi-piggy-bank"></i> You save <?= money($amt) ?> (<?= $pct ?>%)</div><?php endif; ?>
      <?php if ($k['valid_until']): ?><div class="small text-muted mt-1"><i class="bi bi-calendar-event"></i> Valid until <?= dt($k['valid_until'], 'd M Y') ?></div><?php endif; ?>
      <?php if (current_user() && current_user()['role'] === 'customer'): ?><div class="d-flex gap-2 mt-3"><button class="btn btn-ark flex-fill" data-bs-toggle="modal" data-bs-target="#quoteModal" data-quote="Package: <?= e($k['title']) ?>" data-package="<?= (int)$k['id'] ?>"><i class="bi bi-box2-heart"></i> Request package</button></div><?php else: ?><div class="d-flex gap-2 mt-3"><a class="btn btn-ark flex-fill" href="<?= url('login.php?next=' . rawurlencode('packages.php')) ?>"><i class="bi bi-lock"></i> Login to request package</a></div><?php endif; ?>
    </div></article></div>
<?php }

function fetch_offers(string $audience = 'all', bool $liveOnly = true): array {
    global $pdo; $rows = $pdo->query("SELECT * FROM offers WHERE status='active' ORDER BY id DESC")->fetchAll();
    if ($liveOnly) $rows = array_values(array_filter($rows, 'offer_is_live'));
    if ($audience !== 'all') $rows = array_values(array_filter($rows, fn($o) => in_array($o['audience'], [$audience, 'all'], true)));
    return $rows;
}
function offer_scope(int $id): string {
    global $pdo; $c = $pdo->prepare('SELECT c.name FROM offer_categories oc JOIN categories c ON c.id=oc.category_id WHERE oc.offer_id=?'); $c->execute([$id]); $c = $c->fetchAll(PDO::FETCH_COLUMN);
    $p = $pdo->prepare('SELECT p.name FROM offer_products op JOIN products p ON p.id=op.product_id WHERE op.offer_id=?'); $p->execute([$id]); $p = $p->fetchAll(PDO::FETCH_COLUMN);
    $all = array_merge($c, $p); return $all ? implode(', ', $all) : 'All products';
}
function offer_card(array $o, bool $expired = false, string $cols = 'col-lg-6'): void { ?>
  <div class="<?= e($cols) ?>"><div class="ticket <?= $expired ? 'expired' : '' ?>">
    <?php if ($expired): ?><span class="exp-label">Expired</span><?php endif; ?>
    <div class="ticket-art"><img src="<?= img($o['banner_path']) ?>" alt="" loading="lazy"></div>
    <div class="ticket-body">
      <div class="d-flex justify-content-between align-items-start gap-2"><div class="off"><?= e(offer_badge_text($o)) ?></div><?php if ($o['audience'] !== 'all'): ?><span class="badge text-bg-light border"><?= $o['audience'] === 'student' ? 'Students' : 'Office' ?></span><?php endif; ?></div>
      <h3 class="mt-1"><?= e($o['title']) ?></h3><p class="text-muted small mb-2"><?= e($o['description']) ?></p>
      <ul class="list-unstyled small text-muted mb-3">
        <li><i class="bi bi-calendar-event"></i> <?= $o['starts_at'] ? dt($o['starts_at'], 'd M Y') : 'Now' ?> - <?= $o['expires_at'] ? dt($o['expires_at'], 'd M Y') : 'Until further notice' ?></li>
        <li><i class="bi bi-bag"></i> Eligible: <?= e(offer_scope((int)$o['id'])) ?></li>
        <?php if ((float)$o['minimum_spend'] > 0): ?><li><i class="bi bi-cash-coin"></i> Minimum order: <?= money($o['minimum_spend']) ?></li><?php endif; ?>
      </ul>
      <?php if ($o['coupon_code'] && !$expired): ?><div class="code-box align-self-start mt-auto"><?= e($o['coupon_code']) ?><button type="button" data-copy="<?= e($o['coupon_code']) ?>">Copy</button></div><div class="small text-muted mt-2">Apply this code in your cart.</div><?php endif; ?>
    </div></div></div>
<?php }
