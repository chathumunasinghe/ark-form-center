<?php
require_once __DIR__ . '/_auth.php';
if (!is_staff()) redirect('admin/login.php');
if (current_user()['role'] !== 'admin') { http_response_code(403); admin_header('Access denied'); echo '<div class="alert alert-danger">Only an administrator can create staff accounts.</div>'; admin_footer(); exit; }
$errors = [];
if (is_post()) {
    csrf_check();
    $name = post('full_name'); $phone = post('phone'); $email = strtolower(post('email'));
    $password = (string)($_POST['password'] ?? ''); $role = post('role', 'manager');
    if (mb_strlen($name) < 2) $errors[] = 'Enter the staff member’s full name.';
    if (!valid_phone($phone)) $errors[] = 'Enter a valid phone number.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if ($msg = strong_password($password)) $errors[] = $msg;
    if (!in_array($role, ['admin','manager','support'], true)) $errors[] = 'Choose a valid staff role.';
    if (!$errors) { $st = $pdo->prepare('SELECT 1 FROM users WHERE email=?'); $st->execute([$email]); if ($st->fetch()) $errors[] = 'This email address is already registered.'; }
    if (!$errors) {
        try { $photo = upload_image('profile_image', 'staff', null); } catch (RuntimeException $ex) { $photo = null; $errors[] = 'Profile picture: ' . $ex->getMessage(); }
    }
    if (!$errors) {
        $st = $pdo->prepare("INSERT INTO users (full_name,phone,email,email_verified_at,profile_image,password_hash,role,status) VALUES (?,?,?,NOW(),?,?,?, 'active')");
        $st->execute([mb_substr($name,0,150), $phone, $email, $photo, password_hash($password, PASSWORD_DEFAULT), $role]);
        $newId = (int)$pdo->lastInsertId();
        log_activity('create', 'users', $newId, 'Created staff account: ' . $email);
        flash('success', 'Staff account created successfully.');
        redirect('admin/staff.php');
    }
}
admin_header('Create staff account', 'staff');
?>
<div class="row justify-content-center"><div class="col-xl-8"><div class="card border-0 shadow-sm"><div class="card-body p-4 p-lg-5">
<p class="text-muted">Create a secure login for an authorised administrator, manager or support team member.</p>
<?php foreach ($errors as $error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endforeach; ?>
<form id="staffCreateAccountForm" method="post" enctype="multipart/form-data" autocomplete="on"><?= csrf_field() ?><div class="row g-3">
<div class="col-md-6"><label class="form-label">Full name</label><input class="form-control" name="full_name" required minlength="2" value="<?= old('full_name') ?>"></div>
<div class="col-md-6"><label class="form-label">Phone number</label><input class="form-control" name="phone" required value="<?= old('phone') ?>"></div>
<div class="col-md-6"><label class="form-label">Email address</label><input class="form-control" type="email" name="email" autocomplete="email" required value="<?= old('email') ?>"></div>
<div class="col-md-6"><label class="form-label">Profile picture (optional)</label><input class="form-control" type="file" name="profile_image" accept="image/jpeg,image/png,image/webp,image/gif"><div class="form-text">JPG, PNG, WEBP or GIF.</div></div>
<div class="col-md-6"><label class="form-label">Staff role</label><select class="form-select" name="role"><option value="manager">Manager</option><option value="support">Support</option><option value="admin">Administrator</option></select></div>
<div class="col-12"><label class="form-label">Temporary password</label><input class="form-control" type="password" name="password" required minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}" title="At least 8 characters with uppercase, lowercase, a number and a symbol" autocomplete="new-password"><div class="form-text">Use 8+ characters with an uppercase letter, a lowercase letter, a number and a symbol (e.g. @ # $ !). Share it securely and ask the staff member to change it after signing in.</div></div>
<div class="col-12 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Create staff account</button><a class="btn btn-outline-secondary" href="<?= admin_url('staff.php') ?>">Cancel</a></div>
</div></form></div></div></div></div>
<?php admin_footer(); ?>
