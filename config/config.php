<?php
/**
 * ARK Form Center - configuration
 * Default values match XAMPP / WAMP / MySQL Workbench local installs.
 */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'ark_form_center');
define('DB_USER', 'root');
define('DB_PASS', '');            // XAMPP default is empty. Set your MySQL password here.

define('APP_DEBUG', false); // Keep errors out of public pages; check the PHP error log during development.

// Email OTP is delivered by the local Node.js service. Set the same secret in node-service/.env.
define('OTP_NODE_URL', 'http://127.0.0.1:3030');
define('OTP_NODE_SECRET', '_U0VduP66xUD2vQkisTZb3rZlvsDwIct6lYn-4GizfnxmU6h'); // Must match node-service/.env

// Safepay hosted checkout. Keep private keys server-side; enable only after the business owner supplies credentials.
define('SAFEPAY_ENV', 'sandbox'); // sandbox or production
define('SAFEPAY_PUBLIC_KEY', '');
define('SAFEPAY_SECRET_KEY', '');
define('SAFEPAY_WEBHOOK_SECRET', ''); // Copy from the Safepay Developer Dashboard endpoint settings.
define('SAFEPAY_ENABLED', SAFEPAY_PUBLIC_KEY !== '' && SAFEPAY_SECRET_KEY !== '' && SAFEPAY_WEBHOOK_SECRET !== '');

// General notification email. Reuse the private Node mailer .env when available; never expose credentials to the browser.
$arkMailEnv = [];
$arkMailEnvPath = dirname(__DIR__) . '/node-service/.env';
if (is_file($arkMailEnvPath) && is_readable($arkMailEnvPath)) {
    foreach (file($arkMailEnvPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $arkLine) {
        $arkLine = trim($arkLine); if ($arkLine === '' || $arkLine[0] === '#' || strpos($arkLine, '=') === false) continue;
        [$arkKey, $arkValue] = explode('=', $arkLine, 2); $arkMailEnv[trim($arkKey)] = trim(trim($arkValue), chr(34) . chr(39));
    }
}
define('SMTP_HOST', $arkMailEnv['SMTP_HOST'] ?? 'smtp.gmail.com');
define('SMTP_PORT', (int)($arkMailEnv['SMTP_PORT'] ?? 587));
define('SMTP_USERNAME', $arkMailEnv['SMTP_USER'] ?? '');
define('SMTP_PASSWORD', $arkMailEnv['SMTP_PASS'] ?? '');
define('SMTP_FROM_EMAIL', $arkMailEnv['SMTP_FROM'] ?? ($arkMailEnv['SMTP_USER'] ?? ''));

define('PER_PAGE', 9);            // products per page
define('MAX_UPLOAD_MB', 4);
