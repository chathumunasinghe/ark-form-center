<?php
// Lightweight fallbacks for XAMPP/PHP builds where mbstring is not enabled.
if (!function_exists('mb_strlen')) { function mb_strlen($value, $encoding = null) { return strlen((string)$value); } }
if (!function_exists('mb_substr')) { function mb_substr($value, $start, $length = null, $encoding = null) { return $length === null ? substr((string)$value, $start) : substr((string)$value, $start, $length); } }
if (!function_exists('mb_strimwidth')) { function mb_strimwidth($value, $start, $width, $trimmarker = '', $encoding = null) { $v = substr((string)$value, $start, $width); return strlen((string)$value) > $width ? $v . $trimmarker : $v; } }
if (!function_exists('mb_strtolower')) { function mb_strtolower($value, $encoding = null) { return strtolower((string)$value); } }
require_once __DIR__ . '/mailer.php';
/* =================== Output / URL helpers =================== */
function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return BASE_PATH . '/' . ltrim($path, '/'); }
function asset(string $path): string { return url('assets/' . ltrim($path, '/')); }
/** Website logo: the one uploaded in Admin > Settings, otherwise the bundled default. $variant 'full' = wide logo with tagline. */
function site_logo(string $variant = 'compact'): string {
    $custom = setting('site_logo');
    if ($custom !== '' && strpos($custom, 'uploads/') === 0 && is_file(ROOT_DIR . '/' . $custom)) return url($custom);
    return asset($variant === 'full' ? 'img/site/logo-full.png' : 'img/site/logo.png');
}
function img(?string $path, string $fallback = 'assets/img/site/placeholder.svg'): string {
    if ($path && is_file(ROOT_DIR . '/' . $path)) return url($path);
    return url($fallback);
}
function redirect(string $to): never { header('Location: ' . (preg_match('#^https?://#', $to) ? $to : url($to))); exit; }
function money($v, bool $blank = false): string {
    if ($v === null || $v === '') return $blank ? '' : 'Enquire for price';
    return setting('currency_symbol', 'PKR') . ' ' . number_format((float)$v, 0);
}
function money2($v): string { return setting('currency_symbol', 'PKR') . ' ' . number_format((float)$v, 2); }
function dt(?string $d, string $f = 'd M Y, h:i A'): string { return $d ? date($f, strtotime($d)) : '-'; }
/** Visitor timestamps are stored in Pakistan Standard Time; show the admin a Sri Lanka local-time view. */
function visitor_dt(?string $d, string $f = 'd M Y, h:i A'): string { return $d ? date($f, strtotime($d . ' +30 minutes')) : '-'; }
function slugify(string $s): string {
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-'));
    return $s !== '' ? $s : 'item-' . bin2hex(random_bytes(3));
}
function unique_slug(string $table, string $base, ?int $ignoreId = null, string $col = 'slug'): string {
    global $pdo; $slug = slugify($base); $i = 1; $try = $slug;
    while (true) {
        $st = $pdo->prepare("SELECT id FROM `$table` WHERE `$col`=?" . ($ignoreId ? ' AND id<>?' : ''));
        $st->execute($ignoreId ? [$try, $ignoreId] : [$try]);
        if (!$st->fetch()) return $try;
        $try = $slug . '-' . (++$i);
    }
}
function nl2p(?string $t): string { return '<p>' . nl2br(e($t)) . '</p>'; }

/* =================== Settings =================== */
function settings_all(): array {
    global $pdo; static $c = null;
    if ($c === null) { $c = []; foreach ($pdo->query('SELECT setting_key, setting_value FROM settings') as $r) $c[$r['setting_key']] = (string)$r['setting_value']; }
    return $c;
}
function setting(string $k, string $d = ''): string { $s = settings_all(); return (isset($s[$k]) && $s[$k] !== '') ? $s[$k] : $d; }
function save_setting(string $k, string $v): void {
    global $pdo;
    $pdo->prepare('INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)')->execute([$k, $v]);
}
function contact_or_tbc(string $key, string $label = 'To be confirmed'): string { $v = setting($key); return $v !== '' ? e($v) : '<span class="tbc">' . e($label) . '</span>'; }

