// Live local time for the owner (Pakistan Standard Time) and date-based experience calculation.
const TZ = 'Asia/Karachi';

export function initClock() {
  const clocks = document.querySelectorAll('[data-clock]');
  if (clocks.length) {
    const fmt = new Intl.DateTimeFormat('en-GB', { timeZone: TZ, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
    const tick = () => {
      const now = new Date();
      const text = fmt.format(now);
      clocks.forEach((el) => { el.textContent = text; el.setAttribute('datetime', now.toISOString()); });
    };
    tick();
    let timer = setInterval(tick, 1000);
    document.addEventListener('visibilitychange', () => {
      clearInterval(timer);
      if (!document.hidden) { tick(); timer = setInterval(tick, 1000); }
    });
  }

  document.querySelectorAll('[data-since]').forEach((el) => {
    const since = new Date(el.dataset.since + 'T00:00:00');
    if (!Number.isNaN(since.getTime())) el.textContent = elapsed(since, new Date());
  });
}

/** Whole months between two dates, written as "1 yr 9 mo". */
export function elapsed(from, to) {
  let months = (to.getFullYear() - from.getFullYear()) * 12 + (to.getMonth() - from.getMonth());
  if (to.getDate() < from.getDate()) months -= 1;
  months = Math.max(0, months);
  if (months < 1) return 'less than a month';
  const y = Math.floor(months / 12);
  const m = months % 12;
  return [y ? `${y} yr` : '', m ? `${m} mo` : ''].filter(Boolean).join(' ');
}
