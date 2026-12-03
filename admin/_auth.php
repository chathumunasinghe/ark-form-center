<?php
require_once __DIR__ . '/../includes/init.php';
const PERMS = [
    'manager' => ['dashboard', 'levels', 'notifications', 'products', 'categories', 'packages', 'discounts', 'orders', 'enquiries', 'customers', 'reviews', 'banners', 'pages', 'faqs', 'reports'],
    'support' => ['dashboard', 'notifications', 'enquiries', 'orders', 'customers'],
];
function can(string $module): bool {
    $u = current_user(); if (!$u) return false;
    if ($u['role'] === 'admin') return true;
    return in_array($module, PERMS[$u['role']] ?? [], true);
}
function require_staff(string $module = 'dashboard'): void {
    if (!is_staff()) { flash('warning', 'Please log in to the admin panel.'); redirect('admin/login.php'); }
    if (!can($module)) { http_response_code(403); admin_header('Access denied', ''); echo '<div class="alert alert-danger"><i class="bi bi-shield-lock"></i> Your role does not have access to this section.</div>'; admin_footer(); exit; }
}
function admin_url(string $p = ''): string { return url('admin/' . ltrim($p, '/')); }
function admin_header(string $title, string $active = '', string $actions = ''): void {
    global $pdo; $u = current_user();
    $menu = ['Overview' => [['dashboard', 'dashboard.php', 'speedometer2', 'Dashboard']],
        'Catalogue' => [['products', 'products.php', 'box-seam', 'Products'], ['categories', 'categories.php', 'grid', 'Categories'], ['levels', 'levels.php', 'mortarboard', 'Student Levels'], ['packages', 'packages.php', 'boxes', 'Packages'], ['discounts', 'discounts.php', 'percent', 'Discounts / Coupons']],
        'Sales & Support' => [['orders', 'orders.php', 'receipt', 'Orders'], ['enquiries', 'enquiries.php', 'chat-square-text', 'Enquiries / Quotes'], ['customers', 'customers.php', 'people', 'Customers'], ['reviews', 'reviews.php', 'star', 'Reviews']],
        'Website' => [['banners', 'banners.php', 'images', 'Banners'], ['pages', 'pages.php', 'file-earmark-text', 'Pages'], ['faqs', 'faqs.php', 'question-circle', 'FAQs'], ['settings', 'settings.php', 'sliders', 'Settings']],
        'System' => [['reports', 'reports.php', 'bar-chart-line', 'Reports'], ['staff', 'staff.php', 'person-badge', 'Staff & Roles'], ['notifications', 'notifications.php', 'bell', 'Notifications'], ['activity', 'activity-log.php', 'clock-history', 'Activity Log'], ['backup', 'backup.php', 'database-down', 'Backup']]];
    $unread = (int)$pdo->query('SELECT COUNT(*) FROM notifications WHERE is_read=0')->fetchColumn();
    $notes = $pdo->query('SELECT * FROM notifications ORDER BY id DESC LIMIT 6')->fetchAll();
    ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | ARK Admin</title><meta name="robots" content="noindex,nofollow">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800;900&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('vendor/bootstrap/css/bootstrap.min.css') ?>"><link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>"><link rel="stylesheet" href="<?= asset('css/admin.css') ?>"><link rel="icon" href="<?= asset('img/site/favicon.png') ?>">
</head><body data-ark-mode="light"><script>(function(){try{document.body.setAttribute("data-ark-mode",localStorage.getItem("ark-site-mode")||"light");}catch(e){}})();</script>
<div class="adm-shell">
<aside class="adm-side" id="admSide">
  <a class="adm-brand" href="<?= admin_url('dashboard.php') ?>"><img src="<?= site_logo() ?>" alt="ARK Form Center"></a>
  <nav><?php foreach ($menu as $group => $items): $vis = array_filter($items, fn($i) => can($i[0])); if ($group === 'System') { $vis = array_filter($items, fn($i) => can($i[0])); } if (!$vis) continue; ?>
    <div class="adm-group"><?= e($group) ?></div>
    <?php foreach ($vis as [$key, $href, $ic, $lb]): ?><a class="adm-link <?= $active === $key ? 'active' : '' ?>" href="<?= admin_url($href) ?>"><i class="bi bi-<?= $ic ?>"></i><span><?= e($lb) ?></span></a><?php endforeach; ?>
  <?php endforeach; ?></nav>
  <a class="adm-link mt-auto" href="<?= url('index.php') ?>" target="_blank"><i class="bi bi-box-arrow-up-right"></i><span>View website</span></a>
</aside>
<div class="adm-main">
  <header class="adm-top">
    <button class="btn btn-light d-lg-none" id="admToggle" aria-label="Menu"><i class="bi bi-list fs-5"></i></button>
    <div class="flex-fill"><h1 class="adm-title"><?= e($title) ?></h1></div>
    <?= $actions ?>
    <button class="btn btn-light" type="button" data-ark-mode-toggle aria-label="Switch theme" title="Switch light/dark mode"><i class="bi bi-moon-stars"></i></button>
    <div class="dropdown"><button class="icon-btn-a position-relative" data-bs-toggle="dropdown" aria-label="Notifications"><i class="bi bi-bell"></i><?php if ($unread): ?><span class="dot"><?= $unread ?></span><?php endif; ?></button>
      <div class="dropdown-menu dropdown-menu-end p-0 shadow" style="width:340px"><div class="d-flex justify-content-between align-items-center p-3 border-bottom"><b>Notifications</b><a class="small" href="<?= admin_url('notifications.php?read=all') ?>">Mark all read</a></div>
        <?php foreach ($notes as $n): ?><a class="d-block px-3 py-2 border-bottom text-decoration-none <?= $n['is_read'] ? '' : 'bg-light' ?>" href="<?= admin_url('notifications.php?go=' . $n['id']) ?>"><div class="small fw-semibold text-dark"><?= e($n['title']) ?></div><div class="small text-muted"><?= e($n['message']) ?> · <?= dt($n['created_at'], 'd M, h:i A') ?></div></a><?php endforeach; ?>
        <?php if (!$notes): ?><div class="p-3 text-muted small">No notifications</div><?php endif; ?><a class="d-block text-center py-2 small fw-semibold" href="<?= admin_url('notifications.php') ?>">View all notifications</a></div></div>
    <div class="dropdown"><button class="btn btn-light d-flex align-items-center gap-2" data-bs-toggle="dropdown"><?php if (!empty($u['profile_image'])): ?><img src="<?= img($u['profile_image']) ?>" alt="" class="rounded-circle" style="width:32px;height:32px;object-fit:cover"><?php else: ?><span class="admin-user-initial"><?= e(mb_strtoupper(mb_substr(trim((string)$u['full_name']),0,1))) ?></span><?php endif; ?><span class="d-none d-md-inline"><?= e($u['full_name']) ?> <span class="badge text-bg-primary"><?= e(ucfirst($u['role'])) ?></span></span></button>
      <ul class="dropdown-menu dropdown-menu-end shadow-sm"><li><a class="dropdown-item" href="<?= admin_url('profile.php') ?>"><i class="bi bi-key"></i> Change password</a></li><li><a class="dropdown-item" href="<?= e(logout_url()) ?>"><i class="bi bi-box-arrow-right"></i> Log out</a></li></ul></div>
  </header>
  <div class="adm-content">
  <div class="mb-3"><button type="button" class="btn btn-sm btn-outline-secondary" data-ark-back="admin"><i class="bi bi-arrow-left me-1"></i> Back</button></div>
  <?php foreach (flash('', null) as [$t, $m]): ?><div class="alert alert-<?= e($t) ?> alert-dismissible fade show"><?= e($m) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endforeach; ?>
<?php }
function admin_footer(string $extraJs = ''): void { ?>
  </div></div></div>
<script>(function(){document.querySelectorAll('[data-ark-back="admin"]').forEach(function(b){b.addEventListener('click',function(){var fallback=<?= json_encode(admin_url('dashboard.php')) ?>;try{if(document.referrer && new URL(document.referrer).origin===location.origin && history.length>1){history.back();return;}}catch(e){}location.href=fallback;});});})();</script>
<script src="<?= asset('vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script>window.ARK={base:<?= json_encode(BASE_PATH) ?>,csrf:<?= json_encode(csrf_token()) ?>};</script>
<script src="<?= asset('js/admin.js') ?>"></script>
<?= $extraJs ?>
<script>(function(){function setMode(v){v=v==='dark'?'dark':'light';document.body.setAttribute('data-ark-mode',v);try{localStorage.setItem('ark-site-mode',v);}catch(e){}document.querySelectorAll('[data-ark-mode-toggle]').forEach(function(b){b.innerHTML=v==='dark'?'<i class="bi bi-sun"></i>':'<i class="bi bi-moon-stars"></i>';b.setAttribute('aria-label',v==='dark'?'Switch to light mode':'Switch to dark mode');});}setMode(document.body.getAttribute('data-ark-mode')||'light');document.querySelectorAll('[data-ark-mode-toggle]').forEach(function(b){b.addEventListener('click',function(){setMode(document.body.getAttribute('data-ark-mode')==='dark'?'light':'dark');});});})();</script></body></html>
<?php }
function confirm_delete_form(string $action, int $id, string $label = 'Delete'): string {
    return '<form method="post" class="d-inline" onsubmit="return confirm(\'Delete this item permanently?\')">' . csrf_field() . '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' . $id . '"><button class="btn btn-sm btn-outline-danger" title="' . e($label) . '"><i class="bi bi-trash"></i></button></form>';
}
