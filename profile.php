<?php
require_once __DIR__ . '/includes/init.php'; require_login();
$u = current_user(); $pageTitle = 'My account'; $tab = $_GET['tab'] ?? 'profile';
if (is_post()) {
    csrf_check(); $a = post('action');
    if ($a === 'profile') {
        $name = post('full_name'); $phone = post('phone'); $email = strtolower(post('email'));
        if (mb_strlen($name) < 2 || !valid_phone($phone) || !filter_var($email, FILTER_VALIDATE_EMAIL)) flash('danger', 'Please check your name, phone and email.');
        else { $d = $pdo->prepare('SELECT 1 FROM users WHERE email=? AND id<>?'); $d->execute([$email, $u['id']]);
            if ($d->fetch()) flash('danger', 'That email is already used by another account.'); else { $pdo->prepare('UPDATE users SET full_name=?, phone=?, email=? WHERE id=?')->execute([$name, $phone, $email, $u['id']]); flash('success', 'Profile updated.'); } }
    } elseif ($a === 'password') {
        $h = $pdo->prepare('SELECT password_hash FROM users WHERE id=?'); $h->execute([$u['id']]); $new = (string)($_POST['new_password'] ?? '');
        if (!password_verify((string)($_POST['current_password'] ?? ''), $h->fetchColumn())) flash('danger', 'Current password is incorrect.');
        elseif ($m = strong_password($new)) flash('danger', $m); elseif ($new !== (string)($_POST['confirm_password'] ?? '')) flash('danger', 'New passwords do not match.');
        else { $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]); flash('success', 'Password changed.'); }
        $tab = 'security';
    } elseif ($a === 'appearance') {
        $theme = post('theme', 'classic'); $mode = post('mode', 'light');
        if (!in_array($theme, ['classic','ocean','rose','forest'], true)) $theme = 'classic';
        if (!in_array($mode, ['light','dark'], true)) $mode = 'light';
        $_SESSION['ark_theme'] = $theme; $_SESSION['ark_mode'] = $mode;
        flash('success', 'Website appearance preference saved in this browser.');
        $tab = 'appearance';
    } elseif ($a === 'addr_add') {
        if (post('recipient_name') === '' || !valid_phone(post('phone')) || mb_strlen(post('address_line')) < 5) flash('danger', 'Please complete the address form.');
        else { $n = (int)$pdo->query('SELECT COUNT(*) FROM addresses WHERE user_id=' . (int)$u['id'])->fetchColumn();
            $pdo->prepare('INSERT INTO addresses (user_id,label,recipient_name,phone,address_line,city,is_default) VALUES (?,?,?,?,?,?,?)')->execute([$u['id'], post('label', 'Home') ?: 'Home', post('recipient_name'), post('phone'), post('address_line'), post('city', 'Hyderabad') ?: 'Hyderabad', $n === 0 ? 1 : 0]); flash('success', 'Address saved.'); }
        $tab = 'addresses';
    } elseif ($a === 'addr_del') { $pdo->prepare('DELETE FROM addresses WHERE id=? AND user_id=?')->execute([(int)post('id'), $u['id']]); flash('success', 'Address removed.'); $tab = 'addresses';
    } elseif ($a === 'addr_default') { $pdo->prepare('UPDATE addresses SET is_default=0 WHERE user_id=?')->execute([$u['id']]); $pdo->prepare('UPDATE addresses SET is_default=1 WHERE id=? AND user_id=?')->execute([(int)post('id'), $u['id']]); $tab = 'addresses'; }
    header('Location: ' . url('profile.php?tab=' . $tab)); exit;
}
$full = $pdo->prepare('SELECT * FROM users WHERE id=?'); $full->execute([$u['id']]); $full = $full->fetch();
$addr = $pdo->prepare('SELECT * FROM addresses WHERE user_id=? ORDER BY is_default DESC, id DESC'); $addr->execute([$u['id']]); $addr = $addr->fetchAll();
$stats = $pdo->prepare("SELECT COUNT(*) n, COALESCE(SUM(CASE WHEN status<>'cancelled' THEN total_amount END),0) s FROM orders WHERE user_id=?"); $stats->execute([$u['id']]); $stats = $stats->fetch();
require __DIR__ . '/includes/header.php'; page_hero('My account', [], 'Manage your details, addresses and orders.');
?>
<section class="section pt-5"><div class="container"><div class="row g-4">
  <div class="col-lg-3"><div class="panel">
    <div class="text-center mb-3"><div class="profile-initial mx-auto mb-2" aria-label="Profile initial"><?= e(mb_strtoupper(mb_substr(trim($full['full_name']), 0, 1))) ?></div><b><?= e($full['full_name']) ?></b><div class="small text-muted"><?= e($full['email']) ?></div></div>
    <div class="nav flex-column nav-pills gap-1">
      <?php foreach (['profile' => ['person', 'Profile'], 'addresses' => ['geo-alt', 'Address book'], 'security' => ['shield-lock', 'Password'], 'appearance' => ['palette', 'Website theme']] as $k => [$ic, $lb]): ?><a class="nav-link <?= $tab === $k ? 'active' : '' ?>" style="<?= $tab === $k ? 'background:var(--ark-indigo)' : 'color:var(--ark-ink)' ?>" href="?tab=<?= $k ?>"><i class="bi bi-<?= $ic ?> me-2"></i><?= $lb ?></a><?php endforeach; ?>
      <a class="nav-link" style="color:var(--ark-ink)" href="<?= url('my-orders.php') ?>"><i class="bi bi-receipt me-2"></i>My orders</a><a class="nav-link" style="color:var(--ark-ink)" href="<?= url('messages.php') ?>"><i class="bi bi-chat-dots me-2"></i>My messages</a><a class="nav-link" style="color:var(--ark-ink)" href="<?= url('wishlist.php') ?>"><i class="bi bi-heart me-2"></i>Wishlist</a>
    </div>
  </div></div>
  <div class="col-lg-9">
    <div class="row g-3 mb-4"><div class="col-6"><div class="panel py-3"><small class="text-muted">Orders placed</small><div class="h3 mb-0"><?= (int)$stats['n'] ?></div></div></div><div class="col-6"><div class="panel py-3"><small class="text-muted">Total spent</small><div class="h3 mb-0"><?= money($stats['s']) ?></div></div></div></div>
    <?php if ($tab === 'profile'): ?>
    <div class="panel"><h2 class="h5 mb-3">Profile details</h2><form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="profile"><div class="row g-3">
      <div class="col-md-6"><label class="form-label">Full name</label><input class="form-control" name="full_name" required value="<?= e($full['full_name']) ?>"></div>
      <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" required value="<?= e($full['phone']) ?>"></div>
      <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" required value="<?= e($full['email']) ?>"></div>
      <div class="col-12"><button class="btn btn-primary">Save changes</button></div></div></form></div>
    <?php elseif ($tab === 'addresses'): ?>
    <div class="panel mb-4"><h2 class="h5 mb-3">Saved addresses</h2>
      <?php if (!$addr): ?><p class="text-muted">No saved addresses yet.</p><?php endif; ?>
      <div class="row g-3"><?php foreach ($addr as $a): ?><div class="col-md-6"><div class="border rounded-4 p-3 h-100"><div class="d-flex justify-content-between"><b><?= e($a['label']) ?></b><?= $a['is_default'] ? '<span class="badge text-bg-success">Default</span>' : '' ?></div><div><?= e($a['recipient_name']) ?> · <?= e($a['phone']) ?></div><div class="text-muted small"><?= e($a['address_line']) ?>, <?= e($a['city']) ?></div>
        <form method="post" class="d-flex gap-2 mt-2"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><?php if (!$a['is_default']): ?><button name="action" value="addr_default" class="btn btn-sm btn-outline-primary">Make default</button><?php endif; ?><button name="action" value="addr_del" class="btn btn-sm btn-outline-danger" onclick="return confirm('Remove this address?')">Delete</button></form></div></div><?php endforeach; ?></div></div>
    <div class="panel"><h2 class="h5 mb-3">Add an address</h2><form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="addr_add"><div class="row g-3">
      <div class="col-md-4"><label class="form-label">Label</label><input class="form-control" name="label" placeholder="Home / Office"></div>
      <div class="col-md-4"><label class="form-label">Recipient *</label><input class="form-control" name="recipient_name" required value="<?= e($full['full_name']) ?>"></div>
      <div class="col-md-4"><label class="form-label">Phone *</label><input class="form-control" name="phone" required value="<?= e($full['phone']) ?>"></div>
      <div class="col-md-8"><label class="form-label">Address *</label><input class="form-control" name="address_line" required minlength="5"></div>
      <div class="col-md-4"><label class="form-label">City</label><input class="form-control" name="city" value="Hyderabad"></div>
      <div class="col-12"><button class="btn btn-primary">Save address</button></div></div></form></div>
    <?php elseif ($tab === 'appearance'): ?>
    <div class="panel appearance-panel"><h2 class="h5 mb-2">Website appearance</h2><p class="text-muted">Choose light or dark mode and a colour palette. The choice applies across the website in this browser.</p><form method="post" class="row g-3 align-items-end"><?= csrf_field() ?><input type="hidden" name="action" value="appearance"><div class="col-md-6"><label class="form-label" for="arkModeSelect">Website mode</label><select class="form-select" id="arkModeSelect" name="mode"><option value="light">Light mode</option><option value="dark">Dark mode</option></select></div><div class="col-md-6"><label class="form-label" for="arkThemeSelect">Colour theme</label><select class="form-select" id="arkThemeSelect" name="theme"><option value="classic">Classic navy &amp; gold</option><option value="ocean">Ocean blue</option><option value="rose">Rose &amp; berry</option><option value="forest">Forest green</option></select></div><div class="col-md-4"><button class="btn btn-primary w-100">Save theme</button></div></form><div class="theme-swatches mt-4"><span class="swatch classic">Classic</span><span class="swatch ocean">Ocean</span><span class="swatch rose">Rose</span><span class="swatch forest">Forest</span></div></div>
    <?php elseif ($tab === 'security'): ?>
    <div class="panel"><h2 class="h5 mb-3">Change password</h2><form id="changePasswordForm" method="post" class="needs-validation" autocomplete="on" novalidate style="max-width:460px"><?= csrf_field() ?><input type="hidden" name="action" value="password">
      <div class="mb-3"><label class="form-label">Current password</label><input class="form-control" type="password" name="current_password" required autocomplete="current-password"></div>
      <div class="mb-3"><label class="form-label">New password</label><input class="form-control" type="password" name="new_password" required autocomplete="new-password" minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}" title="At least 8 characters with uppercase, lowercase, a number and a symbol"><div class="form-text">Use 8+ characters with an uppercase letter, a lowercase letter, a number and a symbol (e.g. @ # $ !).</div></div>
      <div class="mb-3"><label class="form-label">Confirm new password</label><input class="form-control" type="password" name="confirm_password" required autocomplete="new-password"></div><button class="btn btn-primary">Update password</button></form></div>
    <?php endif; ?>
  </div>
</div></div></section>
<script>document.addEventListener('DOMContentLoaded',function(){var sel=document.getElementById('arkThemeSelect');if(sel){sel.value=localStorage.getItem('ark-site-theme')||'classic';}var mode=document.getElementById('arkModeSelect');if(mode){mode.value=localStorage.getItem('ark-site-mode')||'light';}});</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
