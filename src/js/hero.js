// Home hero: the name is set in a variable font whose weight and width follow the pointer,
// a lattice glow follows it too, and the ID badge tilts toward it and swings when clicked.
// Everything here is decoration: without JavaScript, or with reduced motion, the page reads the same.
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
const finePointer = matchMedia('(hover: hover) and (pointer: fine)').matches;

function splitName(h1) {
  const lines = [...h1.querySelectorAll('.hero__line')];
  h1.setAttribute('aria-label', lines.map((l) => l.textContent.trim()).join(' '));
  let index = 0;
  const letters = [];
  lines.forEach((line) => {
    const text = line.textContent.trim();
    line.setAttribute('aria-hidden', 'true');
    line.replaceChildren();
    [...text].forEach((char) => {
      const span = document.createElement('span');
      span.className = 'ch';
      span.textContent = char;
      span.style.setProperty('--i', String(index++));
      line.appendChild(span);
      letters.push(span);
    });
  });
  return letters;
}

function init() {
  const hero = document.querySelector('.hero');
  const h1 = document.querySelector('[data-hero-name]');
  if (!hero || !h1) return;

  const letters = splitName(h1);
  const badge = document.querySelector('[data-badge]');

  if (badge && !reduce) {
    badge.addEventListener('pointerdown', () => {
      badge.classList.remove('is-swinging');
      void badge.offsetWidth;                       // restart the animation
      badge.classList.add('is-swinging');
    });
  }
  if (reduce || !finePointer) return;

  let frame = 0;
  let px = 0;
  let py = 0;
  const radius = Math.max(220, h1.getBoundingClientRect().width * 0.45);

  const paint = () => {
    frame = 0;
    const box = hero.getBoundingClientRect();
    hero.style.setProperty('--mx', `${(px - box.left).toFixed(0)}px`);
    hero.style.setProperty('--my', `${(py - box.top).toFixed(0)}px`);
    letters.forEach((el) => {
      const r = el.getBoundingClientRect();
      const d = Math.hypot(px - (r.left + r.width / 2), py - (r.top + r.height / 2));
      const p = Math.max(0, 1 - d / radius);
      el.style.setProperty('--p', (p * p).toFixed(3));
    });
    if (badge) {
      const nx = (px / innerWidth) * 2 - 1;
      const ny = (py / innerHeight) * 2 - 1;
      badge.style.setProperty('--tx', nx.toFixed(3));
      badge.style.setProperty('--ty', ny.toFixed(3));
    }
  };

  hero.addEventListener('pointermove', (e) => {
    if (e.pointerType === 'touch') return;
    px = e.clientX; py = e.clientY;
    if (!h1.classList.contains('is-live')) h1.classList.add('is-live');   // hand the letters over from the intro wave
    if (!frame) frame = requestAnimationFrame(paint);
  });
  hero.addEventListener('pointerleave', () => {
    letters.forEach((el) => el.style.setProperty('--p', '0'));
    if (badge) { badge.style.setProperty('--tx', '0'); badge.style.setProperty('--ty', '0'); }
  });
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