/* =================== Flash / CSRF / Validation =================== */
function flash(string $type, ?string $msg = null) {
    if ($msg !== null) { $_SESSION['_flash'][] = [$type, $msg]; return null; }
    $f = $_SESSION['_flash'] ?? []; unset($_SESSION['_flash']); return $f;
}
function csrf_token(): string { if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32)); return $_SESSION['_csrf']; }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($t) || !hash_equals($_SESSION['_csrf'] ?? '', $t)) { http_response_code(419); exit('Session expired. Please go back, refresh the page and try again.'); }
}
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function post(string $k, string $d = ''): string { return trim((string)($_POST[$k] ?? $d)); }
function old(string $k, string $d = ''): string { return e($_POST[$k] ?? $d); }
function valid_phone(string $p): bool { return (bool)preg_match('/^[0-9+\-\s()]{7,20}$/', $p); }
function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }

/* =================== Auth =================== */
function current_user(): ?array {
    global $pdo; static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $st = $pdo->prepare("SELECT id,full_name,phone,email,role,status,profile_image,active_session_hash,active_session_expires_at FROM users WHERE id=? AND status='active'");
            $st->execute([$_SESSION['uid']]); $u = $st->fetch() ?: null;
            if (!$u || empty($_SESSION['active_session_token']) || empty($u['active_session_hash']) || !hash_equals((string)$u['active_session_hash'], hash('sha256', (string)$_SESSION['active_session_token'])) || (empty($u['active_session_expires_at']) || strtotime((string)$u['active_session_expires_at']) <= time())) { unset($_SESSION['uid'], $_SESSION['active_session_token']); $u = null; }
        }
    }
    return $u;
}
function is_logged_in(): bool { return current_user() !== null; }
function is_staff(): bool { $u = current_user(); return $u && in_array($u['role'], ['admin', 'manager', 'support'], true); }
function require_login(): void { if (!is_logged_in() || current_user()['role'] !== 'customer') { $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? ''; flash('warning', 'Please log in to continue.'); redirect('login.php'); } }
function login_user(array $u): void {
    global $pdo; session_regenerate_id(true); $_SESSION['uid'] = (int)$u['id'];
    // Only one login is permitted until the account session is logged out or expires (12 hours).
    $token = bin2hex(random_bytes(32)); $_SESSION['active_session_token'] = $token;
    $pdo->prepare('UPDATE users SET last_login_at=NOW(), active_session_hash=?, active_session_expires_at=DATE_ADD(NOW(), INTERVAL 12 HOUR) WHERE id=?')->execute([hash('sha256', $token), $u['id']]);
}

