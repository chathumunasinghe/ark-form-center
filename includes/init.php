<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_name('ARKSESSID');
    session_start();
}
date_default_timezone_set('Asia/Karachi');
if (APP_DEBUG) { ini_set('display_errors', '1'); error_reporting(E_ALL); } else { ini_set('display_errors', '0'); }
if (!APP_DEBUG) { set_exception_handler(function (Throwable $e) {
    error_log('ARK uncaught error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) { http_response_code(500); header('Content-Type: text/html; charset=utf-8'); }
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Something went wrong</title></head><body style="font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;background:#f4f7fd;color:#0e1b3d"><main style="max-width:480px;padding:32px;text-align:center"><h1 style="margin:0 0 8px">Something went wrong</h1><p>Sorry, we could not complete that request. Please go back and try again, or contact us if the problem continues.</p><p><a href="' . (defined('BASE_PATH') ? BASE_PATH : '') . '/" style="color:#1a56db;font-weight:700">Back to home</a></p></main></body></html>';
    exit;
}); }

/* ---------- Base URL (works in /htdocs/ark-form-center or at domain root) ---------- */
$__root = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
$__doc  = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$__base = ($__doc !== '' && strpos($__root, $__doc) === 0) ? substr($__root, strlen($__doc)) : '';
define('BASE_PATH', rtrim($__base, '/'));
define('ROOT_DIR', $__root);

/* ---------- Database (PDO / MySQL) ---------- */
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    http_response_code(500);
    exit('<h2 style="font-family:sans-serif">Database connection failed</h2><p style="font-family:sans-serif">Start MySQL, import <b>sql/database.sql</b>, and check <b>config/config.php</b>.' . (APP_DEBUG ? '<br><small>' . htmlspecialchars($ex->getMessage()) . '</small>' : '') . '</p>');
}

try { $pdo->exec("SET time_zone = '+05:00'"); } catch (Throwable $e) { /* Pakistan Standard Time (UTC+5) */ }

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/safepay.php';
require_once __DIR__ . '/ui.php';

// Pakistan education-stage labels: update existing records in-place so current
// product/package links remain attached and no manual SQL import is required.
try {
    $pakLevels = [
        ['Playgroup & Nursery', 'Early years · Playgroup, Nursery, Kindergarten', 'Colourful, easy-to-hold stationery and activity supplies for early learners.', 'preschool'],
        ['Primary School (Classes 1-5)', 'Primary · Classes 1 to 5', 'Exercise books, pencils, colours and everyday school essentials for primary classes.', 'primary-school'],
        ['Middle School (Classes 6-8)', 'Middle · Classes 6 to 8', 'Notebooks, geometry sets, pens and study supplies for middle school learners.', 'secondary-school'],
        ['Matric / O-Level (Classes 9-10)', 'Secondary · Matric / O-Level', 'Revision stationery, calculators, files and exam essentials for Matric and O-Level students.', 'o-level'],
        ['Intermediate / A-Level (Classes 11-12)', 'Higher secondary · FA, FSc, ICS, ICom / A-Level', 'Lecture notes, practical files, calculators and exam supplies for college-level students.', 'a-level'],
        ['College & Diploma Students', 'College · Diploma and professional courses', 'Stationery and organisation essentials for college, diploma and professional studies.', 'college'],
        ['University Students', 'University · Undergraduate', 'Notebooks, presentation materials, printing and study essentials for university life.', 'university'],
        ['Postgraduate Students', 'Postgraduate · Masters, MPhil, PhD', 'Research, thesis, presentation and office supplies for postgraduate study.', 'higher-education'],
    ];
    $levelUpdate = $pdo->prepare('UPDATE education_levels SET name=?, age_hint=?, description=? WHERE slug=?');
    foreach ($pakLevels as $levelRow) $levelUpdate->execute($levelRow);
} catch (Throwable $e) { error_log('Pakistan education-level label update: ' . $e->getMessage()); }

