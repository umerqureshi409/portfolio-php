// Count the headline numbers up once, when they scroll into view.
export function initCounters() {
  const els = [...document.querySelectorAll('[data-count]')];
  if (!els.length) return;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce || !('IntersectionObserver' in window)) return;   // final values are already in the HTML

  const format = (el, v) => {
    const d = Number(el.dataset.decimals || 0);
    return `${el.dataset.prefix || ''}${v.toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d })}${el.dataset.suffix || ''}`;
  };

  const run = (el) => {
    const target = Number(el.dataset.count);
    const start = performance.now();
    const dur = 1100;
    const step = (now) => {
      const t = Math.min(1, (now - start) / dur);
      const eased = 1 - Math.pow(1 - t, 3);
      el.textContent = format(el, target * eased);
      if (t < 1) requestAnimationFrame(step);
      else el.textContent = format(el, target);
    };
    requestAnimationFrame(step);
  };

  els.forEach((el) => { el.textContent = format(el, 0); });
  const io = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) { run(entry.target); io.unobserve(entry.target); }
    });
  }, { threshold: 0.6 });
  els.forEach((el) => io.observe(el));
}
