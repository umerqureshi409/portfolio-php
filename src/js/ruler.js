// Scroll progress: sets --scroll (0 to 1) for the thin bar along the top of the page.
export function initRuler() {
  const ruler = document.querySelector('.ruler');
  if (!ruler) return;
  let ticking = false;
  const update = () => {
    ticking = false;
    const max = document.documentElement.scrollHeight - innerHeight;
    const p = max > 0 ? Math.min(1, Math.max(0, scrollY / max)) : 0;
    ruler.style.setProperty('--scroll', p.toFixed(4));
  };
  addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
  addEventListener('resize', update);
  update();
}