/** Seconds the visitor must still wait: every 3 wrong passwords in a row lock the account/IP for 1 minute. */
function login_lock_seconds(string $ident): int {
    global $pdo;
    $ident = strtolower($ident); $ip = client_ip();
    $st = $pdo->prepare("SELECT COUNT(*) AS n, TIMESTAMPDIFF(SECOND, MAX(created_at), NOW()) AS age FROM login_attempts
        WHERE identifier=? AND ip_address=? AND success=0 AND created_at > (NOW() - INTERVAL 30 MINUTE)
        AND created_at > COALESCE((SELECT MAX(created_at) FROM login_attempts WHERE identifier=? AND ip_address=? AND success=1), '1970-01-01 00:00:00')");
    $st->execute([$ident, $ip, $ident, $ip]); $r = $st->fetch();
    $n = (int)($r['n'] ?? 0); $age = (int)($r['age'] ?? 9999);
    if ($n > 0 && $n % 3 === 0 && $age < 60) return 60 - $age;
    return 0;
}
function too_many_attempts(string $ident): bool { return login_lock_seconds($ident) > 0; }
function record_attempt(string $ident, bool $ok): void {
    global $pdo; $pdo->prepare('INSERT INTO login_attempts (identifier,ip_address,success) VALUES (?,?,?)')->execute([strtolower($ident), client_ip(), $ok ? 1 : 0]);
}
/** Remember in the session how long this visitor still has to wait (used for the live countdown card). */
function login_lock_arm(string $ident): void {
    $w = login_lock_seconds($ident);
    if ($w > 0) $_SESSION['login_lock_until'] = time() + $w;
}
function login_lock_remaining(): int { return max(0, (int)($_SESSION['login_lock_until'] ?? 0) - time()); }
/** Card with a live seconds countdown. It also disables the sign-in button until the time is over. */
function login_lock_card(): string {
    $left = login_lock_remaining(); if ($left <= 0) return '';
    $total = 60; $left = min($left, $total);
    $h = '<div class="lock-card" role="alert" aria-live="polite" data-total="' . $total . '" data-left="' . $left . '">'
       . '<div class="lock-ring"><svg viewBox="0 0 60 60" aria-hidden="true"><circle class="lock-ring-bg" cx="30" cy="30" r="26"/><circle class="lock-ring-fg" cx="30" cy="30" r="26"/></svg><span class="lock-num">' . $left . '</span></div>'
       . '<div class="lock-text"><strong class="lock-title">Too many wrong passwords</strong><p class="lock-msg">Please wait <b class="lock-sec">' . $left . '</b> seconds, then try again.</p></div></div>';
    $h .= '<script>document.addEventListener("DOMContentLoaded",function(){var c=document.querySelector(".lock-card");if(!c||c.dataset.on)return;c.dataset.on="1";var total=+c.dataset.total,left=+c.dataset.left;var num=c.querySelector(".lock-num"),sec=c.querySelector(".lock-sec"),ring=c.querySelector(".lock-ring-fg");var f=document.querySelector("#customerLoginForm,#staffLoginForm");var btn=f&&f.querySelector("button.btn-primary:not([data-toggle-pass])");var label=btn?btn.innerHTML:"";function paint(){num.textContent=left;sec.textContent=left;ring.style.strokeDashoffset=(163.4*(1-left/total)).toFixed(1);if(btn){btn.disabled=left>0;if(left>0)btn.innerHTML=\'<i class="bi bi-hourglass-split"></i> Wait \'+left+\'s\';}}paint();var t=setInterval(function(){left--;if(left<=0){clearInterval(t);left=0;c.classList.add("is-done");c.querySelector(".lock-title").textContent="You can try again now";c.querySelector(".lock-msg").textContent="Type your password carefully and sign in.";num.textContent="0";ring.style.strokeDashoffset="163.4";if(btn){btn.disabled=false;btn.innerHTML=label;}var p=f&&f.querySelector("input[type=password]");if(p)try{p.focus();}catch(e){}return;}paint();},1000);});</script>';
    return $h;
}
function attempt_login(string $email, string $pass, array $roles): ?array {
    global $pdo;
    if (($wait = login_lock_seconds($email)) > 0) { $_SESSION['login_lock_until'] = time() + $wait; return null; }
    $in = implode(',', array_fill(0, count($roles), '?'));
    $st = $pdo->prepare("SELECT * FROM users WHERE email=? AND role IN ($in) AND status='active'");
    $st->execute(array_merge([$email], $roles)); $u = $st->fetch();
    if ($u && password_verify($pass, $u['password_hash'])) {
        if (!empty($u['active_session_hash']) && !empty($u['active_session_expires_at']) && strtotime((string)$u['active_session_expires_at']) > time()) {
            flash('danger', 'This account is already signed in on another device. Please log out there before signing in here.'); record_attempt($email, false); login_lock_arm($email); return null;
        }
        record_attempt($email, true); unset($_SESSION['login_lock_until']); return $u;
    }
    record_attempt($email, false); login_lock_arm($email); return null;
}
function strong_password(string $p): ?string {
    if (strlen($p) < 8) return 'Password must be at least 8 characters.';
    if (!preg_match('/[A-Z]/', $p)) return 'Password must include at least one uppercase letter.';
    if (!preg_match('/[a-z]/', $p)) return 'Password must include at least one lowercase letter.';
    if (!preg_match('/[0-9]/', $p)) return 'Password must include at least one number.';
    if (!preg_match('/[^A-Za-z0-9]/', $p)) return 'Password must include at least one symbol (for example @ # $ !).';
    return null;
}

/** Send an OTP through the local Node.js mail service. SMTP credentials stay in its .env file. */
function ark_send_otp_via_node(string $email, string $otp, string $name = 'Customer', string $purpose = 'verification'): bool {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    $endpoint = defined('OTP_NODE_URL') ? rtrim(OTP_NODE_URL, '/') : 'http://127.0.0.1:3030';
    $secret = defined('OTP_NODE_SECRET') ? OTP_NODE_SECRET : '';
    if ($secret === '') { error_log('ARK OTP: OTP_NODE_SECRET is not configured.'); return false; }
    $payload = json_encode(['to' => $email, 'otp' => $otp, 'name' => $name, 'purpose' => $purpose], JSON_UNESCAPED_UNICODE);
    if ($payload === false) return false;
    $opts = ['http' => ['method' => 'POST', 'header' => "Content-Type: application/json\r\nX-ARK-OTP-SECRET: {$secret}\r\n", 'content' => $payload, 'timeout' => 12, 'ignore_errors' => true]];
    $ctx = stream_context_create($opts);
    $response = @file_get_contents($endpoint . '/send-otp', false, $ctx);
    if ($response === false) { error_log('ARK OTP: Node.js mail service is unavailable at ' . $endpoint); return false; }
    $status = 0;
    foreach (($http_response_header ?? []) as $header) if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $m)) $status = (int)$m[1];
    $data = json_decode($response, true);
    if ($status !== 200 || !is_array($data) || empty($data['success'])) {
        error_log('ARK OTP: Node.js delivery failed. HTTP ' . $status . ' ' . substr($response, 0, 300));
        return false;
    }
    return true;
}

