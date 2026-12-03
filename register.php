<?php
require_once __DIR__ . '/includes/init.php'; require_once __DIR__ . '/includes/auth_layout.php';
if (is_logged_in()) {
    if (current_user()['role'] === 'customer') redirect('index.php');
    // Never send a staff user to the admin dashboard from the public create-account route.
    flash('warning', 'You are signed in with a staff account. Log out first, then create a separate customer account.');
    redirect('account.php');
}
// A pending staff OTP belongs to the staff login flow, not customer registration.
if (($_SESSION['otp_pending_role'] ?? '') !== '' && ($_SESSION['otp_pending_role'] ?? '') !== 'customer') {
    unset($_SESSION['otp_pending_user'], $_SESSION['otp_pending_role'], $_SESSION['otp_pending_at']);
}
$pageTitle = 'Create account'; $bodyClass = 'auth-page auth-register'; $errs = [];
if (!empty($_GET['next']) && preg_match('#^/[^/\\\\]#', (string)$_GET['next'])) $_SESSION['after_login'] = (string)$_GET['next'];
if (is_post()) {
    csrf_check(); $name = post('full_name'); $phone = post('phone'); $email = strtolower(post('email')); $pw = (string)($_POST['password'] ?? ''); $pw2 = (string)($_POST['password_confirm'] ?? '');
    if ((function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name)) < 2) $errs[] = 'Please enter your full name.';
    if (!valid_phone($phone)) $errs[] = 'Please enter a valid phone number.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errs[] = 'Please enter a valid email address.';
    if ($m = strong_password($pw)) $errs[] = $m;
    if ($pw !== $pw2) $errs[] = 'Passwords do not match.';
    if (!$errs) {
        $c = $pdo->prepare('SELECT * FROM users WHERE email=?'); $c->execute([$email]); $existing = $c->fetch();
        if ($existing) {
            if ($existing['role'] === 'customer' && empty($existing['email_verified_at']) && password_verify($pw, $existing['password_hash'])) {
                try { if (start_email_otp($existing)) redirect('verify-otp.php'); } catch (Throwable $otpError) { error_log('ARK registration OTP error: ' . $otpError->getMessage()); }
                $errs[] = 'This account is already registered but still needs email verification. The verification email could not be delivered. Please make sure the Node.js OTP mailer is running and Gmail settings are configured, then use Log in to request a new code.';
            } else $errs[] = 'An account with this email already exists. Try logging in.';
        }
    }
    if (!$errs) {
        try {
            $safeName = function_exists('mb_substr') ? mb_substr($name, 0, 150, 'UTF-8') : substr($name, 0, 150);
            $pdo->prepare("INSERT INTO users (full_name,phone,email,password_hash,role) VALUES (?,?,?,?, 'customer')")->execute([$safeName, $phone, $email, password_hash($pw, PASSWORD_DEFAULT)]);
            $id = (int)$pdo->lastInsertId();
            try { notify_admin('customer', 'New customer registered', $name, 'customers.php'); } catch (Throwable $notifyError) { error_log('ARK registration notification error: ' . $notifyError->getMessage()); }
            $newUser = ['id' => $id, 'full_name' => $name, 'email' => $email, 'role' => 'customer'];
            try { if (start_email_otp($newUser)) redirect('verify-otp.php'); } catch (Throwable $otpError) { error_log('ARK registration OTP error: ' . $otpError->getMessage()); }
            $errs[] = 'Your account has been saved, but the verification email could not be delivered. Please start the Node.js OTP mailer and configure Gmail. Then log in with this email and password to request a new verification code.';
        } catch (Throwable $registrationError) {
            error_log('ARK customer registration failed: ' . $registrationError->getMessage());
            $errs[] = 'We could not create your account right now. Please check that the latest database upgrade has been imported and try again. If the problem continues, contact the administrator.';
        }
    }
}
require __DIR__ . '/includes/header.php';
auth_open('Create your account', 'Create your customer account to request quotes, order stationery and manage your purchases.', 'A smarter way to shop for school & office', ['Shop stationery and office essentials in one place', 'Request personal and bulk quotations securely', 'Track orders and keep your favourite products saved']);
?>
<div class="register-welcome mb-4"><span class="register-welcome-icon"><i class="bi bi-stars"></i></span><div><strong>Welcome to ARK Form Center</strong><small>Join us for simple, convenient stationery shopping.</small></div></div>
<?php
?>
<?php foreach ($errs as $e1): ?><div class="alert alert-danger py-2"><?= e($e1) ?></div><?php endforeach; ?>
<form id="customerRegisterForm" method="post" class="needs-validation" autocomplete="on" novalidate><?= csrf_field() ?><div class="row g-3">
  <div class="col-12"><?php auth_field('full_name', 'Full name', 'person', 'text', ['required' => true, 'minlength' => '2', 'autocomplete' => 'name', 'value' => $_POST['full_name'] ?? ''], '', 'Please enter your full name.'); ?></div>
  <div class="col-md-6"><?php auth_field('phone', 'Phone number', 'telephone', 'tel', ['required' => true, 'autocomplete' => 'tel', 'value' => $_POST['phone'] ?? '', 'placeholder' => '03xx-xxxxxxx'], '', 'Enter a valid phone number.'); ?></div>
  <div class="col-md-6"><?php auth_field('email', 'Email address', 'envelope', 'email', ['required' => true, 'autocomplete' => 'username', 'name' => 'email', 'value' => $_POST['email'] ?? ''], '', 'Enter a valid email address.'); ?></div>
  <div class="col-md-6"><?php auth_field('password', 'Password', 'lock', 'password', ['required' => true, 'minlength' => '8', 'pattern' => '(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}', 'title' => 'At least 8 characters with uppercase, lowercase, a number and a symbol', 'autocomplete' => 'new-password', 'name' => 'password'], 'Use 8+ characters with an uppercase letter, a lowercase letter, a number and a symbol (e.g. @ # $ !).', 'Password is too weak. Use 8+ characters with an uppercase letter, a lowercase letter, a number and a symbol (e.g. @ # $ !).'); ?></div>
  <div class="col-md-6"><?php auth_field('password_confirm', 'Confirm password', 'shield-lock', 'password', ['required' => true, 'autocomplete' => 'new-password', 'name' => 'password_confirm'], '', 'Passwords must match.'); ?></div>
  <div class="col-12"><button class="btn btn-primary btn-lg w-100 register-submit"><i class="bi bi-person-plus-fill me-1"></i> Create customer account</button><p class="text-center mt-3 mb-0">Already registered? <a href="<?= url('login.php') ?>" class="fw-bold">Log in</a></p></div>
</div></form>
<?php auth_close(); require __DIR__ . '/includes/footer.php'; ?>
