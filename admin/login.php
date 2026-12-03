<?php
require_once __DIR__ . '/_auth.php';
// Staff sign-in is separate from customer sign-in.
if (is_staff()) redirect('admin/dashboard.php');
$err = null;
if (is_post()) {
    csrf_check(); $u = attempt_login(strtolower(post('username', post('email'))), (string)($_POST['password'] ?? ''), ['admin', 'manager', 'support']);
    if ($u) { if (empty($u['email_verified_at'])) { if (start_email_otp($u)) redirect('verify-otp.php'); $err = 'This staff email is not verified. Please contact the administrator.'; } else { login_user($u); redirect('welcome.php?next=admin/dashboard.php'); } }
    else $err = login_lock_remaining() > 0 ? null : 'Incorrect email or password.';
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin Login | ARK Form Center</title><meta name="robots" content="noindex,nofollow">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('vendor/bootstrap/css/bootstrap.min.css') ?>"><link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>"><link rel="stylesheet" href="<?= asset('css/admin.css') ?>"><link rel="icon" href="<?= asset('img/site/favicon.png') ?>"></head>
<body class="adm-login" data-ark-mode="light"><script>(function(){try{document.body.setAttribute("data-ark-mode",localStorage.getItem("ark-site-mode")||"light");}catch(e){}})();</script><div class="login-box">
  <div class="admin-login-brand"><img src="<?= site_logo() ?>" alt="ARK Form Center"></div>
  <div class="admin-login-heading"><span class="admin-login-kicker">ARK FORM CENTER</span><h1 class="h3 text-center mb-1">Welcome back</h1><p class="text-center text-muted mb-4">Sign in to manage your website</p></div>
  <?php foreach (flash('', null) as [$t, $m]): ?><div class="alert alert-<?= e($t) ?> py-2"><?= e($m) ?></div><?php endforeach; ?>
  <?= login_lock_card() ?>
  <?php if ($err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endif; ?>
  <form id="staffLoginForm" name="login" action="<?= admin_url('login.php') ?>" method="post" autocomplete="on"><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label" for="staffEmail">Email address</label><div class="input-group admin-field"><span class="input-group-text"><i class="bi bi-envelope"></i></span><input id="staffEmail" class="form-control" type="email" name="username" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" required autofocus value="<?= old('username') ?>" placeholder="admin@example.com"></div></div>
    <div class="mb-3"><label class="form-label" for="staffPassword">Password</label><div class="input-group admin-field"><span class="input-group-text"><i class="bi bi-lock"></i></span><input id="staffPassword" class="form-control" type="password" name="password" required autocomplete="current-password" placeholder="Enter your password"><button class="btn btn-outline-secondary" type="button" data-toggle-pass="#staffPassword" aria-label="Show password"><i class="bi bi-eye"></i></button></div></div>
    <div class="d-flex justify-content-end mb-3"><a class="small" href="<?= admin_url('forgot-password.php') ?>">Forgot password?</a></div><button class="btn btn-primary w-100 btn-lg">Sign in</button>
  </form>
  <a href="<?= url('index.php') ?>" class="admin-back-link"><i class="bi bi-arrow-left-circle-fill"></i><span>Back to website</span><i class="bi bi-arrow-up-right ms-auto"></i></a>
</div><button class="btn btn-light admin-login-mode" type="button" data-ark-mode-toggle aria-label="Switch theme"><i class="bi bi-moon-stars"></i></button><script>(function(){function setMode(v){v=v==='dark'?'dark':'light';document.body.setAttribute('data-ark-mode',v);try{localStorage.setItem('ark-site-mode',v);}catch(e){}document.querySelectorAll('[data-ark-mode-toggle]').forEach(function(b){b.innerHTML=v==='dark'?'<i class="bi bi-sun"></i>':'<i class="bi bi-moon-stars"></i>';});}setMode(document.body.getAttribute('data-ark-mode')||'light');document.querySelectorAll('[data-ark-mode-toggle]').forEach(function(b){b.addEventListener('click',function(){setMode(document.body.getAttribute('data-ark-mode')==='dark'?'light':'dark');});});})();document.querySelectorAll('[data-toggle-pass]').forEach(function(b){b.addEventListener('click',function(){var i=document.querySelector(b.dataset.togglePass);if(!i)return;var show=i.type==='password';i.type=show?'text':'password';b.setAttribute('aria-label',show?'Hide password':'Show password');b.innerHTML='<i class="bi bi-eye'+(show?'-slash':'')+'"></i>';});});</script></body></html>
