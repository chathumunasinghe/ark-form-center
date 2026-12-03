</main>
<?php $wa = wa_digits(); $footerCats = $pdo->query("SELECT name,slug FROM categories WHERE status='active' ORDER BY display_order,name LIMIT 6")->fetchAll(); $socials = ['facebook_url' => ['facebook','Facebook'], 'instagram_url' => ['instagram','Instagram'], 'tiktok_url' => ['tiktok','TikTok']]; ?>
<section class="cta-band"><div class="container"><div class="row align-items-center g-3">
  <div class="col-lg-8"><h2>Not sure what you need? Ask us.</h2><p class="mb-0">Send an enquiry or request a quotation - our team will get back to you.</p></div>
  <div class="col-lg-4 text-lg-end d-flex gap-2 justify-content-lg-end flex-wrap"><a href="<?= url('contact.php') ?>" class="btn btn-gold btn-lg"><i class="bi bi-chat-dots"></i> Get a quote</a><?php if ($wa): ?><a href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener" class="btn btn-outline-light btn-lg"><i class="bi bi-whatsapp"></i> WhatsApp</a><?php endif; ?></div>
</div></div></section>
<footer class="site-footer">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-3">
        <a class="footer-logo" href="<?= url('index.php') ?>"><img src="<?= site_logo('full') ?>" alt="ARK Form Center"></a>
        <p class="mt-3 text-white-50"><?= e(setting('tagline')) ?></p>
        <div class="social d-flex gap-2"><?php foreach ($socials as $k => [$ic,$label]): $socialUrl = setting($k); ?><a class="<?= $socialUrl === '' ? 'is-placeholder' : '' ?>" <?= $socialUrl !== '' ? 'href="' . e($socialUrl) . '" target="_blank" rel="noopener"' : 'aria-disabled="true" title="' . e($label . ' link can be added in Admin Settings') . '"' ?> aria-label="<?= e($label) ?>"><i class="bi bi-<?= $ic ?>"></i></a><?php endforeach; ?></div>
      </div>
      <div class="col-6 col-lg-2"><h6>Quick links</h6><ul class="list-unstyled footer-links">
        <li><a href="<?= url('index.php') ?>">Home</a></li><li><a href="<?= url('about.php') ?>">About us</a></li><li><a href="<?= url('products.php') ?>">Products</a></li><li><a href="<?= url('students.php') ?>">Students</a></li><li><a href="<?= url('office.php') ?>">Office supplies</a></li><li><a href="<?= url('packages.php') ?>">Packages</a></li><li><a href="<?= url('offers.php') ?>">Offers</a></li></ul></div>
      <div class="col-6 col-lg-2"><h6>Categories</h6><ul class="list-unstyled footer-links">
        <?php foreach ($footerCats as $fc): ?><li><a href="<?= url('category.php?slug=' . urlencode($fc['slug'])) ?>"><?= e($fc['name']) ?></a></li><?php endforeach; ?><li><a href="<?= url('products.php') ?>">All products</a></li></ul></div>
      <div class="col-6 col-lg-2"><h6>Help</h6><ul class="list-unstyled footer-links">
        <li><a href="<?= url('contact.php') ?>">Contact us</a></li><li><a href="<?= url('faqs.php') ?>">FAQs</a></li><li><a href="<?= url('privacy-policy.php') ?>">Privacy policy</a></li><li><a href="<?= url('terms.php') ?>">Terms &amp; conditions</a></li><li><a href="<?= url('return-policy.php') ?>">Return / exchange</a></li><li><a href="<?= url('sitemap.php') ?>">Sitemap</a></li></ul></div>
      <div class="col-lg-3"><h6>Visit &amp; contact</h6>
        <ul class="list-unstyled footer-contact">
          <li><i class="bi bi-geo-alt-fill"></i><span><?= setting('business_address') !== '' ? e(setting('business_address')) . '<br>' : '' ?><?= e(setting('business_city', 'Hyderabad, Sindh, Pakistan')) ?><?php if (setting('map_link') !== ''): ?> · <a href="<?= e(setting('map_link')) ?>" target="_blank" rel="noopener">Map</a><?php endif; ?></span></li>
          <li><i class="bi bi-telephone-fill"></i><span><a href="<?= tel_link() ?>"><?= contact_or_tbc('business_phone') ?></a></span></li>
          <?php if ($wa): ?><li><i class="bi bi-whatsapp"></i><span><a href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener">Chat on WhatsApp</a></span></li><?php endif; ?>
          <li><i class="bi bi-envelope-fill"></i><span><?php if (setting('business_email') !== ''): ?><a href="mailto:<?= e(setting('business_email')) ?>"><?= e(setting('business_email')) ?></a><?php else: ?><span class="tbc">To be confirmed</span><?php endif; ?></span></li>
        </ul>
        <?php if (setting('hours_confirmed', '0') === '1' && hours_list()): ?><h6 class="mt-4">Opening hours</h6><?= hours_table(true) ?><?php endif; ?>
      </div>
    </div>
    <div class="footer-bottom"><span>© <?= date('Y') ?> <?= e(setting('business_name', 'ARK Form Center')) ?>, Hyderabad, Sindh, Pakistan. All rights reserved. Prices in PKR.</span><a href="<?= url('contact.php') ?>">Need help? Contact us</a></div>
  </div>
