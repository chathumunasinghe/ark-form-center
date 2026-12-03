/* ARK Form Center - public site behaviour */
(function () {
  'use strict';
  const A = window.ARK || {};
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];

  /* ---------- toast ---------- */
  function toast(msg, type = 'success') {
    const box = $('#toastBox'); if (!box) return;
    const el = document.createElement('div');
    el.className = 'toast align-items-center text-bg-' + type + ' border-0 shadow';
    el.setAttribute('role', 'status');
    el.innerHTML = '<div class="d-flex"><div class="toast-body fw-semibold"></div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>';
    el.querySelector('.toast-body').textContent = msg;
    box.appendChild(el);
    const t = new bootstrap.Toast(el, { delay: 3200 }); t.show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
  }
  window.arkToast = toast;

  async function post(url, data) {
    const fd = new FormData();
    Object.entries(data).forEach(([k, v]) => fd.append(k, v));
    fd.append('_csrf', A.csrf);
    const r = await fetch(A.base + url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'fetch' } });
    return r.json();
  }

  /* ---------- add to cart ---------- */
  function setBadge(n) {
    const b = $('#cartBadge'); if (!b) return;
    b.textContent = n; b.hidden = !n;
    b.animate([{ transform: 'scale(1.5)' }, { transform: 'scale(1)' }], { duration: 250 });
  }
  /* ---------- login-required modal (guests cannot add to cart) ---------- */
  function askLogin() {
    const m = document.getElementById('loginModal');
    if (!m) { window.location = A.base + '/login.php'; return; }
    const next = encodeURIComponent(location.pathname + location.search);
    $$('[data-next-link]', m).forEach(a => { a.href = a.href.split('?')[0] + '?next=' + next; });
    bootstrap.Modal.getOrCreateInstance(m).show();
  }
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-add-cart]');
    if (!btn) return;
    e.preventDefault();
    if (!A.customer) { askLogin(); return; }
    const form = btn.closest('form');
    const qty = form ? (form.querySelector('[name=qty]')?.value || 1) : 1;
    const variant = form ? (form.querySelector('[name=variant_id]:checked')?.value || '') : '';
    btn.disabled = true;
    try {
      const res = await post('/ajax/cart.php', { action: 'add', product_id: btn.dataset.addCart, qty, variant_id: variant });
      if (res.ok) { setBadge(res.count); toast(res.message || 'Added to cart'); }
      else if (res.login_required) askLogin();
      else toast(res.message || 'Could not add to cart', 'danger');
    } catch (err) { toast('Network error. Please try again.', 'danger'); }
    btn.disabled = false;
  });

  /* ---------- wishlist ---------- */
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-wish]');
    if (!btn) return;
    e.preventDefault();
    if (!A.customer) { askLogin(); return; }
    try {
      const res = await post('/ajax/wishlist.php', { product_id: btn.dataset.wish });
      if (res.ok) {
        btn.classList.toggle('on', res.on);
        const i = btn.querySelector('i'); if (i) i.className = 'bi bi-heart' + (res.on ? '-fill' : '');
        toast(res.on ? 'Saved to your wishlist' : 'Removed from wishlist');
        if (!res.on && btn.closest('[data-wish-page]')) btn.closest('.col-6, .col-md-4, .col-xl-3')?.remove();
      } else toast(res.message || 'Could not update wishlist', 'danger');
    } catch (err) { toast('Network error', 'danger'); }
  });

  /* ---------- quantity steppers ---------- */
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-qty]');
    if (!b) return;
    const input = b.parentElement.querySelector('input');
    let v = parseInt(input.value || '1', 10) + parseInt(b.dataset.qty, 10);
    v = Math.max(parseInt(input.min || '1', 10), Math.min(99, v));
    input.value = v;
    if (b.closest('[data-autosubmit]')) b.closest('form').submit();
  });
  $$('[data-autosubmit] .qty input').forEach(i => i.addEventListener('change', () => i.form.submit()));

  /* ---------- gallery ---------- */
  const main = $('#galleryMain');
  $$('[data-thumb]').forEach(t => t.addEventListener('click', () => {
    if (!main) return;
    main.src = t.dataset.thumb;
    $$('[data-thumb]').forEach(x => x.classList.remove('on')); t.classList.add('on');
  }));

  /* ---------- copy coupon ---------- */
  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-copy]'); if (!b) return;
    try { await navigator.clipboard.writeText(b.dataset.copy); toast('Coupon code ' + b.dataset.copy + ' copied'); }
    catch (err) { toast('Code: ' + b.dataset.copy, 'info'); }
  });

  /* ---------- quote modal prefill ---------- */
  $$('[data-quote]').forEach(b => b.addEventListener('click', () => {
    const m = $('#quoteModal'); if (!m) return;
    const f = (n, v) => { const el = m.querySelector('[name=' + n + ']'); if (el) el.value = v || ''; };
    f('product_id', b.dataset.product); f('package_id', b.dataset.package);
    f('subject', b.dataset.quote);
    const t = m.querySelector('[data-quote-title]'); if (t) t.textContent = b.dataset.quote;
  }));

  /* ---------- form validation ---------- */
  $$('form.needs-validation').forEach(form => form.addEventListener('submit', (e) => {
    const phone = form.querySelector('input[name=phone]');
    if (phone) phone.setCustomValidity(/^[0-9+\-\s()]{7,20}$/.test(phone.value.trim()) ? '' : 'Enter a valid phone number');
    const pw = form.querySelector('input[name=password]'), pw2 = form.querySelector('input[name=password_confirm]');
    if (pw && pw2) pw2.setCustomValidity(pw.value === pw2.value ? '' : 'Passwords do not match');
    if (!form.checkValidity()) { e.preventDefault(); e.stopPropagation(); }
    form.classList.add('was-validated');
  }));
  $$('[data-toggle-pass]').forEach(b => b.addEventListener('click', () => {
    const i = document.querySelector(b.dataset.togglePass); if (!i) return;
    i.type = i.type === 'password' ? 'text' : 'password';
    b.querySelector('i').className = 'bi bi-eye' + (i.type === 'password' ? '' : '-slash');
  }));
  // Add a consistent show/hide control to every password field, including profile/admin forms.
  $$('input[type=password]').forEach((input) => {
    if (input.closest('.input-group')?.querySelector('[data-toggle-pass]')) return;
    let wrap = input.closest('.input-group');
    if (!wrap) { wrap = document.createElement('div'); wrap.className = 'input-group'; input.parentNode.insertBefore(wrap, input); wrap.appendChild(input); }
    const btn = document.createElement('button'); btn.type = 'button'; btn.className = 'btn btn-outline-secondary';
    btn.setAttribute('aria-label', 'Show password'); btn.innerHTML = '<i class="bi bi-eye"></i>';
    btn.addEventListener('click', () => { const show = input.type === 'password'; input.type = show ? 'text' : 'password'; btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password'); btn.innerHTML = '<i class="bi bi-eye' + (show ? '-slash' : '') + '"></i>'; });
    wrap.appendChild(btn);
  });
  // Help Chrome and other password managers identify login, registration and reset fields.
  $$('input[type=password]').forEach((input) => {
    if (input.hasAttribute('autocomplete')) return;
    const n = (input.name || input.id || '').toLowerCase();
    input.setAttribute('autocomplete', /confirm|repeat/.test(n) || /new|reset/.test(n) ? 'new-password' : (/current|login/.test(n) || /password/.test(n) ? (input.form?.querySelector('input[name=email]') ? 'current-password' : 'new-password') : 'current-password'));
  });

  /* ---------- delivery method toggle on checkout ---------- */
  const dm = $$('input[name=delivery_method]');
  if (dm.length) {
    const box = $('#addressBox'), addr = $('#delivery_address'), feeRow = $('#feeRow'), totalEl = $('#grandTotal');
    const apply = () => {
      const v = dm.find(x => x.checked)?.value;
      if (box) box.style.display = v === 'delivery' ? '' : 'none';
      if (addr) addr.required = v === 'delivery';
      if (feeRow && totalEl) {
        const fee = v === 'delivery' ? parseFloat(feeRow.dataset.fee || 0) : 0;
        feeRow.style.display = fee > 0 ? '' : 'none';
        totalEl.textContent = A.currency + ' ' + (parseFloat(totalEl.dataset.base) + fee).toLocaleString('en-US', { maximumFractionDigits: 0 });
      }
    };
    dm.forEach(x => x.addEventListener('change', apply)); apply();
  }
  $$('[data-fill-address]').forEach(b => b.addEventListener('click', () => {
    const a = $('#delivery_address'); if (a) a.value = b.dataset.fillAddress;
  }));

  /* ---------- star rating input ---------- */
  $$('.rate-input label').forEach(l => l.addEventListener('mouseenter', () => {}));

  /* ---------- back to top & nav shadow ---------- */
  const top = $('#toTop'), nav = $('.site-nav');
  const onScroll = () => {
    if (top) top.hidden = window.scrollY < 600;
    if (nav) nav.style.boxShadow = window.scrollY > 10 ? '0 6px 24px rgba(20,22,46,.08)' : 'none';
  };
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
  top && top.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
})();

