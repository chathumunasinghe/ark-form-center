<?php
require_once __DIR__ . '/includes/init.php';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
$uid = (int)($_SESSION['otp_pending_user'] ?? 0);
if (!$uid || empty($_SESSION['otp_pending_at']) || time() - (int)$_SESSION['otp_pending_at'] > 600) { unset($_SESSION['otp_pending_user'],$_SESSION['otp_pending_role'],$_SESSION['otp_pending_at']); flash('warning','Your verification session expired. Please log in again.'); redirect('account.php'); }
$st=$pdo->prepare("SELECT id,full_name,email,role,status FROM users WHERE id=? AND status='active'"); $st->execute([$uid]); $u=$st->fetch();
if (!$u) { unset($_SESSION['otp_pending_user'],$_SESSION['otp_pending_role'],$_SESSION['otp_pending_at']); redirect('account.php'); }
$error=''; $success='';
if (is_post()) {
 csrf_check(); $action=post('action','verify');
 if ($action==='resend') {
   $st=$pdo->prepare('SELECT COUNT(*) FROM email_login_otps WHERE user_id=? AND created_at>(NOW()-INTERVAL 10 MINUTE)'); $st->execute([$uid]);
   if ((int)$st->fetchColumn()>=3) $error='You have reached the code resend limit. Please wait 10 minutes.';
   elseif (start_email_otp($u)) $success='A new verification code has been sent.'; else $error='Unable to send the code. Check SMTP settings.';
 } else {
   $code=preg_replace('/\D/','',post('otp'));
   $st=$pdo->prepare('SELECT * FROM email_login_otps WHERE user_id=? AND used_at IS NULL AND expires_at>NOW() ORDER BY id DESC LIMIT 1'); $st->execute([$uid]); $row=$st->fetch();
   if (!$row || (int)$row['attempts']>=5) $error='The code has expired or the attempt limit was reached. Please request a new code.';
   elseif (strlen($code)!==6 || !password_verify($code,$row['otp_hash'])) { $pdo->prepare('UPDATE email_login_otps SET attempts=attempts+1 WHERE id=?')->execute([$row['id']]); $error='Incorrect verification code.'; }
   else {
     $pdo->prepare('UPDATE email_login_otps SET used_at=NOW() WHERE id=?')->execute([$row['id']]);
     $pdo->prepare('UPDATE users SET email_verified_at=NOW() WHERE id=?')->execute([$uid]);
     unset($_SESSION['otp_pending_user'],$_SESSION['otp_pending_role'],$_SESSION['otp_pending_at']);
     login_user($u); if (in_array($u['role'], ['admin','manager','support'], true)) log_activity('login','users',$uid,'Staff login verified by email OTP');
     // Show the welcome animation once after the first successful sign-in.
     unset($_SESSION['after_login']);
     redirect(in_array($u['role'], ['admin','manager','support'], true) ? 'welcome.php?next=admin/dashboard.php' : 'welcome.php?next=index.php');
   }
 }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Verify email | ARK Form Center</title>
<link href="<?= asset('vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
<link href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
<link href="<?= asset('css/style.css') ?>" rel="stylesheet">
<style>
body.otp-page{min-height:100vh;display:grid;place-items:center;padding:24px;background:radial-gradient(circle at 12% 15%,rgba(255,190,80,.18),transparent 28%),linear-gradient(145deg,#f4f7fd,#e8effb)}
.otp-card{width:min(100%,510px);background:#fff;border:1px solid #dfe8f5;border-radius:24px;padding:clamp(24px,5vw,42px);box-shadow:0 24px 65px rgba(9,31,75,.14)}
.otp-logo{display:block;width:190px;max-width:70%;height:auto;object-fit:contain;margin:0 auto 22px}.otp-icon{width:66px;height:66px;border-radius:20px;display:grid;place-items:center;margin:0 auto 16px;background:#edf3ff;color:#123b82;font-size:1.8rem}
.otp-input{letter-spacing:.55rem;font-size:1.65rem;font-weight:900;border:1px solid #d6e1f1;border-radius:13px;min-height:62px}.otp-btn{min-height:52px;border-radius:13px;font-weight:800}.otp-back{font-weight:800;text-decoration:none}
body.otp-page[data-ark-mode="dark"]{color:#e7edf8;color-scheme:dark;background:radial-gradient(circle at 12% 15%,rgba(255,177,71,.08),transparent 30%),linear-gradient(145deg,#101a2a,#172338)}
body.otp-page[data-ark-mode="dark"] .otp-card{background:#172338;border-color:#3a4b66;box-shadow:0 24px 65px rgba(0,0,0,.45)}
body.otp-page[data-ark-mode="dark"] .otp-logo{background:#fff;padding:6px 10px;border-radius:12px}
body.otp-page[data-ark-mode="dark"] .otp-icon{background:#263b58;color:#b8d4ff}
body.otp-page[data-ark-mode="dark"] h1{color:#f1f5ff!important}
body.otp-page[data-ark-mode="dark"] .text-muted{color:#b9c7dc!important}
body.otp-page[data-ark-mode="dark"] .text-dark{color:#f1f5ff!important}
body.otp-page[data-ark-mode="dark"] .otp-input{background:#101b2d;color:#f1f5ff;border-color:#465875}
body.otp-page[data-ark-mode="dark"] a{color:#9fc5ff}
@media(max-width:480px){.otp-card{border-radius:18px;padding:22px 18px}.otp-input{font-size:1.4rem;letter-spacing:.4rem}}
</style>
</head>
<body class="otp-page" data-ark-mode="light"><script>(function(){try{document.body.setAttribute("data-ark-mode",localStorage.getItem("ark-site-mode")||"light");}catch(e){}})();</script>
<main class="otp-card">
  <img class="otp-logo" src="<?= site_logo() ?>" alt="ARK Form Center">
  <div class="otp-icon"><i class="bi bi-shield-check"></i></div>
  <h1 class="h3 text-center fw-bold mb-2" style="color:#102b61">Verify your email</h1>
  <p class="text-center text-muted mb-4">We sent a 6-digit verification code to<br><strong class="text-dark"><?= e($u['email']) ?></strong></p>
  <?php if($error): ?><div class="alert alert-danger py-2"><?=e($error)?></div><?php endif; ?>
  <?php if($success): ?><div class="alert alert-success py-2"><?=e($success)?></div><?php endif; ?>
  <form method="post"><?=csrf_field()?>
    <label class="form-label fw-bold" for="otp">One-time verification code</label>
    <input class="form-control otp-input text-center mb-3" id="otp" name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" minlength="6" placeholder="000000" required autofocus>
    <button class="btn btn-primary otp-btn w-100" name="action" value="verify"><i class="bi bi-check2-circle me-1"></i> Verify email</button>
  </form>
  <form method="post" class="text-center mt-3"><?=csrf_field()?>
    <span class="small text-muted">Didn't receive the code?</span>
    <button class="btn btn-link fw-bold text-decoration-none" name="action" value="resend">Resend code</button>
  </form>
  <div class="text-center mt-3"><small class="text-muted"><i class="bi bi-clock me-1"></i>Code expires in 2 minutes. Never share it.</small></div>
  <div class="text-center mt-4"><a class="otp-back" href="<?= url('index.php') ?>"><i class="bi bi-arrow-left me-1"></i>Back to website</a></div>
</main>
</body></html>
