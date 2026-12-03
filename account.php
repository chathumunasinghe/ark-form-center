<?php
require_once __DIR__ . '/includes/init.php';
$pageTitle = 'Account access';
$metaDesc = 'Choose customer account access or secure staff sign in at ARK Form Center.';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero account-hero"><div class="container"><span class="eyebrow">ACCOUNT CENTER</span><h1>Welcome to ARK Form Center</h1><p class="account-hero-copy">Choose the correct sign-in area below. Customers can create an account to shop and manage orders. Employees can access the staff dashboard using their authorised staff credentials.</p></div></section>
<section class="section"><div class="container">
  <?php if (is_staff()): ?><div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4"><span><i class="bi bi-shield-lock me-2"></i>You are currently signed in with a staff account. To create or use a customer account, log out of the staff session first.</span><a class="btn btn-outline-primary btn-sm" href="<?= e(logout_url()) ?>">Log out of staff account</a></div><?php endif; ?>
  <div class="account-intro text-center mb-4"><h2 class="h4 mb-2">How would you like to continue?</h2><p class="mb-0">Select an option to continue securely. Staff access is separate from customer shopping accounts.</p></div>
  <div class="row g-4 justify-content-center">
  <div class="col-md-6 col-xl-5"><article class="account-choice h-100"><div class="account-icon"><i class="bi bi-person-badge"></i></div><span class="eyebrow">SHOPPING ACCOUNT</span><h2>Customer account</h2><p>Create an account to place orders, save products, view order history and manage your details.</p><ul><li><i class="bi bi-check-circle-fill"></i> Browse and order products</li><li><i class="bi bi-check-circle-fill"></i> Track your orders</li><li><i class="bi bi-check-circle-fill"></i> Save your favourite items</li></ul><div class="d-flex flex-wrap gap-2 mt-auto"><a class="btn btn-primary" href="<?= url('register.php') ?>">Create customer account</a><a class="btn btn-outline-primary" href="<?= url('login.php') ?>">Customer login</a></div></article></div>
  <div class="col-md-6 col-xl-5"><article class="account-choice staff-choice h-100"><div class="account-icon"><i class="bi bi-shield-lock"></i></div><span class="eyebrow">AUTHORISED STAFF ONLY</span><h2>Staff portal</h2><p>Sign in to manage products, categories, packages, orders, enquiries and website content.</p><ul><li><i class="bi bi-check-circle-fill"></i> Secure management dashboard</li><li><i class="bi bi-check-circle-fill"></i> Role-based staff permissions</li><li><i class="bi bi-check-circle-fill"></i> Staff accounts created by an administrator</li></ul><div class="d-flex flex-wrap gap-2 mt-auto"><a class="btn btn-dark" href="<?= url('admin/login.php') ?>">Staff Login</a></div><small class="text-muted d-block mt-3">Staff accounts are created securely by an existing administrator.</small></article></div>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
