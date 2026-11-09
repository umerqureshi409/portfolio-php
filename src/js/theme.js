// Theme toggle. The first paint is handled by a tiny inline script in <head>; this wires the buttons.
export function currentTheme() {
  return document.documentElement.dataset.theme === 'light' ? 'light' : 'dark';
}

export function setTheme(theme) {
  const root = document.documentElement;
  root.dataset.theme = theme;
  root.dataset.bsTheme = theme;
  try { localStorage.setItem('theme', theme); } catch (e) { /* private mode: keep the choice for this visit only */ }
  const meta = document.querySelector('meta[name="theme-color"]');
  if (meta) meta.content = theme === 'light' ? '#eef1fa' : '#091046';
  syncLabels();
}

export function toggleTheme() {
  setTheme(currentTheme() === 'dark' ? 'light' : 'dark');
}

function syncLabels() {
  const next = currentTheme() === 'dark' ? 'light' : 'dark';
  document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
    btn.setAttribute('aria-label', `Switch to the ${next} theme`);
    btn.removeAttribute('aria-pressed');
  });
}

export function initTheme() {
  syncLabels();
  document.querySelectorAll('[data-theme-toggle]').forEach((btn) => btn.addEventListener('click', toggleTheme));
}
