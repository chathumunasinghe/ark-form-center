<?php
require_once __DIR__ . '/init.php';
$pageTitle = $pageTitle ?? setting('business_name', 'ARK Form Center');
$metaDesc  = $metaDesc ?? setting('tagline');
$cur = basename($_SERVER['PHP_SELF']);
$navCats = $pdo->query("SELECT name, slug FROM categories WHERE status='active' ORDER BY display_order, name")->fetchAll();
$navLevels = $pdo->query("SELECT name, slug FROM education_levels WHERE status='active' ORDER BY display_order")->fetchAll();
$me = current_user(); $isCustomer = $me && $me['role'] === 'customer'; $isStaffUser = $me && in_array($me['role'], ['admin','manager','support'], true);
$cartN = cart_count(); $wa = wa_digits();
$today = null; $publicHours = hours_list(); foreach ($publicHours as $r) if (strcasecmp($r['day'], date('l')) === 0) $today = $r;
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | <?= e(setting('business_name', 'ARK Form Center')) ?></title>
<meta name="description" content="<?= e($metaDesc) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800;900&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('vendor/bootstrap/css/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<link rel="icon" href="<?= asset('img/site/favicon.png') ?>" type="image/png">
</head>
<body class="<?= e($bodyClass ?? '') ?>" data-ark-mode="light">
<script>(function(){try{document.body.setAttribute("data-ark-mode",localStorage.getItem("ark-site-mode")||"light");document.body.setAttribute("data-ark-theme",localStorage.getItem("ark-site-theme")||"classic");}catch(e){}})();</script>

<div class="utility-bar">
  <div class="container d-flex justify-content-between align-items-center">
    <div class="d-flex gap-4 flex-wrap">
      <a href="mailto:<?= e(setting('business_email')) ?>"><i class="bi bi-envelope-fill"></i> <?= e(setting('business_email', 'Email to be confirmed')) ?></a>
      <a href="<?= tel_link() ?>"><i class="bi bi-telephone-fill"></i> <?= e(setting('business_phone', 'Phone to be confirmed')) ?></a>
      <span><i class="bi bi-geo-alt-fill"></i> <?= e(setting('business_city', 'Hyderabad, Sindh, Pakistan')) ?></span>
    </div>
    <div><i class="bi bi-clock-fill"></i> <?= $today ? 'Today: ' . e($today['hours']) . ' PKT' : 'Opening hours on About Us' ?></div>
  </div>
