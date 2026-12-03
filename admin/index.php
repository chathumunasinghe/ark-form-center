<?php require_once __DIR__ . '/_auth.php'; redirect(is_staff() ? 'admin/dashboard.php' : 'admin/login.php');
