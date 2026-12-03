<?php
require_once __DIR__ . '/_auth.php'; require_staff(); $u = current_user();
if (is_post()) { csrf_check(); $h = $pdo->prepare('SELECT password_hash FROM users WHERE id=?'); $h->execute([$u['id']]); $new = (string)($_POST['new_password'] ?? '');
    if (!password_verify((string)($_POST['current_password'] ?? ''), $h->fetchColumn())) flash('danger', 'Current password is incorrect.');
    elseif ($m = strong_password($new)) flash('danger', $m); elseif ($new !== (string)($_POST['confirm_password'] ?? '')) flash('danger', 'Passwords do not match.');
    else { $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]); log_activity('password_change', 'users', (int)$u['id']); flash('success', 'Password updated.'); }
    redirect('admin/profile.php'); }
admin_header('Change password', '');
?>
<div class="card-a" style="max-width:480px"><form id="staffChangePasswordForm" method="post" autocomplete="on"><?= csrf_field() ?>
  <div class="mb-3"><label class="form-label">Current password</label><input class="form-control" type="password" name="current_password" required autocomplete="current-password"></div>
  <div class="mb-3"><label class="form-label">New password</label><input class="form-control" type="password" name="new_password" required autocomplete="new-password" minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}" title="At least 8 characters with uppercase, lowercase, a number and a symbol"><div class="form-text">Use 8+ characters with an uppercase letter, a lowercase letter, a number and a symbol (e.g. @ # $ !).</div></div>
  <div class="mb-3"><label class="form-label">Confirm new password</label><input class="form-control" type="password" name="confirm_password" required autocomplete="new-password"></div>
  <button class="btn btn-primary">Update password</button></form></div>
<?php admin_footer();
