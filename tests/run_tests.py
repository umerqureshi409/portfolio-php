#!/usr/bin/env python3
"""
End-to-end test suite for the portfolio (Playwright + MySQL CLI).

Run against a running site:
    pip install playwright && playwright install chromium
    python3 tests/run_tests.py --base http://127.0.0.1:8080 --admin-password '<password>'

It resets the database from database/portfolio.sql first and restores it afterwards,
writes screenshots to tests/screenshots/ and a results table to tests/RESULTS.md.
"""
import argparse, asyncio, json, os, re, subprocess, sys, time
from datetime import date
from playwright.async_api import async_playwright

ap = argparse.ArgumentParser()
ap.add_argument('--base', default='http://127.0.0.1:8080')
ap.add_argument('--admin-user', default='admin')
ap.add_argument('--admin-password', required=True)
ap.add_argument('--db', default='portfolio_db')
ap.add_argument('--db-user', default='root')
ap.add_argument('--db-pass', default='')
ap.add_argument('--sql', default=os.path.join(os.path.dirname(__file__), '..', 'database', 'portfolio.sql'))
ap.add_argument('--axe', default='', help='path to axe.min.js (optional accessibility scan)')
args = ap.parse_args()

BASE = args.base.rstrip('/')
HERE = os.path.dirname(os.path.abspath(__file__))
SHOTS = os.path.join(HERE, 'screenshots')
os.makedirs(SHOTS, exist_ok=True)
RESULTS = []


def sql(query):
    cmd = ['mysql', f'-u{args.db_user}', '-N', '-B', args.db, '-e', query]
    if args.db_pass:
        cmd.insert(2, f'-p{args.db_pass}')
    return subprocess.check_output(cmd, text=True).strip()


def reset_db():
    cmd = ['mysql', f'-u{args.db_user}', args.db]
    if args.db_pass:
        cmd.insert(2, f'-p{args.db_pass}')
    with open(args.sql, 'rb') as f:
        subprocess.check_call(cmd, stdin=f)


def record(tid, area, name, ok, note=''):
    RESULTS.append({'id': tid, 'area': area, 'name': name, 'ok': bool(ok), 'note': note})
    print(('PASS' if ok else 'FAIL'), tid, name, ('- ' + note) if note else '')


async def shot(page, name, full=False):
    await page.screenshot(path=os.path.join(SHOTS, name + '.png'), full_page=full)


def csrf_from(html):
    m = re.search(r'name="_csrf" value="([a-f0-9]+)"', html)
    return m.group(1) if m else ''


async def admin_login(ctx, user=None, pw=None):
    page = await ctx.new_page()
    await page.goto(BASE + '/admin/login.php')
    await page.fill('#f-username', user or args.admin_user)
    await page.fill('#f-password', pw or args.admin_password)
    await page.click('button[type=submit]')
    await page.wait_for_load_state('networkidle')
    return page


def months_since(iso):
    y, m, d = map(int, iso.split('-'))
    t = date.today()
    months = (t.year - y) * 12 + (t.month - m)
    if t.day < d:
        months -= 1
    return max(0, months)


def dur(months):
    if months < 1:
        return 'less than a month'
    y, m = divmod(months, 12)
    return ' '.join(p for p in [f'{y} yr' if y else '', f'{m} mo' if m else ''] if p)


