(function () {
  'use strict';
  const $ = (s, c = document) => c.querySelector(s), $$ = (s, c = document) => [...c.querySelectorAll(s)];
  $('#admToggle')?.addEventListener('click', () => $('#admSide').classList.toggle('open'));
  document.addEventListener('click', (e) => { const s = $('#admSide'); if (s && s.classList.contains('open') && !e.target.closest('#admSide') && !e.target.closest('#admToggle')) s.classList.remove('open'); });
  setTimeout(() => $$('.alert-success.alert-dismissible').forEach(a => bootstrap.Alert.getOrCreateInstance(a).close()), 4500);

  /* repeatable rows (variants, package items) */
  $$('[data-repeat]').forEach(box => {
    const tpl = $(box.dataset.repeat); const list = $('.repeat-list', box);
    $('[data-add-row]', box)?.addEventListener('click', () => { list.insertAdjacentHTML('beforeend', tpl.innerHTML); });
    box.addEventListener('click', e => { if (e.target.closest('[data-del-row]')) e.target.closest('.repeat-row').remove(); });
  });
  /* new image preview */
  $$('input[type=file][data-preview]').forEach(inp => inp.addEventListener('change', () => {
    const box = $(inp.dataset.preview); if (!box) return; box.innerHTML = '';
    [...inp.files].forEach(f => { const d = document.createElement('div'); d.className = 'img-tile'; const i = document.createElement('img'); i.src = URL.createObjectURL(f); d.appendChild(i); box.appendChild(d); });
  }));
  /* form validation */
  $$('form.needs-validation').forEach(f => f.addEventListener('submit', e => { if (!f.checkValidity()) { e.preventDefault(); e.stopPropagation(); } f.classList.add('was-validated'); }));
  /* print */
  $$('[data-print]').forEach(b => b.addEventListener('click', () => window.print()));
})();

// Consistent password visibility and browser password-manager hints in the admin area.
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('input[type=password]').forEach((input) => {
    if (input.closest('.input-group')?.querySelector('[data-toggle-pass]')) return;
    let wrap = input.closest('.input-group'); if (!wrap) { wrap = document.createElement('div'); wrap.className = 'input-group'; input.parentNode.insertBefore(wrap, input); wrap.appendChild(input); }
    const b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-outline-secondary'; b.setAttribute('aria-label','Show password'); b.innerHTML='<i class="bi bi-eye"></i>';
    b.addEventListener('click',()=>{const show=input.type==='password';input.type=show?'text':'password';b.setAttribute('aria-label',show?'Hide password':'Show password');b.innerHTML='<i class="bi bi-eye'+(show?'-slash':'')+'"></i>';}); wrap.appendChild(b);
    if (!input.hasAttribute('autocomplete')) input.setAttribute('autocomplete', /new|confirm|reset/.test((input.name||'').toLowerCase())?'new-password':'current-password');
  });
});

/* ARK v46: always print / save PDF in light colours, even when dark mode is on */
(function(){var prev=null;function before(){var b=document.body;if(!b)return;prev=b.getAttribute('data-ark-mode');if(prev==='dark'){b.setAttribute('data-ark-mode','light');document.dispatchEvent(new Event('ark-mode-refresh'));}}function after(){if(prev==='dark'){document.body.setAttribute('data-ark-mode','dark');document.dispatchEvent(new Event('ark-mode-refresh'));}prev=null;}window.addEventListener('beforeprint',before);window.addEventListener('afterprint',after);})();
