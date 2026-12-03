<?php
require_once __DIR__ . '/_auth.php'; require_once __DIR__ . '/../includes/crud.php';
if (!is_staff() || current_user()['role'] !== 'admin') { if (!is_staff()) redirect('admin/login.php'); http_response_code(403); admin_header('Access denied', ''); echo '<div class="alert alert-danger">Only administrators can manage staff and roles.</div>'; admin_footer(); exit; }
crud_run(['perm' => 'staff', 'table' => 'users', 'title' => 'Staff & Roles', 'singular' => 'staff member', 'label' => 'full_name', 'where' => "role<>'customer'", 'order' => "FIELD(role,'admin','manager','support'), full_name", 'search' => ['full_name', 'email'],
  'columns' => ['profile_image' => 'Photo', 'full_name' => 'Name', 'email' => 'Email', 'phone' => 'Phone', 'role' => 'Role', 'status' => 'Status'],
  'image_dir' => 'staff',
  'before_save' => function (&$d, $id) { if (isset($d['password'])) { $d['password_hash'] = $d['password']; unset($d['password']); } if (!$id) $d['email_verified_at'] = date('Y-m-d H:i:s'); },
  'validate' => function ($d, $id) { global $pdo; $me = current_user();
      $c = $pdo->prepare('SELECT 1 FROM users WHERE email=? AND id<>?'); $c->execute([$d['email'], $id]); if ($c->fetch()) return 'That email is already in use.';
      if (!$id && !valid_phone($d['phone'])) return 'Enter a valid phone number.';
      if ($id) { $admins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin' AND status='active' AND id<>" . (int)$id)->fetchColumn();
          if ($admins === 0 && ($d['role'] !== 'admin' || $d['status'] !== 'active')) return 'There must be at least one active administrator.';
          if ($id == $me['id'] && $d['status'] !== 'active') return 'You cannot deactivate your own account.'; }
      return null; },
  'can_delete' => function ($r) { global $pdo; if ($r['id'] == current_user()['id']) return 'You cannot delete your own account.';
      if ($r['role'] === 'admin' && (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin' AND id<>" . (int)$r['id'])->fetchColumn() === 0) return 'Cannot delete the last administrator.'; return true; },
  'fields' => [
    'full_name' => ['label' => 'Full name', 'required' => true], 'email' => ['label' => 'Email (login)', 'type' => 'email', 'required' => true],
    'phone' => ['label' => 'Phone', 'required' => true],
    'profile_image' => ['label' => 'Profile picture', 'type' => 'image', 'help' => 'Optional JPG, PNG, WEBP or GIF image.'],
    'role' => ['label' => 'Role', 'type' => 'select', 'options' => ['admin' => 'Administrator - full access', 'manager' => 'Manager - catalogue, orders, website content and reports', 'support' => 'Support - enquiries, order support and customer records']],
    'password' => ['label' => 'Password', 'type' => 'password', 'help' => 'Use 8+ characters with an uppercase letter, a lowercase letter, a number and a symbol. Leave blank when editing to keep the current password.'],
    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['active' => 'Active', 'inactive' => 'Inactive']],
  ]]);
