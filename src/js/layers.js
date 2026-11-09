// "Layers of the stack": a row of panels where one is open at a time (hover, focus or click on wide screens).
// Below 992px every panel is simply open, stacked.
export function initLayers() {
  const list = document.querySelector('[data-layers]');
  if (!list) return;
  const items = [...list.querySelectorAll('.layer')];
  const wide = matchMedia('(min-width: 992px)');
  const hoverable = matchMedia('(hover: hover)');
  let open = Math.max(0, items.findIndex((li) => li.classList.contains('is-open')));

  const apply = () => {
    if (!wide.matches) {
      list.style.removeProperty('grid-template-columns');
      items.forEach((li) => {
        li.classList.add('is-open');
        li.querySelector('.layer__tab').setAttribute('aria-expanded', 'true');
      });
      return;
    }
    list.style.gridTemplateColumns = items.map((_, i) => (i === open ? 'minmax(0, 1fr)' : '5.25rem')).join(' ');
    items.forEach((li, i) => {
      li.classList.toggle('is-open', i === open);
      li.querySelector('.layer__tab').setAttribute('aria-expanded', String(i === open));
    });
  };

  const show = (i) => { if (i !== open) { open = i; apply(); } };

  items.forEach((li, i) => {
    li.addEventListener('click', () => { if (wide.matches) show(i); });
    li.querySelector('.layer__tab').addEventListener('focus', () => { if (wide.matches) show(i); });
    if (hoverable.matches) li.addEventListener('mouseenter', () => { if (wide.matches) show(i); });
  });
  wide.addEventListener('change', apply);
  apply();
}
