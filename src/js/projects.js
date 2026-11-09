// Projects page: instant search and filters, shareable URLs, and the detail dialog.
import Modal from 'bootstrap/js/src/modal';

export function initProjects() {
  const grid = document.querySelector('[data-grid]');
  const form = document.querySelector('[data-filters]');
  if (!grid || !form) return;

  const cards = [...grid.querySelectorAll('.module')];
  const input = form.querySelector('#q');
  const select = form.querySelector('#status');
  const countEl = document.querySelector('[data-result-count]');
  const emptyEl = document.querySelector('[data-empty]');

  function state() {
    return {
      q: input.value.trim().toLowerCase(),
      cat: form.elements.cat.value || 'all',
      status: select.value || 'any',
    };
  }

  function apply() {
    const s = state();
    let shown = 0;
    cards.forEach((card) => {
      const match = (!s.q || card.dataset.search.includes(s.q))
        && (s.cat === 'all' || card.dataset.category === s.cat)
        && (s.status === 'any' || card.dataset.status === s.status);
      card.hidden = !match;
      if (match) shown += 1;
    });
    countEl.textContent = String(shown);
    emptyEl.hidden = shown > 0;

    // Keep the address bar shareable without adding history entries.
    const params = new URLSearchParams();
    if (input.value.trim()) params.set('q', input.value.trim());
    if (s.cat !== 'all') params.set('cat', s.cat);
    if (s.status !== 'any') params.set('status', s.status);
    const qs = params.toString();
    history.replaceState(null, '', location.pathname + (qs ? `?${qs}` : '') + location.hash);
  }

  function reset(e) {
    if (e) e.preventDefault();
    input.value = '';
    form.querySelector('input[name="cat"][value="all"]').checked = true;
    select.value = 'any';
    apply();
    input.focus();
  }

  form.addEventListener('input', apply);
  form.addEventListener('change', apply);
  form.addEventListener('submit', (e) => { e.preventDefault(); apply(); });
  document.querySelectorAll('[data-reset]').forEach((el) => el.addEventListener('click', reset));

  // ---- detail dialog ----
  const modalEl = document.getElementById('project-modal');
  const titleEl = document.getElementById('project-modal-title');
  const bodyEl = modalEl.querySelector('[data-modal-body]');
  const contentEl = modalEl.querySelector('.modal-content');
  const modal = new Modal(modalEl);
  let opener = null;

  function open(slug, trigger) {
    const card = document.getElementById(slug);
    if (!card || !card.classList.contains('module')) return;
    if (card.hidden) reset();                       // a deep link must always find its card
    const tpl = card.querySelector('template[data-detail]');
    titleEl.textContent = card.querySelector('.module__open').textContent;
    bodyEl.replaceChildren(tpl.content.cloneNode(true));
    contentEl.dataset.category = card.dataset.category || '';
    opener = trigger || card.querySelector('.module__open');
    modal.show();
    history.replaceState(null, '', `${location.pathname}${location.search}#${slug}`);
  }

  grid.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-open]');
    if (btn) open(btn.dataset.open, btn);
  });

  modalEl.addEventListener('hidden.bs.modal', () => {
    history.replaceState(null, '', location.pathname + location.search);
    if (opener) opener.focus({ preventScroll: true });
  });

  const fromHash = () => {
    const slug = decodeURIComponent(location.hash.slice(1));
    if (slug) open(slug);
  };
  addEventListener('hashchange', fromHash);
  fromHash();
}
