<?php
require_once __DIR__ . '/includes/init.php';
$pageTitle = 'Contact Us'; $metaDesc = 'Contact ARK Form Center in Hyderabad, Sindh - phone, WhatsApp, email, location and opening hours.'; $err = null;
if (is_post()) {
    csrf_check(); $err = save_enquiry();
    if (!$err) { flash('success', 'Thank you! Your enquiry has been received. We will get back to you soon.'); redirect('contact.php'); }
}
$u = current_user(); $v = fn($k, $d = '') => e($_POST[$k] ?? $d);
require __DIR__ . '/includes/header.php';
page_hero('Contact Us', [], 'Questions, quotations or bulk orders - send us a message and we will reply.');
$map = setting('map_embed_url'); $wa = wa_digits();
?>
<section class="section pt-5"><div class="container contact-page">
  <div class="contact-intro text-center mb-4"><span class="eyebrow">We are here to help</span><h2 class="display-font mt-2">Let’s talk about what you need</h2><p class="text-muted mb-0">Reach our team by phone, WhatsApp or email, or find our shop location.</p></div>
  <div class="row g-3 mb-5 contact-methods">
    <div class="col-sm-6 col-xl-3"><div class="info-tile contact-method"><span class="ic ic-phone"><i class="bi bi-telephone-fill"></i></span><div class="contact-method__copy"><small>Phone</small><?php if (setting('business_phone') !== ''): ?><a href="<?= e(tel_link()) ?>"><b><?= e(setting('business_phone')) ?></b></a><?php else: ?><b class="text-muted">To be confirmed</b><?php endif; ?><span>Call our team</span></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="info-tile contact-method"><span class="ic ic-wa"><i class="bi bi-whatsapp"></i></span><div class="contact-method__copy"><small>WhatsApp</small><?php if ($wa): ?><a href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener"><b><?= e(setting('business_whatsapp')) ?></b></a><?php else: ?><b class="text-muted">To be confirmed</b><?php endif; ?><span>Message us directly</span></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="info-tile contact-method"><span class="ic ic-mail"><i class="bi bi-envelope-fill"></i></span><div class="contact-method__copy"><small>Email</small><?php if (setting('business_email') !== ''): ?><a href="mailto:<?= e(setting('business_email')) ?>"><b><?= e(setting('business_email')) ?></b></a><?php else: ?><b class="text-muted">To be confirmed</b><?php endif; ?><span>Send an email</span></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="info-tile contact-method"><span class="ic ic-loc"><i class="bi bi-geo-alt-fill"></i></span><div class="contact-method__copy"><small>Location</small><b><?= setting('business_address') !== '' ? e(setting('business_address')) . ', ' : '' ?><?= e(setting('business_city', 'Hyderabad, Sindh, Pakistan')) ?></b><?php if (setting('map_link') !== ''): ?><a class="contact-method__action" href="<?= e(setting('map_link')) ?>" target="_blank" rel="noopener">Get directions <i class="bi bi-arrow-up-right"></i></a><?php else: ?><span>Exact shop pin to be confirmed</span><?php endif; ?></div></div></div>
  </div>
  <div class="row g-4 g-xl-5 align-items-start">
    <div class="col-lg-7">
      <div class="panel contact-form-panel p-4 p-md-5">
        <span class="eyebrow">Send an enquiry</span><h2 class="h3 mt-2">How can we help?</h2><p class="text-muted mb-4">Complete the form and our team will get back to you. Fields marked * are required.</p>
        <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
        <form method="post" class="needs-validation contact-form" novalidate><?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="full_name">Full name *</label><input class="form-control" id="full_name" name="full_name" autocomplete="name" required minlength="2" value="<?= $v('full_name', $u['full_name'] ?? '') ?>"><div class="invalid-feedback">Please enter your name.</div></div>
            <div class="col-md-6"><label class="form-label" for="phone">Phone number *</label><input class="form-control" id="phone" name="phone" type="tel" autocomplete="tel" required value="<?= $v('phone', $u['phone'] ?? '') ?>" placeholder="e.g. 03xx-xxxxxxx"><div class="invalid-feedback">Enter a valid phone number.</div></div>
            <div class="col-md-6"><label class="form-label" for="email">Email <small class="text-muted">(optional)</small></label><input class="form-control" type="email" id="email" name="email" autocomplete="email" value="<?= $v('email', $u['email'] ?? '') ?>"><div class="invalid-feedback">Enter a valid email.</div></div>
            <div class="col-md-6"><label class="form-label" for="enquiry_type">Enquiry type *</label><select class="form-select" id="enquiry_type" name="enquiry_type" required><?php foreach (ENQ_TYPES as $k => $lbl): ?><option value="<?= $k ?>" <?= ($_POST['enquiry_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?></select></div>
            <div class="col-12"><label class="form-label" for="subject">Subject</label><input class="form-control" id="subject" name="subject" maxlength="200" value="<?= $v('subject') ?>"></div>
            <div class="col-12"><label class="form-label" for="message">Message *</label><textarea class="form-control" id="message" name="message" rows="5" required minlength="5" maxlength="3000"><?= $v('message') ?></textarea><div class="invalid-feedback">Please write your message.</div></div>
            <div class="col-12 pt-2"><button class="btn btn-ark btn-lg"><i class="bi bi-send me-1"></i> Send message</button></div>
          </div>
        </form>
      </div>
    </div>
    <div class="col-lg-5 contact-side">
      <?php if (setting('hours_confirmed', '0') === '1' && hours_list()): ?><div class="panel contact-hours mb-4"><h2 class="h5 mb-3"><i class="bi bi-clock text-orange me-2"></i>Opening hours</h2><?= hours_table() ?></div><?php endif; ?>
      <div class="contact-map-card"><div class="contact-map-heading"><div><span class="eyebrow">Visit our shop</span><h2 class="h5 mb-0 mt-1">Find us</h2></div><i class="bi bi-geo-alt-fill"></i></div>
        <div class="map-frame contact-map-frame"><?php if ($map && preg_match('#^https://(www\.)?(google\.com/maps|maps\.google\.com)#', $map)): ?><iframe src="<?= e($map) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="ARK Form Center shop location"></iframe><?php else: ?><img src="<?= asset('img/site/contact.jpg') ?>" alt="Shop location preview" loading="lazy"><?php endif; ?></div>
        <div class="contact-map-footer"><div><b><?= e(setting('business_city', 'Hyderabad, Sindh, Pakistan')) ?></b><span><?= setting('business_address') !== '' ? e(setting('business_address')) : 'Exact shop address to be confirmed' ?></span></div><?php if (setting('map_link') !== ''): ?><a class="btn btn-primary" href="<?= e(setting('map_link')) ?>" target="_blank" rel="noopener">Directions <i class="bi bi-arrow-up-right ms-1"></i></a><?php endif; ?></div>
      </div>
    </div>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