/** Start a password + email OTP login challenge. Only the hashed OTP is stored. */
function start_email_otp(array $u): bool {
    global $pdo;
    $email = strtolower((string)$u['email']);
    $recent = $pdo->prepare("SELECT COUNT(*) FROM email_login_otps WHERE user_id=? AND created_at > (NOW() - INTERVAL 10 MINUTE)");
    $recent->execute([(int)$u['id']]);
    if ((int)$recent->fetchColumn() >= 3) return false;
    $pdo->prepare('UPDATE email_login_otps SET used_at=NOW() WHERE user_id=? AND used_at IS NULL')->execute([(int)$u['id']]);
    $otp = (string)random_int(100000, 999999);
    $hash = password_hash($otp, PASSWORD_DEFAULT);
    $pdo->prepare('INSERT INTO email_login_otps (user_id,otp_hash,expires_at,ip_address) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 2 MINUTE),?)')->execute([(int)$u['id'],$hash,client_ip()]);
    // OTP delivery is handled by the dedicated Node.js/Nodemailer service.
    if (!ark_send_otp_via_node($email, $otp, (string)($u['full_name'] ?? 'Customer'))) {
        $pdo->prepare('UPDATE email_login_otps SET used_at=NOW() WHERE user_id=? AND used_at IS NULL')->execute([(int)$u['id']]);
        return false;
    }
    $_SESSION['otp_pending_user'] = (int)$u['id'];
    $_SESSION['otp_pending_role'] = (string)$u['role'];
    $_SESSION['otp_pending_at'] = time();
    return true;
}