// ARK v10: gentle sequential image reveal (keeps native lazy loading intact).
document.addEventListener('DOMContentLoaded', function () {
  const imgs = Array.from(document.querySelectorAll('main img:not(.brand-img), footer img'));
  imgs.forEach((img, index) => {
    img.classList.add('ark-image-reveal');
    img.style.setProperty('--ark-reveal-delay', Math.min(index % 8, 7) * 65 + 'ms');
    if (!img.hasAttribute('loading')) img.setAttribute('loading', 'lazy');
  });
  if (!('IntersectionObserver' in window)) {
    imgs.forEach(img => img.classList.add('is-visible'));
    return;
  }
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const img = entry.target;
        if (img.complete) img.classList.add('is-visible');
        else img.addEventListener('load', () => img.classList.add('is-visible'), {once:true});
        img.addEventListener('error', () => img.classList.add('is-visible'), {once:true});
        observer.unobserve(img);
      }
    });
  }, {rootMargin:'100px 0px',threshold:0.05});
  imgs.forEach(img => observer.observe(img));
});

/* ARK v46: always print / save PDF in light colours, even when dark mode is on */
(function(){var prev=null;function before(){var b=document.body;if(!b)return;prev=b.getAttribute('data-ark-mode');if(prev==='dark'){b.setAttribute('data-ark-mode','light');document.dispatchEvent(new Event('ark-mode-refresh'));}}function after(){if(prev==='dark'){document.body.setAttribute('data-ark-mode','dark');document.dispatchEvent(new Event('ark-mode-refresh'));}prev=null;}window.addEventListener('beforeprint',before);window.addEventListener('afterprint',after);})();

