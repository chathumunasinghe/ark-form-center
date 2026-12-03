<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth_layout.php';

$is_staff_reset = (($password_area ?? ($_GET['area'] ?? $_POST['area'] ?? 'customer')) === 'admin');
$roleSql = $is_staff_reset ? "role IN ('admin','manager','support')" : "role='customer'";
$loginUrl = $is_staff_reset ? url('admin/login.php') : url('login.php');
$stage = 'email'; $message = ''; $error = '';

if (!empty($_SESSION['ark_pw_reset']) && is_array($_SESSION['ark_pw_reset'])) {
    $state = $_SESSION['ark_pw_reset'];
    if (($state['role'] ?? '') === ($is_staff_reset ? 'staff' : 'customer') && (int)($state['started_at'] ?? 0) > time() - 900) {
        $stage = !empty($state['verified_at']) ? 'password' : 'otp';
    } else { unset($_SESSION['ark_pw_reset']); }
}

if (is_post()) {
    csrf_check();
    $action = post('action');
    if ($action === 'send_code' || $action === 'resend_code') {
        unset($_SESSION['ark_pw_reset']);
        $email = strtolower(post('email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $q = $pdo->prepare("SELECT id,full_name,email,role FROM users WHERE email=? AND status='active' AND $roleSql LIMIT 1");
            $q->execute([$email]); $account = $q->fetch();
            $eligible = false;
            if ($account) {
                $lim = $pdo->prepare('SELECT COUNT(*) FROM password_reset_otps WHERE user_id=? AND created_at>(NOW()-INTERVAL 15 MINUTE)');
                $lim->execute([(int)$account['id']]);
                if ((int)$lim->fetchColumn() < 3) {
                    $pdo->prepare('UPDATE password_reset_otps SET used_at=NOW() WHERE user_id=? AND used_at IS NULL')->execute([(int)$account['id']]);
                    $otp = (string)random_int(100000, 999999);
                    $pdo->prepare('INSERT INTO password_reset_otps (user_id,otp_hash,expires_at,ip_address) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 5 MINUTE),?)')
                        ->execute([(int)$account['id'], password_hash($otp, PASSWORD_DEFAULT), client_ip()]);
                    if (ark_send_otp_via_node($email, $otp, (string)$account['full_name'], 'password_reset')) {
                        $eligible = true;
                    } else {
                        $pdo->prepare('UPDATE password_reset_otps SET used_at=NOW() WHERE user_id=? AND used_at IS NULL')->execute([(int)$account['id']]);
                    }
                }
            }
            $_SESSION['ark_pw_reset'] = [
                'user_id' => $eligible ? (int)$account['id'] : 0,
                'role' => $is_staff_reset ? 'staff' : 'customer',
                'email' => $email,
                'started_at' => time(),
                'verified_at' => 0
            ];
            $stage = 'otp';
            $message = 'If that email is registered, a 6-digit reset code has been sent. The code expires in 5 minutes.';
        }
    } elseif ($action === 'verify_code') {
        $state = $_SESSION['ark_pw_reset'] ?? null;
        if (!$state || ($state['role'] ?? '') !== ($is_staff_reset ? 'staff' : 'customer') || time() - (int)$state['started_at'] > 900) {
            unset($_SESSION['ark_pw_reset']); $stage = 'email'; $error = 'Your reset session expired. Please request a new code.';
        } else {
            $code = preg_replace('/\D/', '', post('otp'));
            $uid = (int)$state['user_id'];
            $row = null;
            if ($uid > 0) {
                $q = $pdo->prepare('SELECT * FROM password_reset_otps WHERE user_id=? AND used_at IS NULL AND expires_at>NOW() ORDER BY id DESC LIMIT 1');
                $q->execute([$uid]); $row = $q->fetch();
            }
            if (!$row || (int)$row['attempts'] >= 5 || strlen($code) !== 6 || !password_verify($code, $row['otp_hash'])) {
                if ($row) $pdo->prepare('UPDATE password_reset_otps SET attempts=attempts+1 WHERE id=?')->execute([$row['id']]);
                $stage = 'otp'; $error = 'The code is incorrect or has expired. Please check the code or request a new one.';
            } else {
                $pdo->prepare('UPDATE password_reset_otps SET used_at=NOW() WHERE id=?')->execute([$row['id']]);
                $_SESSION['ark_pw_reset']['verified_at'] = time();
                $stage = 'password'; $message = 'Email verified. You can now choose a new password.';
            }
        }
    } elseif ($action === 'save_password') {
        $state = $_SESSION['ark_pw_reset'] ?? null;
        if (!$state || empty($state['verified_at']) || time() - (int)$state['verified_at'] > 600 || ($state['role'] ?? '') !== ($is_staff_reset ? 'staff' : 'customer')) {
            unset($_SESSION['ark_pw_reset']); $stage = 'email'; $error = 'Your verification session expired. Please request a new code.';
        } else {
            $pw = (string)($_POST['password'] ?? ''); $confirm = (string)($_POST['password_confirm'] ?? '');
            if ($pwError = strong_password($pw)) { $stage = 'password'; $error = $pwError; }
            elseif ($pw !== $confirm) { $stage = 'password'; $error = 'New password and confirm password do not match.'; }
            else {
                $uid = (int)$state['user_id'];
                $userQ = $pdo->prepare("SELECT id FROM users WHERE id=? AND email=? AND status='active' AND $roleSql LIMIT 1");
                $userQ->execute([$uid, $state['email']]);
                if (!$userQ->fetchColumn()) { unset($_SESSION['ark_pw_reset']); $stage='email'; $error='This reset request is no longer valid. Please try again.'; }
                else {
                    $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $uid]);
                    $pdo->prepare('UPDATE password_reset_otps SET used_at=COALESCE(used_at,NOW()) WHERE user_id=?')->execute([$uid]);
                    unset($_SESSION['ark_pw_reset']);
                    flash('success', 'Your password has been changed successfully. Please log in with your new password.');
                    redirect($is_staff_reset ? 'admin/login.php' : 'login.php');
                }
            }
        }
    }
}

