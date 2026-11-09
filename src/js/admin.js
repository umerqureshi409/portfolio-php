// Admin helpers: confirm dialogs, slug suggestion, theme toggle, mobile menu, error focus.
import { initTheme } from './theme.js';

initTheme();

// ---- delete confirmation (native <dialog>, falls back to confirm()) ----
const dialog = document.getElementById('confirm-dialog');
document.querySelectorAll('form[data-confirm]').forEach((form) => {
  form.addEventListener('submit', (e) => {
    if (form.dataset.confirmed) return;
    e.preventDefault();
    const message = form.dataset.confirm;
    if (!dialog || typeof dialog.showModal !== 'function') {
      if (window.confirm(message)) form.submit();
      return;
    }
    dialog.querySelector('[data-confirm-text]').textContent = message;
    dialog.returnValue = '';
    dialog.addEventListener('close', function onClose() {
      dialog.removeEventListener('close', onClose);
      if (dialog.returnValue === 'ok') { form.dataset.confirmed = '1'; form.submit(); }
    });
    dialog.showModal();
    dialog.querySelector('[value="cancel"]').focus();
  });
});

// ---- slug suggestion from the title (project form) ----
const title = document.getElementById('f-title');
const slug = document.getElementById('f-slug');
if (title && slug) {
  let edited = slug.value.length > 0;
  slug.addEventListener('input', () => { edited = true; });
  title.addEventListener('input', () => {
    if (edited) return;
    slug.value = title.value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 80);
  });
}

// ---- mobile sidebar ----
const burger = document.querySelector('[data-admin-menu]');
const side = document.getElementById('admin-side');
if (burger && side) {
  burger.addEventListener('click', () => {
    const open = side.classList.toggle('is-open');
    burger.setAttribute('aria-expanded', String(open));
  });
}

// ---- bring the error summary into view after a failed save ----
const summary = document.querySelector('[data-error-summary]');
if (summary) summary.focus();