async def main():
    reset_db()
    sql('DELETE FROM login_attempts')
    async with async_playwright() as p:
        browser = await p.chromium.launch()
        ctx = await browser.new_context(viewport={'width': 1440, 'height': 900}, color_scheme='dark')
        page = await ctx.new_page()
        js_errors = []
        page.on('pageerror', lambda e: js_errors.append(str(e)))
        page.on('console', lambda m: js_errors.append(m.text) if m.type == 'error' else None)

        # ------------------------------------------------------------ A. structure and navigation
        pages = [('home', '/', 'Home'), ('skills', '/skills.php', 'Skills and education'),
                 ('projects', '/projects.php', 'Projects'), ('contact', '/contact.php', 'Contact')]
        titles = set()
        for key, path, label in pages:
            resp = await page.goto(BASE + path, wait_until='networkidle')
            h1 = await page.locator('h1').count()
            main = await page.locator('main#main').count()
            current = await page.locator('nav[aria-label=Primary] a[aria-current=page]').all_inner_texts()
            titles.add(await page.title())
            ok = resp.status == 200 and h1 == 1 and main == 1 and current == [label]
            record(f'A1-{key}', 'Navigation', f'{label} page loads with one h1, a main landmark and aria-current on its link', ok,
                   f'status {resp.status}, h1 x{h1}, current={current}')
        record('A2', 'Navigation', 'Every page has a distinct <title>', len(titles) == 4, f'{len(titles)} unique titles')

        await page.goto(BASE + '/', wait_until='networkidle')
        visited = []
        for label in ['Skills and education', 'Projects', 'Contact', 'Home']:
            await page.locator('nav[aria-label=Primary]').get_by_role('link', name=label, exact=True).click()
            await page.wait_for_load_state('networkidle')
            visited.append(page.url.replace(BASE, '') or '/')
        record('A3', 'Navigation', 'Consistent navigation reaches all four pages from any page', visited == ['/skills.php', '/projects.php', '/contact.php', '/'], str(visited))

        await page.keyboard.press('Tab')
        skip_visible = await page.evaluate("document.activeElement.classList.contains('skip-link')")
        record('A4', 'Accessibility', 'First Tab stop is the skip-to-content link', skip_visible)

        r404 = await page.goto(BASE + '/projects.php?cat=%27%20OR%201=1%20--&q=%27%20OR%20%271%27=%271&status=%3Cscript%3E', wait_until='networkidle')
        txt = await page.locator('body').inner_text()
        record('F13', 'Security', 'Injection strings in the public search/filter URL are harmless (200, no SQL error, no script)',
               r404.status == 200 and 'SQLSTATE' not in txt and 'error in your SQL' not in txt and 'Fatal' not in txt, f'status {r404.status}')

        # ------------------------------------------------------------ B. responsive layout
        overflow_bad = []
        for w in [320, 390, 768, 1024, 1440]:
            c2 = await browser.new_context(viewport={'width': w, 'height': 800})
            pg = await c2.new_page()
            for key, path, label in pages:
                await pg.goto(BASE + path, wait_until='networkidle')
                sw = await pg.evaluate('document.documentElement.scrollWidth')
                if sw > w + 1:
                    overflow_bad.append(f'{key}@{w}={sw}')
            if w == 390:
                for key, path, label in pages:
                    await pg.goto(BASE + path, wait_until='networkidle')
                    await pg.wait_for_timeout(1500)
                    await shot(pg, f'responsive-mobile-{key}', full=(key != 'home'))
            await c2.close()
        record('B1', 'Responsive', 'No horizontal scrolling at 320, 390, 768, 1024 and 1440 px on any page', not overflow_bad, ', '.join(overflow_bad))

        c3 = await browser.new_context(viewport={'width': 390, 'height': 800})
        pg = await c3.new_page()
        await pg.goto(BASE + '/', wait_until='networkidle')
        visible_before = await pg.locator('#nav-collapse').is_visible()
        await pg.click('.navbar-toggler')
        await pg.wait_for_selector('#nav-collapse.show')
        expanded = await pg.get_attribute('.navbar-toggler', 'aria-expanded')
        await pg.wait_for_timeout(450)
        await shot(pg, 'responsive-mobile-nav-open')
        record('B2', 'Responsive', 'Mobile navigation collapses and opens with the toggler (aria-expanded updates)', (not visible_before) and expanded == 'true')
        await c3.close()

        c4 = await browser.new_context(viewport={'width': 768, 'height': 1024})
        pg = await c4.new_page()
        await pg.goto(BASE + '/projects.php', wait_until='networkidle')
        await shot(pg, 'responsive-tablet-projects')
        await c4.close()

        # ------------------------------------------------------------ D. JavaScript features (public)
        await page.goto(BASE + '/projects.php', wait_until='networkidle')
        total = int(sql('SELECT COUNT(*) FROM projects WHERE is_visible=1'))
        cards = await page.locator('.module').count()
        record('C1', 'Dynamic content', 'Project cards on the page equal the visible rows in the database', cards == total, f'{cards} cards, {total} rows')

        await page.fill('#q', 'esp32')
        await page.wait_for_timeout(200)
        shown = await page.locator('.module:not([hidden])').count()
        expected = int(sql("SELECT COUNT(DISTINCT p.id) FROM projects p LEFT JOIN project_technologies pt ON pt.project_id=p.id LEFT JOIN technologies t ON t.id=pt.technology_id JOIN project_categories c ON c.id=p.category_id WHERE p.is_visible=1 AND (LOWER(p.title) LIKE '%esp32%' OR LOWER(p.tagline) LIKE '%esp32%' OR LOWER(p.summary) LIKE '%esp32%' OR LOWER(c.name) LIKE '%esp32%' OR LOWER(t.name) LIKE '%esp32%')"))
        count_text = await page.locator('[data-result-count]').inner_text()
        url_ok = 'q=esp32' in page.url
        await shot(pg if False else page, 'js-project-search')
        record('D1', 'JavaScript', 'Live project search filters cards, updates the count and the shareable URL', shown == expected and count_text == str(shown) and url_ok, f'{shown} shown, DB expects {expected}, URL {page.url.replace(BASE, "")}')

        await page.fill('#q', '')
        await page.locator('.chipset__item', has_text='IoT and embedded').click()
        shown = await page.locator('.module:not([hidden])').count()
        exp = int(sql("SELECT COUNT(*) FROM projects p JOIN project_categories c ON c.id=p.category_id WHERE p.is_visible=1 AND c.slug='iot'"))
        record('D2', 'JavaScript', 'Category filter shows only that area', shown == exp, f'{shown} vs {exp}')

        await page.fill('#q', 'zzzzzz-no-match')
        await page.wait_for_timeout(150)
        empty_visible = await page.locator('[data-empty]').is_visible()
        await shot(page, 'js-project-empty-state')
        await page.locator('[data-empty] [data-reset]').click()
        back = await page.locator('.module:not([hidden])').count()
        record('D3', 'JavaScript', 'Empty state appears for no matches and Clear filters restores every project', empty_visible and back == total, f'{back} after reset')

        await page.locator('.module__open', has_text='MediTrack').click()
        await page.wait_for_selector('#project-modal.show')
        modal_title = await page.locator('#project-modal-title').inner_text()
        has_repo = await page.locator('#project-modal a[href*="github.com/umerqureshi409/MediTrack"]').count()
        await page.wait_for_timeout(400)
        await shot(page, 'js-project-detail-modal')
        await page.keyboard.press('Escape')
        await page.wait_for_selector('#project-modal', state='hidden')
        for _ in range(40):   # Bootstrap fires 'hidden' after the fade-out; poll (page CSP forbids wait_for_function)
            if await page.evaluate("document.activeElement && document.activeElement.dataset.open === 'meditrack'"):
                break
            await page.wait_for_timeout(50)
        focus_back = await page.evaluate("document.activeElement && document.activeElement.dataset.open")
        record('D4', 'JavaScript', 'Project dialog opens with details and links, closes on Escape and returns focus', modal_title == 'MediTrack' and has_repo == 1 and focus_back == 'meditrack', f'title={modal_title}, focus={focus_back}')

        dl = await ctx.new_page()
        await dl.goto(BASE + '/projects.php#kernelviz-os', wait_until='networkidle')
        await dl.wait_for_selector('#project-modal.show')
        record('D5', 'JavaScript', 'Deep link /projects.php#kernelviz-os opens that project dialog on page load', (await dl.locator('#project-modal-title').inner_text()) == 'KernelViz OS')
        await dl.close()

        await page.goto(BASE + '/', wait_until='networkidle')
        before = await page.evaluate("document.documentElement.dataset.theme")
        await page.click('[data-theme-toggle]')
        mid = await page.evaluate("document.documentElement.dataset.theme")
        await page.reload(wait_until='networkidle')
        after = await page.evaluate("document.documentElement.dataset.theme")
        record('D6', 'JavaScript', 'Theme toggle switches dark/light and the choice persists across reloads', before == 'dark' and mid == 'light' and after == 'light', f'{before} -> {mid} -> {after}')
        await page.click('[data-theme-toggle]')

        await page.keyboard.press('Control+k')
        await page.wait_for_selector('dialog#palette[open]')
        await page.fill('#palette-input', 'meditrack')
        await shot(page, 'js-command-palette')
        await page.keyboard.press('Enter')
        await page.wait_for_selector('#project-modal.show')
        record('D7', 'JavaScript', 'Command palette (Ctrl+K) finds a project and opens it', 'projects.php#meditrack' in page.url, page.url.replace(BASE, ''))

        await page.goto(BASE + '/skills.php', wait_until='networkidle')
        rows = sql("SELECT start_date FROM experience WHERE end_date IS NULL ORDER BY start_date DESC").splitlines()
        shown_vals = await page.locator('.entry [data-since]').all_inner_texts()
        exp_vals = [dur(months_since(r)) for r in rows]
        edu = dur(months_since(sql("SELECT start_date FROM education WHERE kind='degree' LIMIT 1")))
        record('D8', 'JavaScript', 'Date-based experience durations match an independent calculation', sorted(shown_vals) == sorted(exp_vals + [edu]), f'page {sorted(shown_vals)} vs expected {sorted(exp_vals + [edu])}')

        await page.goto(BASE + '/', wait_until='networkidle')
        await page.locator('.readings').scroll_into_view_if_needed()
        await page.wait_for_timeout(1800)
        vals = await page.locator('.reading__value').all_inner_texts()
        record('D9', 'JavaScript', 'Headline counters finish on the values stored in the database', vals == ['3.70', '2', '25', '<2 s'], str(vals))

        # ------------------------------------------------------------ E. contact form
        await page.goto(BASE + '/contact.php', wait_until='networkidle')
        await page.click('[data-submit]')
        await page.wait_for_selector('[data-form-error]:not([hidden])')
        n_err = await page.locator('[data-error-list] li').count()
        invalid = await page.locator('[aria-invalid=true]').count()
        focus_summary = await page.evaluate("document.activeElement.hasAttribute('data-form-error')")
        await page.evaluate('window.scrollTo(0,0)'); await page.wait_for_timeout(300); await shot(page, 'contact-validation-errors', full=True)
        record('E1', 'Contact form', 'Empty submit shows an error summary and marks all four fields invalid (client-side)', n_err == 4 and invalid == 4 and focus_summary, f'{n_err} errors, {invalid} aria-invalid, focus on summary={focus_summary}')

        await page.fill('#f-name', 'Test Person'); await page.fill('#f-email', 'not-an-email')
        await page.fill('#f-subject', 'Hello'); await page.fill('#f-message', 'short')
        await page.click('[data-submit]')
        await page.wait_for_timeout(200)
        msgs = await page.locator('[data-error-list] li').all_inner_texts()
        record('E2', 'Contact form', 'Invalid email and too-short message are rejected with specific messages', any('valid email' in m for m in msgs) and any('at least 10' in m for m in msgs), str(msgs))

        await page.fill('#f-email', 'tester@example.com')
        await page.fill('#f-message', 'This is a real test message sent from the automated suite.')
        await page.wait_for_timeout(3200)
        await page.click('[data-submit]')
        await page.wait_for_selector('[data-success]:not([hidden])')
        await shot(page, 'contact-success')
        rows = sql("SELECT COUNT(*) FROM messages WHERE email='tester@example.com'")
        record('E3', 'Contact form', 'Valid submission shows the success state and saves one row in the database', rows == '1', f'{rows} row')

        # server-side validation with JavaScript bypassed (raw HTTP with a real session + token)
        api = ctx.request
        html = await (await api.get(BASE + '/contact.php')).text()
        tok = csrf_from(html)
        await asyncio.sleep(3.2)
        r = await api.post(BASE + '/contact.php', form={'_csrf': tok, 'name': 'x', 'email': 'bad', 'subject': 'a', 'message': 'b', 'website': ''},
                           headers={'Accept': 'application/json', 'X-Requested-With': 'fetch'})
        j = await r.json()
        record('E4', 'Contact form', 'PHP rejects invalid data when JavaScript is bypassed (422 with per-field errors)', r.status == 422 and set(j.get('errors', {})) == {'name', 'email', 'subject', 'message'}, f'{r.status} {list(j.get("errors", {}))}')

        r = await api.post(BASE + '/contact.php', form={'name': 'Valid Name', 'email': 'a@b.co', 'subject': 'Subject', 'message': 'A message long enough.'},
                           headers={'Accept': 'application/json', 'X-Requested-With': 'fetch'})
        record('E5', 'Contact form', 'POST without a CSRF token is refused (419)', r.status == 419, f'{r.status}')

        before = int(sql('SELECT COUNT(*) FROM messages'))
        html = await (await api.get(BASE + '/contact.php')).text(); tok = csrf_from(html)
        await asyncio.sleep(3.2)
        r = await api.post(BASE + '/contact.php', form={'_csrf': tok, 'name': 'Bot', 'email': 'bot@example.com', 'subject': 'Buy now', 'message': 'spam spam spam spam', 'website': 'http://spam.example'},
                           headers={'Accept': 'application/json', 'X-Requested-With': 'fetch'})
        after = int(sql('SELECT COUNT(*) FROM messages'))
        record('E6', 'Contact form', 'Honeypot field filled: nothing is saved but the bot sees success', r.status == 200 and after == before, f'rows {before}->{after}')

        html = await (await api.get(BASE + '/contact.php')).text(); tok = csrf_from(html)
        r = await api.post(BASE + '/contact.php', form={'_csrf': tok, 'name': 'Fast Bot', 'email': 'fast@example.com', 'subject': 'Subject', 'message': 'Submitted instantly by a script.'},
                           headers={'Accept': 'application/json', 'X-Requested-With': 'fetch'})
        record('E7', 'Contact form', 'Form submitted faster than a human can type is refused (429)', r.status == 429, f'{r.status}')

        sql("INSERT INTO messages (name,email,subject,message,ip_address) SELECT 'Filler','f@example.com','filler','filler message text', '127.0.0.1' FROM information_schema.tables LIMIT 6")
        html = await (await api.get(BASE + '/contact.php')).text(); tok = csrf_from(html)
        await asyncio.sleep(3.2)
        r = await api.post(BASE + '/contact.php', form={'_csrf': tok, 'name': 'Over Limit', 'email': 'over@example.com', 'subject': 'Subject', 'message': 'This one exceeds the hourly limit.'},
                           headers={'Accept': 'application/json', 'X-Requested-With': 'fetch'})
        record('E8', 'Contact form', 'More than 5 messages per hour from one IP are refused (429)', r.status == 429, f'{r.status}')
        sql("DELETE FROM messages WHERE name IN ('Filler')")
        sql("UPDATE messages SET created_at = NOW() - INTERVAL 2 DAY")   # clear the rate-limit window for the next tests

        # SQL injection + XSS payloads stored through the form must come back inert
        payload_subject = "x'); DROP TABLE messages;-- <script>window.__xss=1</script>"
        html = await (await api.get(BASE + '/contact.php')).text(); tok = csrf_from(html)
        await asyncio.sleep(3.2)
        r = await api.post(BASE + '/contact.php', form={'_csrf': tok, 'name': "Robert'); DROP TABLE users;--", 'email': 'inj@example.com', 'subject': payload_subject, 'message': "<img src=x onerror=window.__xss=1> ' OR '1'='1"},
                           headers={'Accept': 'application/json', 'X-Requested-With': 'fetch'})
        stored = sql("SELECT COUNT(*) FROM messages WHERE subject LIKE 'x%DROP TABLE%'")
        tables_ok = sql("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='%s' AND table_name='messages'" % args.db)
        record('F14', 'Security', 'SQL-injection text in the contact form is stored as plain data; tables survive (prepared statements)', r.status == 200 and stored == '1' and tables_ok == '1', f'status {r.status}, stored={stored}, messages table exists={tables_ok}')

        # ------------------------------------------------------------ F. admin security
        sql('DELETE FROM login_attempts')
        anon = await browser.new_context(viewport={'width': 1440, 'height': 900})
        areq = anon.request
        gated = ['index.php', 'projects.php', 'project-edit.php', 'project-edit.php?id=1', 'manage.php?e=skills', 'messages.php', 'settings.php', 'password.php']
        bad = []
        for g in gated:
            rr = await areq.get(f'{BASE}/admin/{g}', max_redirects=0)
            if not (rr.status == 303 and rr.headers.get('location', '').endswith('/admin/login.php')):
                bad.append(f'{g}:{rr.status}')
        record('F1', 'Security', 'Every admin page redirects anonymous visitors to the login page', not bad, ', '.join(bad) or f'{len(gated)} URLs checked')

        pg_anon = await anon.new_page()
        await pg_anon.goto(BASE + '/admin/projects.php', wait_until='networkidle')
        await shot(pg_anon, 'admin-unauthorized-redirect')

        n0 = sql('SELECT COUNT(*) FROM projects')
        rr = await areq.post(BASE + '/admin/projects.php', form={'action': 'delete', 'id': '1'}, max_redirects=0)
        n1 = sql('SELECT COUNT(*) FROM projects')
        rr2 = await areq.post(BASE + '/admin/manage.php', form={'e': 'skills', 'action': 'delete', 'id': '1'}, max_redirects=0)
        record('F2', 'Security', 'Unauthenticated POST to delete a project or skill does nothing', n0 == n1 and rr.status == 303 and rr2.status == 303 and sql('SELECT COUNT(*) FROM skills WHERE id=1') == '1', f'projects {n0}->{n1}')

        pg_login = await anon.new_page()
        await pg_login.goto(BASE + '/admin/login.php')
        await pg_login.fill('#f-username', 'admin'); await pg_login.fill('#f-password', 'wrong-password-123')
        await pg_login.click('button[type=submit]')
        e1 = await pg_login.locator('.notice--error').inner_text()
        await pg_login.fill('#f-username', 'nobody'); await pg_login.fill('#f-password', 'wrong-password-123')
        await pg_login.click('button[type=submit]')
        e2 = await pg_login.locator('.notice--error').inner_text()
        await shot(pg_login, 'admin-login-error')
        record('F3', 'Security', 'Wrong password and unknown user give the same message (no account enumeration)', e1.strip() == e2.strip() == 'Incorrect username or password.', e1.strip())

        await pg_login.fill('#f-username', "admin' OR '1'='1' -- "); await pg_login.fill('#f-password', "' OR '1'='1")
        await pg_login.click('button[type=submit]')
        still_login = 'login.php' in pg_login.url
        record('F4', 'Security', "SQL injection in the login form (' OR '1'='1) does not sign in", still_login and await pg_login.locator('.notice--error').count() == 1)

        # lockout: 3 failures so far; two more reach the limit of 5. A CORRECT password must then still be refused.
        for _ in range(2):
            await pg_login.fill('#f-username', 'admin'); await pg_login.fill('#f-password', 'bad-bad-bad-1')
            await pg_login.click('button[type=submit]')
        lock_msg = await pg_login.locator('.notice--error').inner_text()
        btn_disabled = await pg_login.locator('button[type=submit]').is_disabled()
        await shot(pg_login, 'admin-login-lockout')
        tok = csrf_from(await pg_login.content())
        rr = await anon.request.post(BASE + '/admin/login.php', form={'_csrf': tok, 'username': args.admin_user, 'password': args.admin_password}, max_redirects=0)
        record('F5', 'Security', 'After 5 failed attempts the IP is locked out: button disabled, and even the correct password is refused (429)',
               'Too many failed' in (await rr.text()) and btn_disabled and rr.status == 429, f'{lock_msg.strip()} / button disabled={btn_disabled} / correct-password POST -> {rr.status}')
        await anon.close()
        sql('DELETE FROM login_attempts')

        # authenticated session
        actx = await browser.new_context(viewport={'width': 1440, 'height': 900}, color_scheme='dark')
        # Server-side validation is what is under test here, so switch off the browser's own form checks.
        await actx.add_init_script("document.addEventListener('DOMContentLoaded',()=>document.querySelectorAll('form').forEach(f=>f.noValidate=true))")
        apage = await admin_login(actx)
        cookies = await actx.cookies()
        sess = [c for c in cookies if c['name'] == 'uq_portfolio']
        flags_ok = bool(sess) and sess[0]['httpOnly'] and sess[0]['sameSite'] == 'Lax'
        landed = apage.url.endswith('/admin/index.php')
        await shot(apage, 'admin-dashboard')
        record('F6', 'Security', 'Correct credentials sign in; session cookie is HttpOnly and SameSite=Lax', landed and flags_ok, f'landed={landed}, cookie={sess[0]["httpOnly"], sess[0]["sameSite"] if sess else None}')

        areq2 = actx.request
        rr = await areq2.post(BASE + '/admin/projects.php', form={'action': 'delete', 'id': '1'}, max_redirects=0)
        record('F7', 'Security', 'Signed-in POST without a CSRF token is refused (419) and deletes nothing', rr.status == 419 and sql('SELECT COUNT(*) FROM projects WHERE id=1') == '1', f'{rr.status}')

        hdr = (await areq2.get(BASE + '/admin/index.php')).headers
        pub = (await ctx.request.get(BASE + '/')).headers
        need = ['content-security-policy', 'x-content-type-options', 'x-frame-options', 'referrer-policy']
        missing = [h for h in need if h not in pub or h not in hdr]
        record('F8', 'Security', 'Security headers (CSP, nosniff, frame-deny, referrer policy) on public and admin pages; admin is noindex', not missing and 'noindex' in hdr.get('x-robots-tag', ''), f'missing={missing}')

        # ---------------------------------------------------- admin CRUD: projects
        await apage.goto(BASE + '/admin/project-edit.php', wait_until='networkidle')
        await apage.fill('#f-title', '<img src=x onerror=window.__xss=1> Test Project')
        await apage.fill('#f-slug', 'BAD SLUG!')
        await apage.fill('#f-tagline', '')
        await apage.fill('#f-live_url', 'javascript:alert(1)')
        await apage.fill('#f-sort_order', '99999')
        await apage.click('button[type=submit]:has-text("Add project")')
        await apage.wait_for_load_state('networkidle')
        errs = await apage.locator('[data-error-summary] li').all_inner_texts()
        await shot(apage, 'admin-project-validation-errors', full=True)
        no_row = sql("SELECT COUNT(*) FROM projects WHERE title LIKE '%Test Project%'") == '0'
        record('F9', 'Admin CRUD', 'Project form rejects bad slug, empty tagline, javascript: URL and out-of-range order; nothing saved', len(errs) >= 5 and no_row, f'{len(errs)} errors: ' + ' | '.join(errs))

        await apage.goto(BASE + '/admin/project-edit.php', wait_until='networkidle')
        await apage.fill('#f-title', '<img src=x onerror=window.__xss=1> Test Project')
        await apage.fill('#f-slug', 'cs-muet-website')
        await apage.fill('#f-tagline', 'A tagline for the test project.')
        await apage.fill('#f-summary', 'Summary text.')
        await apage.fill('#f-details', 'First point\nSecond point')
        await apage.fill('#f-technologies', 'PHP, MySQL, Bootstrap, php')
        await apage.click('button[type=submit]:has-text("Add project")')
        await apage.wait_for_load_state('networkidle')
        dup = await apage.locator('[data-error-summary]').inner_text()
        record('F10', 'Admin CRUD', 'Duplicate project slug is rejected by server-side validation', 'already uses this address slug' in dup, dup.replace('\n', ' ')[:120])

        await apage.fill('#f-slug', 'test-project')
        await apage.check('#f-is_featured')
        await apage.click('button[type=submit]:has-text("Add project")')
        await apage.wait_for_load_state('networkidle')
        flash = await apage.locator('.notice--success').inner_text()
        await shot(apage, 'admin-project-created')
        rows = sql("SELECT COUNT(*) FROM projects WHERE slug='test-project'")
        techs = sql("SELECT GROUP_CONCAT(t.name ORDER BY t.name) FROM project_technologies pt JOIN technologies t ON t.id=pt.technology_id JOIN projects p ON p.id=pt.project_id WHERE p.slug='test-project'")
        record('C2', 'Admin CRUD', 'Create: valid project is inserted with de-duplicated technologies and an audit entry',
               rows == '1' and techs == 'Bootstrap,MySQL,PHP' and 'Added' in flash and int(sql("SELECT COUNT(*) FROM audit_log WHERE action='create' AND entity='project'")) == 1, f'techs={techs}')

        await page.goto(BASE + '/projects.php', wait_until='networkidle')
        new_cards = await page.locator('.module').count()
        xss_flag = await page.evaluate('window.__xss === undefined')
        injected_img = await page.locator('.module img[src="x"]').count()
        title_text = await page.locator('#test-project .module__open').inner_text()
        record('C3', 'Dynamic content', 'New record appears on the public Projects page without editing any HTML', new_cards == total + 1, f'{new_cards} cards (was {total})')
        record('F11', 'Security', 'HTML/JS in a project title is escaped on output: shown as text, never executed', xss_flag and injected_img == 0 and '<img' in title_text, f'rendered as: {title_text!r}')
        await shot(page, 'public-new-project-visible')
        await page.goto(BASE + '/', wait_until='networkidle')
        home_feat = await page.locator('.work__item').count()
        record('C4', 'Dynamic content', 'A project marked "feature" appears in the home page Selected work list', home_feat == 5, f'{home_feat} items')

        pid = sql("SELECT id FROM projects WHERE slug='test-project'")
        await apage.goto(f'{BASE}/admin/project-edit.php?id={pid}', wait_until='networkidle')
        await apage.fill('#f-title', 'Edited Test Project')
        await apage.click('button[type=submit]:has-text("Save changes")')
        await apage.wait_for_load_state('networkidle')
        await page.goto(BASE + '/projects.php', wait_until='networkidle')
        edited = await page.locator('#test-project .module__open').inner_text()
        record('C5', 'Admin CRUD', 'Update: editing a project changes the public page immediately', edited == 'Edited Test Project', edited)

        await apage.goto(BASE + '/admin/projects.php?q=Edited', wait_until='networkidle')
        await apage.locator('form[data-confirm] button.btn-danger').first.click()
        await apage.wait_for_selector('dialog#confirm-dialog[open]')
        await shot(apage, 'admin-delete-confirmation')
        await apage.locator('dialog#confirm-dialog [value=ok]').click()
        await apage.wait_for_selector('.notice--success')
        gone = sql("SELECT COUNT(*) FROM projects WHERE slug='test-project'") == '0'
        orphans = sql("SELECT COUNT(*) FROM project_technologies WHERE project_id=%s" % pid) == '0'
        await page.goto(BASE + '/projects.php', wait_until='networkidle')
        back_cards = await page.locator('.module').count()
        record('C6', 'Admin CRUD', 'Delete (with confirmation dialog): row, technology links and public card are all gone', gone and orphans and back_cards == total, f'cards {back_cards}')

        # ---------------------------------------------------- admin CRUD: skills (generic engine) and settings
        await apage.goto(BASE + '/admin/manage.php?e=skills&new=1', wait_until='networkidle')
        await apage.fill('#f-name', 'Test Skill XYZ')
        await apage.fill('#f-proficiency', '11')
        await apage.click('button[type=submit]:has-text("Add skill")')
        await apage.wait_for_load_state('networkidle')
        e = await apage.locator('[data-error-summary]').inner_text()
        await apage.fill('#f-proficiency', '7')
        await apage.click('button[type=submit]:has-text("Add skill")')
        await apage.wait_for_load_state('networkidle')
        await page.goto(BASE + '/skills.php', wait_until='networkidle')
        on_page = await page.locator('.skill__name', has_text='Test Skill XYZ').count()
        record('C7', 'Admin CRUD', 'Skills: level 11 is rejected; level 7 saves and shows on the Skills page', 'between 1' in e and on_page == 1, e.replace('\n', ' ')[:90])
        sid = sql("SELECT id FROM skills WHERE name='Test Skill XYZ'")
        await apage.goto(f'{BASE}/admin/manage.php?e=skills', wait_until='networkidle')
        await apage.locator('form[data-confirm]', has=apage.locator(f'input[name=id][value="{sid}"]')).locator('button').click()
        await apage.locator('dialog#confirm-dialog [value=ok]').click()
        await apage.wait_for_load_state('networkidle')
        for _ in range(20):   # the page transition can delay the redirect slightly
            if sql("SELECT COUNT(*) FROM skills WHERE name='Test Skill XYZ'") == '0':
                break
            await apage.wait_for_timeout(250)
        record('C8', 'Admin CRUD', 'Skills: delete removes it from the database', sql("SELECT COUNT(*) FROM skills WHERE name='Test Skill XYZ'") == '0')

        # referential integrity: a project area in use cannot be deleted
        await apage.goto(BASE + '/admin/manage.php?e=project_categories', wait_until='networkidle')
        await apage.locator('form[data-confirm]').first.locator('button').click()
        await apage.locator('dialog#confirm-dialog [value=ok]').click()
        await apage.wait_for_load_state('networkidle')
        err_txt = await apage.locator('.notice--error').inner_text()
        record('C9', 'Admin CRUD', 'Deleting a project area that still has projects is blocked by the foreign key with a clear message', 'still in use' in err_txt and sql('SELECT COUNT(*) FROM project_categories') == '5', err_txt.strip())

        await apage.goto(BASE + '/admin/settings.php', wait_until='networkidle')
        await apage.fill('#f-availability', 'Available for a summer internship')
        await apage.fill('#f-email', 'not-an-email')
        await apage.click('button[type=submit]:has-text("Save site text")')
        await apage.wait_for_load_state('networkidle')
        bad_email = await apage.locator('[data-error-summary]').count() == 1
        await apage.fill('#f-email', 'umerq7743@gmail.com')
        await apage.click('button[type=submit]:has-text("Save site text")')
        await apage.wait_for_load_state('networkidle')
        await page.goto(BASE + '/', wait_until='networkidle')
        avail = await page.locator('.readouts').inner_text()
        record('C10', 'Admin CRUD', 'Site text: invalid email rejected; edited availability line appears on the home page', bad_email and 'summer internship' in avail)

        # messages inbox: payloads from E-tests must be escaped
        await apage.goto(BASE + '/admin/messages.php', wait_until='networkidle')
        unread_badge = await apage.locator('.count-badge').count()
        await apage.locator('a', has_text='DROP TABLE messages').first.click()
        await apage.wait_for_load_state('networkidle')
        xss_admin = await apage.evaluate('window.__xss === undefined')
        body_html = await apage.locator('.message__body').inner_html()
        await shot(apage, 'admin-message-escaped')
        record('F12', 'Security', 'Stored injection text is escaped in the admin inbox (no script execution, no live tags)', xss_admin and '&lt;img' in body_html and '<img' not in body_html, 'rendered as text')
        record('C11', 'Admin CRUD', 'Inbox shows contact-form messages, unread badge, and marks a message read when opened', unread_badge == 1 and sql("SELECT COUNT(*) FROM messages WHERE is_read=0 AND subject LIKE 'x%DROP%'") == '0')

        # password change validation
        await apage.goto(BASE + '/admin/password.php', wait_until='networkidle')
        await apage.fill('#f-current', 'definitely-wrong'); await apage.fill('#f-new', 'short'); await apage.fill('#f-confirm', 'different')
        await apage.click('button:has-text("Change password")')
        await apage.wait_for_load_state('networkidle')
        pw_errs = await apage.locator('[data-error-summary] li').all_inner_texts()
        await shot(apage, 'admin-password-validation')
        record('F15', 'Admin CRUD', 'Password change rejects wrong current password, short new password and mismatch', len(pw_errs) == 3, str(pw_errs))

        # logout via GET must not log out; POST does
        sid_before = [c for c in await actx.cookies() if c['name'] == 'uq_portfolio'][0]['value']
        await apage.goto(BASE + '/admin/logout.php', wait_until='networkidle')
        await apage.goto(BASE + '/admin/index.php', wait_until='networkidle')
        still_in = apage.url.endswith('/admin/index.php')
        await apage.click('button:has-text("Sign out")')
        await apage.wait_for_load_state('networkidle')
        await apage.goto(BASE + '/admin/index.php', wait_until='networkidle')
        out = apage.url.endswith('/admin/login.php')
        record('F16', 'Security', 'Logout needs a POST with CSRF token (GET does nothing); afterwards admin pages are gated again', still_in and out)

        # session id rotation on login
        apage = await admin_login(actx)
        sid_after = [c for c in await actx.cookies() if c['name'] == 'uq_portfolio'][0]['value']
        record('F17', 'Security', 'Session ID changes after login (session fixation defence)', sid_before != sid_after)

        # ------------------------------------------------------------ G. accessibility scan
        if args.axe and os.path.exists(args.axe):
            axe_ctx = await browser.new_context(viewport={'width': 1440, 'height': 900}, bypass_csp=True)
            for theme in ['dark', 'light']:
                await axe_ctx.add_init_script(f"try{{localStorage.setItem('theme','{theme}')}}catch(e){{}}")
                pg = await axe_ctx.new_page()
                for key, path, label in pages + [('login', '/admin/login.php', 'Login')]:
                    await pg.goto(BASE + path, wait_until='networkidle')
                    await pg.wait_for_timeout(1700)
                    await pg.add_script_tag(path=args.axe)
                    res = await pg.evaluate("axe.run(document, {runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa','best-practice']}}).then(r=>r.violations.map(v=>({id:v.id,impact:v.impact,n:v.nodes.length,t:v.nodes.slice(0,2).map(n=>n.target.join(' '))})))")
                    serious = [v for v in res if v['impact'] in ('serious', 'critical')]
                    record(f'G-{key}-{theme}', 'Accessibility', f'axe-core scan, {label} page, {theme} theme: no serious or critical WCAG 2.1 AA violations',
                           not serious, 'violations: ' + (json.dumps(res) if res else 'none'))
                await pg.close()
                await axe_ctx.clear_cookies()
            await axe_ctx.close()

        record('H1', 'Robustness', 'No uncaught JavaScript errors or console errors during the whole run', not js_errors, '; '.join(js_errors[:3]))
        await browser.close()

    reset_db()
    sql('DELETE FROM login_attempts')

    passed = sum(1 for r in RESULTS if r['ok'])
    with open(os.path.join(HERE, 'results.json'), 'w') as f:
        json.dump(RESULTS, f, indent=2)
    with open(os.path.join(HERE, 'RESULTS.md'), 'w') as f:
        f.write(f'# Test results\n\n{passed} of {len(RESULTS)} checks passed. Generated by tests/run_tests.py.\n\n')
        f.write('| ID | Area | Check | Result | Evidence |\n|---|---|---|---|---|\n')
        for r in RESULTS:
            note = r['note'].replace('|', '/').replace('\n', ' ')[:200]
            f.write(f"| {r['id']} | {r['area']} | {r['name']} | {'Pass' if r['ok'] else '**FAIL**'} | {note} |\n")
    print(f'\n{passed}/{len(RESULTS)} passed')
    sys.exit(0 if passed == len(RESULTS) else 1)


asyncio.run(main())
