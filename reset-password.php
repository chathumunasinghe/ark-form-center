<?php
// Password reset is now OTP-based; old reset-link bookmarks return to the code request page.
require_once __DIR__ . '/includes/init.php';
redirect('forgot-password.php');