/* =================== Logging / notifications =================== */
function log_activity(string $action, ?string $entity = null, ?int $id = null, ?string $details = null): void {
    global $pdo; $u = current_user();
    $pdo->prepare('INSERT INTO activity_logs (user_id,action,entity,entity_id,details,ip_address) VALUES (?,?,?,?,?,?)')
        ->execute([$u['id'] ?? null, $action, $entity, $id, $details ? mb_substr($details, 0, 500) : null, client_ip()]);
}
function notify_admin(string $type, string $title, ?string $msg = null, ?string $link = null): void {
    global $pdo;
    $pdo->prepare('INSERT INTO notifications (type,title,message,link) VALUES (?,?,?,?)')->execute([$type, $title, $msg, $link]);
    $to = setting('notify_email', '');
    if ($to !== '' && filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $safeTitle = e($title); $safeMsg = nl2br(e((string)$msg));
        $html = '<div style="font-family:Arial,sans-serif;max-width:620px;margin:auto;padding:24px;border:1px solid #e5eaf2;border-radius:16px;color:#17233f"><h2 style="color:#0b2565">ARK Form Center</h2><p style="font-size:18px;font-weight:700">'.$safeTitle.'</p><div style="padding:16px;background:#f4f7fc;border-radius:10px">'.$safeMsg.'</div><p style="color:#64748b;font-size:13px">A new notification was received from your website. Sign in to the admin dashboard to review it.</p></div>';
        if (function_exists('ark_send_mail')) { ark_send_mail($to, '[' . setting('business_name', 'ARK Form Center') . '] ' . $title, $html); }
    }
}