$pageTitle = 'Password recovery';
require __DIR__ . '/includes/header.php';
$title = $is_staff_reset ? 'Staff password recovery' : 'Forgot your password?';
$subtitle = $stage === 'email' ? 'Enter your registered email address to receive a one-time reset code.' : ($stage === 'otp' ? 'Enter the 6-digit code sent to your email address.' : 'Create a new password for your account.');
auth_open($title, $subtitle, 'Secure account recovery', ['6-digit email code', 'Code expires in 5 minutes']);
?>
<?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if ($stage === 'email'): ?>
<form method="post" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="send_code"><input type="hidden" name="area" value="<?= $is_staff_reset ? 'admin' : 'customer' ?>">
  <div class="mb-3"><?php auth_field('email', 'Registered email address', 'envelope', 'email', ['required'=>true,'placeholder'=>'you@example.com','autocomplete'=>'email']); ?></div>
  <button class="btn btn-primary btn-lg w-100"><i class="bi bi-send"></i> Send reset code</button>
</form>
<?php elseif ($stage === 'otp'): ?>
<form method="post" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="verify_code">
  <div class="mb-3"><label class="form-label fw-semibold" for="otp">6-digit verification code</label><input class="form-control text-center" style="font-size:1.5rem;letter-spacing:.5rem;font-weight:800" id="otp" name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" minlength="6" placeholder="000000" required autofocus></div>
  <button class="btn btn-primary btn-lg w-100"><i class="bi bi-shield-check"></i> Verify code</button>
</form>
<form method="post" class="text-center mt-3"><?= csrf_field() ?><input type="hidden" name="action" value="resend_code"><input type="hidden" name="email" value="<?= e($_SESSION['ark_pw_reset']['email'] ?? '') ?>"><button class="btn btn-link">Resend code</button></form>
<?php else: ?>
<form id="passwordResetForm" method="post" autocomplete="on" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="save_password">
  <div class="mb-3"><?php auth_field('password', 'New password', 'lock', 'password', ['required'=>true,'minlength'=>'8','pattern'=>'(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}','title'=>'At least 8 characters with uppercase, lowercase, a number and a symbol','autocomplete'=>'new-password'], 'Use 8+ characters with an uppercase letter, a lowercase letter, a number and a symbol (e.g. @ # $ !).'); ?></div>
  <div class="mb-3"><?php auth_field('password_confirm', 'Confirm new password', 'shield-lock', 'password', ['required'=>true,'minlength'=>'8','autocomplete'=>'new-password']); ?></div>
  <button class="btn btn-primary btn-lg w-100"><i class="bi bi-check2-circle"></i> Update password</button>
</form>
<?php endif; ?>
<p class="text-center mt-3 mb-0"><a href="<?= e($loginUrl) ?>">← Back to <?= $is_staff_reset ? 'staff login' : 'login' ?></a></p>
<?php auth_close(); require __DIR__ . '/includes/footer.php'; ?>
