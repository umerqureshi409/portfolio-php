// Small touches: magnetic buttons, a sheen that follows the pointer on cards, and the sticky sub-navigation.
const finePointer = matchMedia('(hover: hover) and (pointer: fine)').matches;
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

function magnetic() {
  if (!finePointer || reduce) return;
  document.querySelectorAll('[data-magnetic]').forEach((el) => {
    el.addEventListener('pointermove', (e) => {
      const r = el.getBoundingClientRect();
      const x = (e.clientX - (r.left + r.width / 2)) * 0.18;
      const y = (e.clientY - (r.top + r.height / 2)) * 0.25;
      el.style.translate = `${x.toFixed(1)}px ${y.toFixed(1)}px`;
    });
    el.addEventListener('pointerleave', () => { el.style.translate = ''; });
  });
}

function sheen() {
  if (!finePointer || reduce) return;
  document.querySelectorAll('.sheen').forEach((el) => {
    el.addEventListener('pointermove', (e) => {
      const r = el.getBoundingClientRect();
      el.style.setProperty('--sx', `${(e.clientX - r.left).toFixed(0)}px`);
      el.style.setProperty('--sy', `${(e.clientY - r.top).toFixed(0)}px`);
    });
  });
}

function subnav() {
  const nav = document.querySelector('[data-subnav]');
  if (!nav || !('IntersectionObserver' in window)) return;
  const links = [...nav.querySelectorAll('a')];
  const map = new Map();
  links.forEach((a) => {
    const target = document.getElementById(a.hash.slice(1));
    if (target) map.set(target, a);
  });
  const io = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      links.forEach((a) => a.removeAttribute('aria-current'));
      map.get(entry.target).setAttribute('aria-current', 'true');
    });
  }, { rootMargin: '-35% 0px -60% 0px' });
  map.forEach((_, section) => io.observe(section));
}

export function initMotion() {
  magnetic();
  sheen();
  subnav();
}
