<?php
// Password reset is now OTP-based. Keep old bookmarks working by opening the code request page.
header('Location: ' . (rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/reset-password.php'), '/') . '/forgot-password.php'));
exit;