// First-party visitor analytics. A long-lived random cookie recognises the same browser,
// while a 30-minute inactivity window separates visits. No third-party tracker is used.
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS site_analytics (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, visitor_key CHAR(64) NOT NULL, page_path VARCHAR(255) NOT NULL, visit_date DATE NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_analytics_date (visit_date), INDEX idx_analytics_visitor_date (visitor_key, visit_date)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS site_visitors (
        visitor_key CHAR(64) NOT NULL PRIMARY KEY,
        ip_address VARCHAR(45) NOT NULL DEFAULT '',
        user_agent VARCHAR(500) NOT NULL DEFAULT '',
        browser_name VARCHAR(60) NOT NULL DEFAULT 'Unknown',
        device_type VARCHAR(30) NOT NULL DEFAULT 'Unknown',
        first_seen DATETIME NOT NULL,
        last_seen DATETIME NOT NULL,
        last_visit_at DATETIME NOT NULL,
        visit_count INT UNSIGNED NOT NULL DEFAULT 1,
        page_views BIGINT UNSIGNED NOT NULL DEFAULT 0,
        last_page VARCHAR(255) NOT NULL DEFAULT '/',
        user_id BIGINT UNSIGNED NULL,
        INDEX idx_visitors_last_seen (last_seen),
        INDEX idx_visitors_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $requestPath = substr(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', 0, 255);
    $isTrackable = strpos($requestPath, '/admin/') === false
        && strpos($requestPath, '/ajax/') === false
        && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
        && !(preg_match('~/index\.php$~', $requestPath) && empty($_SESSION['ark_welcome_seen']));
    if ($isTrackable) {
        $cookieName = 'ARKVISITOR';
        $token = (string)($_COOKIE[$cookieName] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            $token = bin2hex(random_bytes(32));
            $cookiePath = BASE_PATH !== '' ? BASE_PATH : '/';
            setcookie($cookieName, $token, [
                'expires' => time() + 31536000,
                'path' => $cookiePath,
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            $_COOKIE[$cookieName] = $token;
        }
        $visitorKey = hash('sha256', $token);
        $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);
        $browser = 'Unknown';
        foreach (['Edg/' => 'Microsoft Edge', 'OPR/' => 'Opera', 'Chrome/' => 'Google Chrome', 'Firefox/' => 'Mozilla Firefox', 'Safari/' => 'Safari'] as $needle => $label) {
            if (stripos($ua, $needle) !== false) { $browser = $label; break; }
        }
        $device = preg_match('/tablet|ipad/i', $ua) ? 'Tablet' : (preg_match('/mobile|android|iphone/i', $ua) ? 'Mobile' : 'Desktop');
        $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        $page = $requestPath;
        $userId = !empty($_SESSION['uid']) ? (int)$_SESSION['uid'] : null;
        $findVisitor = $pdo->prepare('SELECT last_visit_at FROM site_visitors WHERE visitor_key=?');
        $findVisitor->execute([$visitorKey]);
        $previousVisit = $findVisitor->fetchColumn();
        $newVisit = !$previousVisit || strtotime((string)$previousVisit) < time() - 1800;
        if ($previousVisit) {
            $updateVisitor = $pdo->prepare('UPDATE site_visitors SET ip_address=?,user_agent=?,browser_name=?,device_type=?,last_seen=NOW(),last_visit_at=IF(?=1,NOW(),last_visit_at),visit_count=visit_count+?,page_views=page_views+1,last_page=?,user_id=? WHERE visitor_key=?');
            $updateVisitor->execute([$ip, $ua, $browser, $device, $newVisit ? 1 : 0, $newVisit ? 1 : 0, $page, $userId, $visitorKey]);
        } else {
            $insertVisitor = $pdo->prepare('INSERT INTO site_visitors (visitor_key,ip_address,user_agent,browser_name,device_type,first_seen,last_seen,last_visit_at,visit_count,page_views,last_page,user_id) VALUES (?,?,?,?,?,NOW(),NOW(),NOW(),1,1,?,?)');
            $insertVisitor->execute([$visitorKey, $ip, $ua, $browser, $device, $page, $userId]);
        }
        $track = $pdo->prepare('INSERT INTO site_analytics (visitor_key,page_path,visit_date) VALUES (?,?,CURDATE())');
        $track->execute([$visitorKey, $page]);
    }
} catch (Throwable $analyticsError) { error_log('ARK analytics: ' . $analyticsError->getMessage()); }
