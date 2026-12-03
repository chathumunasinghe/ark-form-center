<?php
/**
 * Create an administrator / manager / support account from the command line.
 * No default accounts are shipped with the database - use this (or phpMyAdmin) to create your own.
 *
 *   php tools/create-admin.php "Full Name" you@example.com 03xx-xxxxxxx "StrongPass123" admin
 *   (role = admin | manager | support, default admin)
 *
 * Customers register themselves on the website. This script refuses to run from a web browser.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/config.php';
[$self, $name, $email, $phone, $pass, $role] = array_pad($argv, 6, null);
$role = $role ?: 'admin';
if (!$name || !$email || !$phone || !$pass) { fwrite(STDERR, "Usage: php tools/create-admin.php \"Full Name\" email phone \"Password\" [admin|manager|support]\n"); exit(1); }
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { fwrite(STDERR, "Invalid email address.\n"); exit(1); }
if (!in_array($role, ['admin', 'manager', 'support'], true)) { fwrite(STDERR, "Role must be admin, manager or support.\n"); exit(1); }
if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) { fwrite(STDERR, "Password needs 8+ characters with letters and numbers.\n"); exit(1); }
$pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$c = $pdo->prepare('SELECT 1 FROM users WHERE email=?'); $c->execute([strtolower($email)]);
if ($c->fetch()) { fwrite(STDERR, "An account with that email already exists.\n"); exit(1); }
$pdo->prepare('INSERT INTO users (full_name,phone,email,email_verified_at,password_hash,role) VALUES (?,?,?,NOW(),?,?)')->execute([$name, $phone, strtolower($email), password_hash($pass, PASSWORD_DEFAULT), $role]);
echo "Created $role account for " . strtolower($email) . "\nLogin at /admin/login.php\n";
