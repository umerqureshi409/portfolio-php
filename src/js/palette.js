// Command palette: Ctrl/Cmd + K (or "/") opens a searchable list of pages, projects and actions.
import { toggleTheme } from './theme.js';

export function initPalette() {
  const dialog = document.getElementById('palette');
  const dataEl = document.getElementById('palette-data');
  const openers = document.querySelectorAll('[data-palette-open]');
  if (!dialog || !dataEl || typeof dialog.showModal !== 'function') {
    openers.forEach((b) => { b.hidden = true; });
    return;
  }

  const input = dialog.querySelector('#palette-input');
  const list = dialog.querySelector('#palette-list');
  let data;
  try { data = JSON.parse(dataEl.textContent); } catch (e) { openers.forEach((b) => { b.hidden = true; }); return; }

  const groups = [
    { name: 'Pages', items: data.pages || [] },
    { name: 'Actions', items: data.actions || [] },
    { name: 'Projects', items: data.projects || [] },
  ];
  let visible = [];
  let active = 0;

  function render() {
    const q = input.value.trim().toLowerCase();
    list.replaceChildren();
    visible = [];
    groups.forEach((g) => {
      const matches = g.items.filter((it) => !q || `${it.label} ${it.hint || ''} ${it.find || ''}`.toLowerCase().includes(q));
      if (!matches.length) return;
      const head = document.createElement('li');
      head.className = 'palette__group';
      head.setAttribute('role', 'presentation');
      head.textContent = g.name;
      list.appendChild(head);
      matches.forEach((it) => {
        const li = document.createElement('li');
        li.className = 'palette__item';
        li.setAttribute('role', 'option');
        li.id = `pal-${visible.length}`;
        const label = document.createElement('span');
        label.textContent = it.label;
        li.appendChild(label);
        if (it.hint) {
          const hint = document.createElement('span');
          hint.className = 'palette__hint';
          hint.textContent = it.hint;
          li.appendChild(hint);
        }
        const index = visible.length;
        li.addEventListener('click', () => choose(index));
        li.addEventListener('mousemove', () => setActive(index));
        visible.push({ it, li });
        list.appendChild(li);
      });
    });
    if (!visible.length) {
      const empty = document.createElement('li');
      empty.className = 'palette__empty';
      empty.setAttribute('role', 'presentation');
      empty.textContent = 'Nothing matches. Try a project name or a technology.';
      list.appendChild(empty);
    }
    setActive(0);
  }

  function setActive(i) {
    active = Math.max(0, Math.min(visible.length - 1, i));
    visible.forEach((v, idx) => v.li.setAttribute('aria-selected', String(idx === active)));
    const cur = visible[active];
    if (cur) {
      input.setAttribute('aria-activedescendant', cur.li.id);
      cur.li.scrollIntoView({ block: 'nearest' });
    } else {
      input.removeAttribute('aria-activedescendant');
    }
  }

  function choose(i) {
    const entry = visible[i];
    if (!entry) return;
    const it = entry.it;
    dialog.close();
    if (it.action === 'theme') { toggleTheme(); return; }
    if (it.external) { window.open(it.href, '_blank', 'noopener'); return; }
    if (it.download) {
      const a = document.createElement('a');
      a.href = it.href; a.download = ''; document.body.appendChild(a); a.click(); a.remove();
      return;
    }
    location.href = it.href;
  }

  function open() {
    if (dialog.open) return;
    input.value = '';
    render();
    dialog.showModal();
    input.focus();
  }

  openers.forEach((b) => b.addEventListener('click', open));
  dialog.querySelectorAll('[data-palette-close]').forEach((b) => b.addEventListener('click', () => dialog.close()));
  dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
  input.addEventListener('input', render);
  input.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
    else if (e.key === 'Enter') { e.preventDefault(); choose(active); }
  });

  addEventListener('keydown', (e) => {
    const typing = /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement?.tagName || '') || document.activeElement?.isContentEditable;
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); open(); }
    else if (e.key === '/' && !typing && !dialog.open) { e.preventDefault(); open(); }
  });

  // Show the platform's modifier on the shortcut hint.
  if (/Mac|iPhone|iPad/.test(navigator.platform)) {
    document.querySelectorAll('[data-palette-open] kbd').forEach((k) => { k.textContent = '⌘ K'; });
  }
}
