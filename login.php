<?php
require_once __DIR__ . '/includes/init.php'; require_once __DIR__ . '/includes/auth_layout.php';
if (is_logged_in()) {
    if (current_user()['role'] === 'customer') redirect('index.php');
    // A staff session must never be redirected into the admin area from the public customer-login page.
    redirect('index.php');
}
// Discard a pending staff OTP challenge if the visitor switches to the public customer-login flow.
if (($_SESSION['otp_pending_role'] ?? '') !== '' && ($_SESSION['otp_pending_role'] ?? '') !== 'customer') {
    unset($_SESSION['otp_pending_user'], $_SESSION['otp_pending_role'], $_SESSION['otp_pending_at']);
}
$pageTitle = 'Log in'; $err = null;
if (!empty($_GET['next']) && preg_match('#^/[^/\\\\]#', (string)$_GET['next'])) $_SESSION['after_login'] = (string)$_GET['next'];
if (is_post()) {
    csrf_check(); $email = strtolower(post('username', post('email'))); $u = attempt_login($email, (string)($_POST['password'] ?? ''), ['customer']);
    if ($u) { if (empty($u['email_verified_at'])) { if (start_email_otp($u)) redirect('verify-otp.php'); $err = 'Your email is not verified yet, but the OTP email could not be sent. Please make sure the Node.js OTP mailer is running and its Gmail settings are configured.'; } else { login_user($u); unset($_SESSION['after_login']); redirect('welcome.php?next=index.php'); } }
    else $err = login_lock_remaining() > 0 ? null : 'The email address or password is incorrect. Please check your details and try again.';
}
require __DIR__ . '/includes/header.php';
auth_open('Customer login', 'Log in to shop, track orders and save your wishlist.', 'Welcome back', ['Add products to your cart and check out', 'Track your orders and view order history', 'Save favourite products and addresses']);
?>
<?= login_lock_card() ?>
<?php if ($err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endif; ?>
<form id="customerLoginForm" name="login" action="<?= url('login.php') ?>" method="post" class="needs-validation" autocomplete="on" novalidate role="form"><?= csrf_field() ?>
  <div class="mb-3"><?php auth_field('email', 'Email address', 'envelope', 'email', ['required' => true, 'autocomplete' => 'username', 'name' => 'username', 'autocomplete' => 'username', 'inputmode' => 'email', 'autocapitalize' => 'none', 'spellcheck' => 'false', 'value' => $_POST['username'] ?? $_POST['email'] ?? '', 'placeholder' => 'you@example.com'], '', 'Enter a valid email address.'); ?></div>
  <div class="mb-2"><?php auth_field('password', 'Password', 'lock', 'password', ['required' => true, 'autocomplete' => 'current-password', 'name' => 'password', 'placeholder' => 'Your password'], '', 'Enter your password.'); ?></div>
  <div class="text-end mb-3"><a href="<?= url('forgot-password.php') ?>" class="small">Forgot password?</a></div>
  <button class="btn btn-primary btn-lg w-100"><i class="bi bi-box-arrow-in-right"></i> Log in</button>
  <p class="text-center mt-3 mb-1">New here? <a href="<?= url('register.php') ?>" class="fw-bold">Create an account</a></p>
  
</form>
<?php auth_close(); require __DIR__ . '/includes/footer.php'; ?>