</footer>
<?php if ($wa): ?><a class="wa-float" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><i class="bi bi-whatsapp"></i></a><?php endif; ?>
<button class="to-top" id="toTop" aria-label="Back to top" hidden><i class="bi bi-arrow-up"></i></button>

<?php if (!is_logged_in() || !(current_user()['role'] === 'customer')): ?>
<div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content text-center p-3">
  <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Close"></button>
  <div class="modal-body pt-0"><div class="lock-ic"><i class="bi bi-person-lock"></i></div>
    <h2 class="h4" id="loginModalTitle">Please log in to continue</h2>
    <p class="text-muted"><?= is_logged_in() ? 'Staff accounts cannot place orders. Please log in with a customer account' : 'Please log in or create an account to add products to your cart' ?>. Browsing and sending enquiries does not need an account.</p>
    <div class="d-grid gap-2 d-sm-flex justify-content-center"><a class="btn btn-primary btn-lg" data-next-link href="<?= url('login.php') ?>"><i class="bi bi-box-arrow-in-right"></i> Login</a><a class="btn btn-outline-primary btn-lg" data-next-link href="<?= url('register.php') ?>"><i class="bi bi-person-plus"></i> Create account</a></div></div>
</div></div></div>
<?php endif; ?>
<script>window.ARK = {base: <?= json_encode(BASE_PATH) ?>, csrf: <?= json_encode(csrf_token()) ?>, loggedIn: <?= json_encode(is_logged_in()) ?>, customer: <?= json_encode(is_logged_in() && current_user()['role'] === 'customer') ?>, currency: <?= json_encode(setting('currency_symbol', 'PKR')) ?>};</script>
<script>(function(){function applyMode(v){v=v==='dark'?'dark':'light';document.body.setAttribute('data-ark-mode',v);localStorage.setItem('ark-site-mode',v);document.querySelectorAll('[data-ark-mode-toggle]').forEach(function(b){b.innerHTML=v==='dark'?'<i class="bi bi-sun"></i>':'<i class="bi bi-moon-stars"></i>';b.setAttribute('aria-label',v==='dark'?'Switch to light mode':'Switch to dark mode');});}function applyTheme(v){var ok=['classic','ocean','rose','forest'];if(!ok.includes(v))v='classic';document.body.setAttribute('data-ark-theme',v);localStorage.setItem('ark-site-theme',v);}applyMode(localStorage.getItem('ark-site-mode')||'light');applyTheme(localStorage.getItem('ark-site-theme')||'classic');document.querySelectorAll('[data-ark-mode-toggle]').forEach(function(b){b.addEventListener('click',function(){applyMode(document.body.getAttribute('data-ark-mode')==='dark'?'light':'dark');});});var f=document.querySelector('form input[name=action][value=appearance]');if(f){var ts=f.form.querySelector('[name=theme]'),ms=f.form.querySelector('[name=mode]');if(ts)ts.addEventListener('change',function(){applyTheme(ts.value);});if(ms)ms.addEventListener('change',function(){applyMode(ms.value);});f.form.addEventListener('submit',function(){if(ts)applyTheme(ts.value);if(ms)applyMode(ms.value);});}})();</script>
<script>(function(){document.querySelectorAll('[data-ark-back="public"]').forEach(function(b){b.addEventListener('click',function(){var fallback=<?= json_encode(url('index.php')) ?>;try{if(document.referrer && new URL(document.referrer).origin===location.origin && history.length>1){history.back();return;}}catch(e){}location.href=fallback;});});})();</script>
<script src="<?= asset('vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<?= $extraJs ?? '' ?>
</body></html>
