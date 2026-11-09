// "Copy" buttons (email address).
export function initCopy() {
  document.querySelectorAll('[data-copy]').forEach((btn) => {
    const idle = btn.querySelector('[data-copy-idle]');
    const done = btn.querySelector('[data-copy-done]');
    const status = btn.parentElement.querySelector('[data-copy-status]');
    btn.addEventListener('click', async () => {
      const text = btn.dataset.copy;
      try {
        await navigator.clipboard.writeText(text);
      } catch (e) {
        const ta = document.createElement('textarea');
        ta.value = text; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
        document.body.appendChild(ta); ta.select();
        try { document.execCommand('copy'); } catch (err) { /* nothing more to try */ }
        ta.remove();
      }
      if (idle && done) { idle.hidden = true; done.hidden = false; }
      if (status) status.textContent = 'Email address copied to the clipboard.';
      setTimeout(() => {
        if (idle && done) { idle.hidden = false; done.hidden = true; }
        if (status) status.textContent = '';
      }, 2200);
    });
  });
}
