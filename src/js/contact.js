// Contact form: accessible live validation that mirrors the server rules, then submits with fetch().
// Without JavaScript the form posts normally and PHP validates and redirects.
const RULES = {
  name:    { min: 2,  max: 80,   label: 'Name' },
  email:   { min: 3,  max: 160,  label: 'Email' },
  subject: { min: 3,  max: 140,  label: 'Subject' },
  message: { min: 10, max: 3000, label: 'Message' },
};
const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

export function initContact() {
  const form = document.querySelector('[data-contact-form]');
  if (!form) return;

  const summary = form.querySelector('[data-form-error]');
  const summaryTitle = summary.querySelector('.notice__title');
  const summaryList = summary.querySelector('[data-error-list]');
  const success = document.querySelector('[data-success]');
  const submit = form.querySelector('[data-submit]');
  const label = form.querySelector('[data-submit-label]');
  const chars = form.querySelector('[data-chars]');
  const message = form.elements.message;

  function check(name) {
    const rule = RULES[name];
    const value = form.elements[name].value.trim();
    if (!value) return `${rule.label} is required.`;
    if (name === 'email' && !EMAIL_RE.test(value)) return 'Enter a valid email address, like name@example.com.';
    if (value.length < rule.min) return `${rule.label} must be at least ${rule.min} characters.`;
    if (value.length > rule.max) return `${rule.label} must be at most ${rule.max} characters.`;
    return '';
  }

  function show(name, text) {
    const field = form.elements[name];
    const out = form.querySelector(`[data-error-for="${name}"]`);
    out.textContent = text;
    field.classList.toggle('is-invalid', Boolean(text));
    if (text) field.setAttribute('aria-invalid', 'true'); else field.removeAttribute('aria-invalid');
    const hint = `h-${name}`;
    field.setAttribute('aria-describedby', text ? `e-${name} ${hint}` : hint);
  }

  function summarise(errors, title) {
    summaryTitle.textContent = title || 'Please fix the highlighted fields.';
    summaryList.replaceChildren();
    Object.entries(errors).forEach(([name, text]) => {
      const li = document.createElement('li');
      const a = document.createElement('a');
      a.href = `#f-${name}`;
      a.textContent = text;
      a.addEventListener('click', (e) => { e.preventDefault(); form.elements[name].focus(); });
      li.appendChild(a);
      summaryList.appendChild(li);
    });
    summary.hidden = false;
    summary.focus();
  }

  function setBusy(busy) {
    submit.setAttribute('aria-busy', String(busy));
    submit.disabled = busy;
    label.textContent = busy ? 'Sending…' : 'Send message';
  }

  Object.keys(RULES).forEach((name) => {
    const field = form.elements[name];
    field.addEventListener('blur', () => { if (field.value !== '' || field.dataset.touched) { field.dataset.touched = '1'; show(name, check(name)); } });
    field.addEventListener('input', () => { if (field.dataset.touched) show(name, check(name)); });
  });

  const count = () => { chars.textContent = String(message.value.length); };
  message.addEventListener('input', count);
  count();

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const errors = {};
    Object.keys(RULES).forEach((name) => {
      form.elements[name].dataset.touched = '1';
      const text = check(name);
      show(name, text);
      if (text) errors[name] = text;
    });
    if (Object.keys(errors).length) { summarise(errors); return; }

    summary.hidden = true;
    setBusy(true);
    try {
      const res = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { Accept: 'application/json', 'X-Requested-With': 'fetch' },
        credentials: 'same-origin',
      });
      const json = await res.json().catch(() => ({}));
      if (res.ok && json.ok) {
        form.hidden = true;
        success.querySelector('[data-success-text]').textContent = json.message || 'Message sent.';
        success.hidden = false;
        success.focus();
        return;
      }
      const serverErrors = json.errors || {};
      Object.entries(serverErrors).forEach(([name, text]) => { if (form.elements[name]) show(name, text); });
      summarise(serverErrors, json.message || 'The message could not be sent. Please try again.');
    } catch (err) {
      summarise({}, 'The server could not be reached. Check your connection and send it again.');
    } finally {
      setBusy(false);
    }
  });
}
