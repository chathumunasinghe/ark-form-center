<?php
require_once __DIR__ . '/_auth.php';
if (!is_staff() || !can('settings')) { if (!is_staff()) redirect('admin/login.php'); http_response_code(403); admin_header('Access denied', ''); echo '<div class="alert alert-danger">Only administrators can change settings.</div>'; admin_footer(); exit; }
$groups = [
 'business' => ['Business & contact', 'shop', [
   'site_logo' => ['Website logo (header, footer, login pages, admin panel and invoices)', 'logo'], 'business_name' => ['Business name', 'text'], 'tagline' => ['Tagline', 'text'], 'business_city' => ['City / region', 'text'], 'business_address' => ['Shop address', 'textarea'],
   'business_phone' => ['Phone', 'tel'], 'business_whatsapp' => ['WhatsApp number (with country code)', 'tel'], 'business_email' => ['Business email', 'email'], 'opening_hours' => ['Opening days & hours - one line per day as “Day: hours”. Times are in Pakistan Standard Time (PKT).', 'textarea'], 'hours_confirmed' => ['Show these opening hours on the public website', 'check'],
   'map_embed_url' => ['Google Maps embed URL (https://www.google.com/maps…)', 'url'], 'map_link' => ['Google Maps link (opens when visitors tap “Open in Google Maps”)', 'url'], 'facebook_url' => ['Facebook URL', 'url'], 'instagram_url' => ['Instagram URL', 'url'], 'tiktok_url' => ['TikTok URL', 'url'], 'youtube_url' => ['YouTube URL', 'url']]],
 'content' => ['Website content', 'layout-text-window', [
   'hero_title' => ['Fallback banner headline (used when no banners are active)', 'text'], 'hero_subtitle' => ['Fallback banner text', 'textarea'],
   'home_video_title' => ['Home video headline (use | to separate the highlighted phrase)', 'text'], 'home_video_subtitle' => ['Home video description', 'textarea'],
   'home_video_cta_text' => ['Home video primary button text', 'text'], 'home_video_cta_link' => ['Home video primary button link (site path or https URL)', 'text'],
   'home_video_secondary_text' => ['Home video secondary button text', 'text'], 'home_video_secondary_link' => ['Home video secondary button link (site path or https URL)', 'text'],
   'home_video_tag' => ['Home video bottom label', 'text'],
   'about_intro' => ['About Us - introduction', 'textarea'], 'about_mission' => ['About Us - mission (optional)', 'textarea'], 'about_values' => ['About Us - values & service approach (optional)', 'textarea']]],
 'shop' => ['Shop & payments', 'cart-check', [
   'currency_symbol' => ['Currency symbol', 'text'], 'tax_percent' => ['Tax % (0 = no tax)', 'number'], 'delivery_fee' => ['Delivery fee (0 = free)', 'number'], 'free_delivery_above' => ['Free delivery above (0 = off)', 'number'],
   'payment_shop' => ['Allow “Pay at shop”', 'check'], 'payment_cod' => ['Allow “Cash on delivery”', 'check'], 'demo_mode' => ['Show “Demo content” ribbon on website', 'check']]],
 'notify' => ['Notifications', 'bell', ['notify_email' => ['Send new order / enquiry alerts to this email', 'email']]],
];
$errors = [];
if (is_post()) {
    csrf_check(); $vals = [];
    foreach ($groups as [$t, $ic, $fields]) foreach ($fields as $k => [$lb, $type]) {
        if ($type === 'logo') continue;
        if ($type === 'check') { $vals[$k] = isset($_POST[$k]) ? '1' : '0'; continue; }
        $v = trim((string)($_POST[$k] ?? ''));
        if ($type === 'email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) $errors[] = "$lb must be a valid email.";
        if ($type === 'tel' && $v !== '' && !preg_match('/^[0-9+()\s.-]{7,24}$/', $v)) $errors[] = "$lb must be a valid phone number.";
        if (in_array($k, ['home_video_cta_link', 'home_video_secondary_link'], true) && $v !== '' && (!preg_match('#^(https://[^\s]+|/?[A-Za-z0-9_./?=&%\-]+)$#i', $v) || str_contains($v, '..'))) $errors[] = "$lb must be a safe site path or https URL.";
        if ($type === 'url' && $v !== '' && !preg_match('#^https://#i', $v)) $errors[] = "$lb must start with https://";
        if (in_array($k, ['map_embed_url', 'map_link'], true) && $v !== '' && !preg_match('#^https://(www\.)?(google\.com/maps|maps\.google\.com|goo\.gl/maps|maps\.app\.goo\.gl)#i', $v)) $errors[] = $lb . ' must be a Google Maps link.';
        if ($type === 'number' && $v !== '' && (!is_numeric($v) || $v < 0)) $errors[] = "$lb must be zero or more.";
        if ($k === 'tax_percent' && is_numeric($v) && $v > 100) $errors[] = 'Tax cannot exceed 100%.';
        $vals[$k] = $v;
    }
    if ($vals['business_name'] === '') $errors[] = 'Business name is required.';
    $curLogo = (string)(settings_all()['site_logo'] ?? '');
    try { if (!empty($_POST['remove_site_logo'])) { delete_upload($curLogo); $vals['site_logo'] = ''; } else { $vals['site_logo'] = (string)(upload_image('site_logo', 'site', $curLogo !== '' ? $curLogo : null) ?? ''); } }
    catch (RuntimeException $ex) { $errors[] = 'Logo: ' . $ex->getMessage(); }
    if (!$errors) { foreach ($vals as $k => $v) save_setting($k, $v); log_activity('settings', 'settings', null, 'Settings updated'); flash('success', 'Settings saved.'); redirect('admin/settings.php#' . post('tab', 'business')); }
}
$S = settings_all(); $val = fn($k) => e($_POST[$k] ?? ($S[$k] ?? ''));
admin_header('Settings', 'settings');
foreach ($errors as $er) echo '<div class="alert alert-danger py-2">' . e($er) . '</div>';
?>
<form method="post" enctype="multipart/form-data" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="tab" id="tabInput" value="business">
<div class="card-a"><ul class="nav nav-tabs mb-3" role="tablist"><?php $i = 0; foreach ($groups as $key => [$t, $ic]): ?><li class="nav-item"><button type="button" class="nav-link <?= $i++ ? '' : 'active' ?>" data-bs-toggle="tab" data-bs-target="#t-<?= $key ?>" data-tab="<?= $key ?>"><i class="bi bi-<?= $ic ?>"></i> <?= $t ?></button></li><?php endforeach; ?></ul>
<div class="tab-content"><?php $i = 0; foreach ($groups as $key => [$t, $ic, $fields]): ?><div class="tab-pane fade <?= $i++ ? '' : 'show active' ?>" id="t-<?= $key ?>"><div class="row g-3">
<?php foreach ($fields as $k => [$lb, $type]): ?><div class="col-md-<?= in_array($type, ['textarea', 'logo']) ? 12 : 6 ?>">
  <?php if ($type === 'logo'): ?><label class="form-label" for="s_site_logo"><?= e($lb) ?></label><div class="d-flex align-items-center gap-3 flex-wrap"><span class="logo-preview"><img src="<?= e(site_logo('full')) ?>" alt="Current logo"></span><div class="flex-grow-1"><input class="form-control" type="file" id="s_site_logo" name="site_logo" accept="image/png,image/jpeg,image/webp,image/gif"><div class="form-text">PNG, JPG, WEBP or GIF, up to <?= (int)MAX_UPLOAD_MB ?> MB. A wide logo on a transparent or white background works best.</div><?php if (!empty($S['site_logo'])): ?><div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_site_logo" value="1" id="rmLogo"><label class="form-check-label" for="rmLogo">Remove the uploaded logo and use the default one</label></div><?php endif; ?></div></div>
<?php elseif ($type === 'check'): ?><div class="form-check form-switch mt-2"><input class="form-check-input" type="checkbox" role="switch" name="<?= $k ?>" id="s_<?= $k ?>" value="1" <?= (($S[$k] ?? '0') === '1') ? 'checked' : '' ?>><label class="form-check-label" for="s_<?= $k ?>"><?= e($lb) ?></label></div>
  <?php elseif ($type === 'textarea'): ?><label class="form-label" for="s_<?= $k ?>"><?= e($lb) ?></label><textarea class="form-control" id="s_<?= $k ?>" name="<?= $k ?>" rows="3"><?= $val($k) ?></textarea>
  <?php else: ?><label class="form-label" for="s_<?= $k ?>"><?= e($lb) ?></label><input class="form-control" type="<?= $type === 'number' ? 'number' : ($type === 'email' ? 'email' : ($type === 'tel' ? 'tel' : 'text')) ?>" <?= $type === 'number' ? 'step="0.01" min="0"' : '' ?> id="s_<?= $k ?>" name="<?= $k ?>" value="<?= $val($k) ?>"><?php endif; ?></div><?php endforeach; ?>
</div></div><?php endforeach; ?></div>
<?php if (in_array('business_phone', array_keys($groups['business'][2]))): ?><p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle"></i> Contact details, map links and opening hours are displayed on the public Contact page. Enter only business-approved information.</p><?php endif; ?>
<div class="mt-3"><button class="btn btn-primary"><i class="bi bi-check2"></i> Save settings</button></div></div></form>
<script>document.querySelectorAll('[data-tab]').forEach(b=>b.addEventListener('click',()=>document.getElementById('tabInput').value=b.dataset.tab));if(location.hash){const b=document.querySelector('[data-tab="'+location.hash.slice(1)+'"]');b&&bootstrap.Tab.getOrCreateInstance(b).show()}</script>
<?php admin_footer();