/* ARK v49: friendlier forms - password strength, character counter, loading button, first-field focus */
(function(){
  function ready(fn){document.readyState!=='loading'?fn():document.addEventListener('DOMContentLoaded',fn);}
  ready(function(){
    // 1) password strength meter on "create / change password" fields (the ones that carry a pattern rule)
    document.querySelectorAll('input[type=password][pattern]').forEach(function(inp){
      if(inp.dataset.pwMeter) return; inp.dataset.pwMeter='1';
      var host=inp.closest('.input-group')||inp; var wrap=document.createElement('div');
      wrap.innerHTML='<div class="pw-meter" data-level="0" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div><small class="pw-hint" aria-live="polite"></small>';
      var hasHelp=!!(host.parentElement&&host.parentElement.querySelector('.form-text'));
      host.insertAdjacentElement('afterend',wrap);
      var meter=wrap.querySelector('.pw-meter'),hint=wrap.querySelector('.pw-hint'); hint.textContent=hasHelp?'':'Use 8+ characters with upper and lower case, a number and a symbol.';
      var names=['','Too weak','Weak','Okay','Strong','Excellent'];
      inp.addEventListener('input',function(){
        var v=inp.value,s=0; if(v.length>=8)s++; if(/[a-z]/.test(v))s++; if(/[A-Z]/.test(v))s++; if(/\d/.test(v))s++; if(/[^A-Za-z0-9]/.test(v))s++;
        if(!v){meter.dataset.level='0';hint.textContent=hasHelp?'':'Use 8+ characters with upper and lower case, a number and a symbol.';return;}
        meter.dataset.level=String(s); hint.textContent='Password strength: '+names[s];
      });
    });
    // 2) character counter for long text boxes
    document.querySelectorAll('textarea[maxlength]').forEach(function(t){
      var c=document.createElement('small'); c.className='char-count'; t.insertAdjacentElement('afterend',c);
      var up=function(){c.textContent=t.value.length+' / '+t.maxLength;}; t.addEventListener('input',up); up();
    });
    // 3) loading state + double-submit protection (the button is NOT disabled, so its value is still sent)
    document.querySelectorAll('form.needs-validation, form.contact-form').forEach(function(f){
      f.addEventListener('submit',function(e){
        if(e.defaultPrevented) return;
        if(f.dataset.sending==='1'){e.preventDefault();return;}
        if(typeof f.checkValidity==='function' && !f.checkValidity()) return;
        f.dataset.sending='1';
        var b=e.submitter||f.querySelector('button[type=submit],button:not([type]),input[type=submit]');
        if(b && b.classList) b.classList.add('is-loading');
        setTimeout(function(){f.dataset.sending='0'; if(b&&b.classList) b.classList.remove('is-loading');},12000);
      });
    });
    window.addEventListener('pageshow',function(){document.querySelectorAll('.btn.is-loading').forEach(function(b){b.classList.remove('is-loading');});document.querySelectorAll('form[data-sending]').forEach(function(f){f.dataset.sending='0';});});
    // 4) focus the first empty field on login / register pages (desktop only, so phones do not pop the keyboard)
    if(window.innerWidth>=992){var first=document.querySelector('.auth-card form input:not([type=hidden]):not([type=checkbox])'); if(first && !first.value && !document.querySelector('.invalid-feedback.d-block')) try{first.focus({preventScroll:true});}catch(e){}}
  });
})();
