<?php
require_once __DIR__ . '/includes/init.php';
if (!is_post()) redirect('contact.php');
csrf_check();
$backTarget = post('back', 'products.php');
if (!preg_match('#^(?:[a-zA-Z0-9_./?=&%\-]+)$#', $backTarget) || str_starts_with($backTarget, '//') || str_contains($backTarget, '..')) $backTarget = 'products.php';
$backUrl = $backTarget;
// Convert same-site absolute request paths into an app-relative route for post-login redirects.
$backRoute = $backTarget;
if (BASE_PATH !== '' && str_starts_with($backRoute, BASE_PATH . '/')) $backRoute = substr($backRoute, strlen(BASE_PATH) + 1);
elseif (str_starts_with($backRoute, '/')) $backRoute = ltrim($backRoute, '/');
// Product, package and bulk-order quotation intents always require a customer account.
$isQuoteIntent = post('is_quotation') === '1' || (int)post('product_id') > 0 || (int)post('package_id') > 0 || post('enquiry_type') === 'package_bulk_order';
if ($isQuoteIntent) {
    $visitor = current_user();
    if (!$visitor || $visitor['role'] !== 'customer') {
        if ($visitor && in_array($visitor['role'], ['admin','manager','support'], true)) {
            // Do not send a logged-in staff member through customer login (which correctly routes staff to admin).
            flash('warning', 'Quotation requests require a customer account. Please log out of your staff account, then sign in with a customer account.');
            header('Location: ' . (str_starts_with($backUrl, '/') ? $backUrl : url($backUrl))); exit;
        }
        $_SESSION['after_login'] = $backRoute;
        flash('warning', 'Please log in to your customer account before requesting a quote.');
        redirect('login.php');
    }
}
$err = save_enquiry();
if ($err) { flash('danger', $err); $_SESSION['old_enquiry'] = $_POST; }
else { flash('success', 'Thank you! Your request has been received. Our team will contact you soon.'); }
header('Location: ' . (str_starts_with($backUrl, '/') ? $backUrl : url($backUrl))); exit;