/* =================== Uploads =================== */
function upload_image(string $field, string $dir, ?string $old = null, ?int $index = null): ?string {
    if ($index === null) { $f = $_FILES[$field] ?? null; }
    else { $f = isset($_FILES[$field]['name'][$index]) ? ['name' => $_FILES[$field]['name'][$index], 'tmp_name' => $_FILES[$field]['tmp_name'][$index], 'error' => $_FILES[$field]['error'][$index], 'size' => $_FILES[$field]['size'][$index]] : null; }
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return $old;
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed (code ' . $f['error'] . ').');
    if ($f['size'] > MAX_UPLOAD_MB * 1048576) throw new RuntimeException('Image is larger than ' . MAX_UPLOAD_MB . ' MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$mime] ?? null;
    if (!$ext) throw new RuntimeException('Only JPG, PNG, WEBP or GIF images are allowed.');
    $dir = preg_replace('/[^a-z]/', '', $dir);
    $name = bin2hex(random_bytes(10)) . '.' . $ext; $rel = "uploads/$dir/$name";
    if (!is_dir(ROOT_DIR . "/uploads/$dir")) mkdir(ROOT_DIR . "/uploads/$dir", 0775, true);
    if (!move_uploaded_file($f['tmp_name'], ROOT_DIR . '/' . $rel)) throw new RuntimeException('Could not save the uploaded image.');
    delete_upload($old); return $rel;
}
function delete_upload(?string $rel): void { if ($rel && strpos($rel, 'uploads/') === 0 && is_file(ROOT_DIR . '/' . $rel)) @unlink(ROOT_DIR . '/' . $rel); }

/* =================== Pagination =================== */
function paginate(int $total, int $per, int $page): array {
    $pages = max(1, (int)ceil($total / $per)); $page = min(max(1, $page), $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $per, 'per' => $per, 'total' => $total];
}
function pager(array $p, string $param = 'page'): string {
    if ($p['pages'] <= 1) return '';
    $q = $_GET; $h = '<nav aria-label="Pagination"><ul class="pagination justify-content-center flex-wrap">';
    for ($i = 1; $i <= $p['pages']; $i++) { $q[$param] = $i; $h .= '<li class="page-item' . ($i === $p['page'] ? ' active' : '') . '"><a class="page-link" href="?' . e(http_build_query($q)) . '">' . $i . '</a></li>'; }
    return $h . '</ul></nav>';
}

/* =================== Status labels =================== */
const ORDER_STATUS = ['pending' => ['Pending', 'warning'], 'confirmed' => ['Confirmed', 'info'], 'processing' => ['Processing', 'primary'], 'ready_dispatched' => ['Ready / Dispatched', 'indigo'], 'completed' => ['Completed', 'success'], 'cancelled' => ['Cancelled', 'danger']];
const ENQ_STATUS = ['pending_approval' => ['Pending approval', 'warning'], 'approved' => ['Approved', 'success'], 'rejected' => ['Rejected', 'danger'], 'new' => ['New', 'danger'], 'in_progress' => ['In Progress', 'warning'], 'responded' => ['Responded', 'info'], 'closed' => ['Closed', 'secondary']];
const ENQ_TYPES = ['product_information' => 'Product Information', 'package_bulk_order' => 'Package / Bulk Order', 'pricing' => 'Pricing', 'delivery' => 'Delivery', 'complaint' => 'Complaint', 'other' => 'Other'];
function badge(string $key, array $map): string { $m = $map[$key] ?? [ucfirst($key), 'secondary']; return '<span class="badge text-bg-' . $m[1] . ' status-badge">' . e($m[0]) . '</span>'; }

/* =================== Catalogue helpers =================== */
function effective_price(array $p): ?float { $v = $p['sale_price'] ?? null; if ($v === null || $v === '' || (float)$v <= 0) $v = $p['price'] ?? null; return ($v === null || $v === '') ? null : (float)$v; }
function product_cover(int $id): ?string { global $pdo; $s = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id=? ORDER BY display_order,id LIMIT 1'); $s->execute([$id]); return $s->fetchColumn() ?: null; }
function avail_badge(string $a): string {
    return ['in_stock' => '<span class="avail in">In Stock</span>', 'out_of_stock' => '<span class="avail out">Out of Stock</span>', 'enquire' => '<span class="avail enq">Enquire for Price</span>'][$a] ?? '';
}
function offer_is_live(array $o): bool {
    $now = time();
    return $o['status'] === 'active' && (!$o['starts_at'] || strtotime($o['starts_at']) <= $now) && (!$o['expires_at'] || strtotime($o['expires_at']) >= $now);
}
function stars(float $r): string { $h = ''; for ($i = 1; $i <= 5; $i++) $h .= '<i class="bi bi-star' . ($r >= $i ? '-fill' : ($r >= $i - .5 ? '-half' : '')) . '"></i>'; return '<span class="stars">' . $h . '</span>'; }
function wishlist_ids(): array {
    global $pdo; static $ids = null; $u = current_user(); if (!$u) return [];
    if ($ids === null) { $s = $pdo->prepare('SELECT product_id FROM wishlists WHERE user_id=?'); $s->execute([$u['id']]); $ids = array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN)); }
    return $ids;
}
function json_out(array $d, int $code = 200): never { http_response_code($code); header('Content-Type: application/json'); echo json_encode($d); exit; }

/** Hero/section titles: text inside {braces} becomes an orange accent. */
function accent_title(?string $t): string { return preg_replace('/\{(.+?)\}/u', '<span class="accent">$1</span>', e($t)); }

