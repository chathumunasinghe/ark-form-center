<?php
require_once __DIR__ . '/includes/init.php';
$tok = (string)($_GET['t'] ?? $_POST['_csrf'] ?? '');
if (!is_logged_in()) redirect('index.php');
if (!hash_equals($_SESSION['_csrf'] ?? '', $tok)) { flash('warning', 'Please use the Log out button to sign out.'); redirect('index.php'); }
$wasStaff = is_staff();
$u = current_user(); if ($u && !empty($_SESSION['active_session_token'])) { $pdo->prepare('UPDATE users SET active_session_hash=NULL, active_session_expires_at=NULL WHERE id=? AND active_session_hash=?')->execute([(int)$u['id'], hash('sha256', (string)$_SESSION['active_session_token'])]); }
$_SESSION = []; if (ini_get('session.use_cookies')) { $p = session_get_cookie_params(); setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']); }
session_destroy(); session_start(); session_regenerate_id(true);
flash('success', 'You have been logged out securely.'); redirect($wasStaff ? 'admin/login.php' : 'index.php');