</div>
<nav class="navbar navbar-expand-xl site-nav sticky-top">
  <div class="container">
    <a class="navbar-brand brand" href="<?= url('index.php') ?>" aria-label="Home"><img class="brand-img" src="<?= site_logo() ?>" alt="ARK Form Center"></a>
    <div class="nav-tools order-xl-3">
      <button class="icon-btn" type="button" data-bs-toggle="collapse" data-bs-target="#searchBar" aria-label="Search" aria-expanded="false"><i class="bi bi-search"></i></button>
      <button class="icon-btn mode-toggle" type="button" data-ark-mode-toggle aria-label="Switch to dark mode" title="Switch theme"><i class="bi bi-moon-stars"></i></button>
      <?php if ($me): ?>
      <?php if ($isStaffUser): ?><a class="staff-dashboard-link d-none d-lg-inline-flex" href="<?= url('admin/dashboard.php') ?>"><i class="bi bi-speedometer2"></i><span>Staff dashboard</span></a><?php endif; ?>
      <div class="dropdown">
        <button class="icon-btn account-initial-btn" data-bs-toggle="dropdown" aria-label="Account menu" title="<?= e($me['full_name']) ?>"><?= e(mb_strtoupper(mb_substr(trim((string)$me['full_name']), 0, 1))) ?></button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
          <li class="dropdown-header"><?= e($me['full_name']) ?></li>
          <?php if ($isCustomer): ?>
          <li><a class="dropdown-item" href="<?= url('profile.php') ?>"><i class="bi bi-person"></i> My account</a></li>
          <li><a class="dropdown-item" href="<?= url('my-orders.php') ?>"><i class="bi bi-receipt"></i> My orders</a></li>
          <li><a class="dropdown-item" href="<?= url('messages.php') ?>"><i class="bi bi-chat-dots"></i> My messages</a></li>
          <li><a class="dropdown-item" href="<?= url('wishlist.php') ?>"><i class="bi bi-heart"></i> Wishlist</a></li>
          <?php else: ?><li><a class="dropdown-item fw-semibold" href="<?= url('admin/dashboard.php') ?>"><i class="bi bi-speedometer2 me-2"></i> Staff dashboard</a></li><li><span class="dropdown-item-text small text-muted"><i class="bi bi-shield-lock me-1"></i> Signed in as <?= e(ucfirst($me['role'])) ?></span></li><?php endif; ?>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="<?= e(logout_url()) ?>"><i class="bi bi-box-arrow-right"></i> Log out</a></li>
        </ul>
      </div>
      <?php else: ?>
      <a class="btn btn-sm btn-outline-primary d-none d-xxl-inline-flex" href="<?= url('account.php') ?>"><i class="bi bi-person-circle me-1"></i>Account</a>
      <div class="dropdown d-xxl-none">
        <button class="icon-btn" data-bs-toggle="dropdown" aria-label="Login or register"><i class="bi bi-person"></i></button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm"><li><a class="dropdown-item" href="<?= url('login.php') ?>"><i class="bi bi-box-arrow-in-right"></i> Login</a></li><li><a class="dropdown-item" href="<?= url('register.php') ?>"><i class="bi bi-person-plus"></i> Register</a></li></ul>
      </div>
      <?php endif; ?>
      <a class="icon-btn position-relative" href="<?= url('cart.php') ?>" aria-label="Shopping cart"><i class="bi bi-cart3"></i><span class="cart-badge" id="cartBadge" <?= $cartN ? '' : 'hidden' ?>><?= $cartN ?></span></a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation"><i class="bi bi-list"></i></button>
    </div>
    <div class="collapse navbar-collapse order-xl-2" id="mainNav">
      <ul class="navbar-nav mx-xl-auto align-items-xl-center">
        <li class="nav-item"><a class="nav-link <?= $cur === 'index.php' ? 'active' : '' ?>" href="<?= url('index.php') ?>">Home</a></li>
        <li class="nav-item"><a class="nav-link <?= $cur === 'about.php' ? 'active' : '' ?>" href="<?= url('about.php') ?>">About Us</a></li>
        <li class="nav-item"><a class="nav-link <?= in_array($cur, ['products.php', 'product-details.php']) ? 'active' : '' ?>" href="<?= url('products.php') ?>">Products</a></li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle <?= $cur === 'category.php' ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown" aria-expanded="false">Categories</a>
          <ul class="dropdown-menu shadow-sm"><?php foreach ($navCats as $c): ?><li><a class="dropdown-item" href="<?= url('category.php?slug=' . urlencode($c['slug'])) ?>"><?= e($c['name']) ?></a></li><?php endforeach; ?></ul>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle <?= in_array($cur, ['students.php', 'student-level.php']) ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown" aria-expanded="false">Students</a>
          <ul class="dropdown-menu shadow-sm"><li><a class="dropdown-item fw-semibold" href="<?= url('students.php') ?>">All student levels</a></li><li><hr class="dropdown-divider"></li>
            <?php foreach ($navLevels as $l): ?><li><a class="dropdown-item" href="<?= url('student-level.php?slug=' . urlencode($l['slug'])) ?>"><?= e($l['name']) ?></a></li><?php endforeach; ?></ul>
        </li>
        <li class="nav-item"><a class="nav-link <?= $cur === 'office.php' ? 'active' : '' ?>" href="<?= url('office.php') ?>">Office</a></li>
        <li class="nav-item"><a class="nav-link <?= $cur === 'packages.php' ? 'active' : '' ?>" href="<?= url('packages.php') ?>">Packages</a></li>
        <li class="nav-item"><a class="nav-link <?= $cur === 'offers.php' ? 'active' : '' ?>" href="<?= url('offers.php') ?>">Offers</a></li>
        <li class="nav-item"><a class="nav-link <?= in_array($cur, ['contact.php', 'faqs.php']) ? 'active' : '' ?>" href="<?= url('contact.php') ?>">Contact</a></li>
      </ul>
    </div>
  </div>
  <div class="collapse search-collapse" id="searchBar"><div class="container py-2">
    <form class="nav-search" action="<?= url('products.php') ?>" method="get" role="search"><i class="bi bi-search"></i><input type="search" name="q" placeholder="Search products, e.g. notebook, calculator, files…" aria-label="Search products" value="<?= e($_GET['q'] ?? '') ?>"><button class="btn btn-primary">Search</button></form>
  </div></div>
</nav>
<?php if (!in_array($cur, ['index.php', 'welcome.php'], true)): ?>
<div class="container pt-3"><button type="button" class="btn btn-sm btn-outline-secondary ark-page-back" data-ark-back="public"><i class="bi bi-arrow-left me-1"></i> Back</button></div>
<?php endif; ?>
<div class="toast-container position-fixed top-0 end-0 p-3" id="toastBox" style="z-index:2000"></div>
<?php foreach (flash('', null) as [$__ft, $__fm]): ?>
<div class="container mt-3"><div class="alert alert-<?= e($__ft) ?> alert-dismissible fade show shadow-sm" role="alert"><?= e($__fm) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div></div>
<?php endforeach; ?>
<main id="main">