function page_hero(string $title, array $crumbs = [], string $sub = ''): void {
    echo '<section class="page-hero"><div class="container"><nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="' . url('index.php') . '">Home</a></li>';
    foreach ($crumbs as $label => $link) echo '<li class="breadcrumb-item"><a href="' . e(url($link)) . '">' . e($label) . '</a></li>';
    echo '<li class="breadcrumb-item active" aria-current="page">' . e($title) . '</li></ol></nav><h1>' . e($title) . '</h1>' . ($sub ? '<p>' . e($sub) . '</p>' : '') . '</div></section>';
}
/** Save a contact / quotation enquiry. Returns error string or null. */
function save_enquiry(): ?string {
    global $pdo;
    $name = post('full_name'); $phone = post('phone'); $email = post('email'); $type = post('enquiry_type', 'other'); $subject = post('subject'); $msg = post('message');
    if (mb_strlen($name) < 2) return 'Please enter your full name.';
    if (!valid_phone($phone)) return 'Please enter a valid phone number.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Please enter a valid email address or leave it empty.';
    if (!isset(ENQ_TYPES[$type])) $type = 'other';
    if (mb_strlen($msg) < 5) return 'Please write a short message (at least 5 characters).';
    if (mb_strlen($msg) > 3000) return 'Message is too long.';
    $pid = (int)post('product_id') ?: null; $kid = (int)post('package_id') ?: null;
    if ($pid) { $c = $pdo->prepare('SELECT 1 FROM products WHERE id=?'); $c->execute([$pid]); if (!$c->fetch()) $pid = null; }
    if ($kid) { $c = $pdo->prepare('SELECT 1 FROM packages WHERE id=?'); $c->execute([$kid]); if (!$c->fetch()) $kid = null; }
    $u = current_user();
    $pdo->prepare('INSERT INTO enquiries (user_id,product_id,package_id,full_name,phone,email,enquiry_type,subject,message,is_quotation) VALUES (?,?,?,?,?,?,?,?,?,?)')
        ->execute([$u['id'] ?? null, $pid, $kid, mb_substr($name, 0, 150), $phone, $email ?: null, $type, mb_substr($subject, 0, 200) ?: null, $msg, ($pid || $kid || post('is_quotation') === '1' || $type === 'package_bulk_order') ? 1 : 0]);
    notify_admin('enquiry', ($type === 'complaint' ? 'New customer complaint' : ($pid || $kid ? 'New quotation request' : 'New customer message')) . ' from ' . $name, 'Type: ' . ENQ_TYPES[$type] . "\nPhone: " . $phone . ($email ? "\nEmail: " . $email : '') . "\nSubject: " . $subject . "\nMessage: " . $msg, 'enquiries.php');
    return null;
}

/* =================== Pakistan Standard Time & opening hours =================== */
function logout_url(): string { return url('logout.php?t=' . csrf_token()); }
function hours_list(): array {
    $rows = [];
    foreach (preg_split('/\R/', setting('opening_hours')) as $line) {
        if (!str_contains($line, ':')) continue; [$d, $h] = array_map('trim', explode(':', $line, 2)); if ($d === '') continue;
        $rows[] = ['day' => $d, 'hours' => $h, 'closed' => stripos($h, 'closed') !== false];
    }
    return $rows;
}
function hours_table(bool $dark = false): string {
    // Show admin-entered hours on public pages whenever a schedule exists.
    // The admin settings page remains the single place to edit this schedule.
    $rows = hours_list(); if (!$rows) return '';
    $today = date('l'); $h = '<table class="hours-table' . ($dark ? ' dark' : '') . '">';
    foreach ($rows as $r) $h .= '<tr class="' . (strcasecmp($r['day'], $today) === 0 ? 'today' : '') . ($r['closed'] ? ' closed' : '') . '"><th>' . e(substr($r['day'], 0, 3)) . '<span class="d-none d-md-inline">' . e(substr($r['day'], 3)) . '</span></th><td>' . e($r['hours']) . '</td></tr>';
    return $h . '</table><div class="hours-note"><i class="bi bi-clock-history"></i> All times in Pakistan Standard Time (PKT)</div>';
}
function wa_digits(): string { return preg_replace('/\D+/', '', setting('business_whatsapp')); }
function tel_link(): string { return 'tel:' . preg_replace('/[^0-9+]/', '', setting('business_phone')); }

/* =================== Savings helper (amount + percentage) =================== */
function saving_info($normal, $price): array {
    if ($normal === null || $price === null || (float)$normal <= 0 || (float)$price >= (float)$normal) return [0.0, 0];
    $amt = (float)$normal - (float)$price; return [$amt, (int)round($amt / (float)$normal * 100)];
}
function offer_badge_text(array $o): string { return $o['discount_type'] === 'percentage' ? rtrim(rtrim((string)$o['discount_value'], '0'), '.') . '% OFF' : money($o['discount_value']) . ' OFF'; }
