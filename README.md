# Muhammad Umer Qureshi: portfolio

A database-driven portfolio built with **PHP 8, MySQL, Bootstrap 5 and vanilla JavaScript**, designed as **"Woven"**: deep indigo, madder red and bone, with a Sindhi ajrak lattice (an SVG tile used as a CSS mask) as the texture. A single variable typeface (Bricolage Grotesque) carries the personality: the hero name changes weight and width under the pointer, and a swinging ID badge, a tilted skills marquee, poster-style project cards and a bottom-sheet project dialog follow the same system in dark and light themes.

Submitted for Web Engineering (Complex Engineering Problem), MUET Jamshoro.

## What is in the box

| Path | Contents |
|---|---|
| `index.php`, `skills.php`, `projects.php`, `contact.php` | The four public pages (plus `404.php`, the styled not-found page) |
| `admin/` | Password-protected admin area (projects, skills, education, experience, numbers, messages, site text, account) |
| `includes/` | Bootstrap code: config, PDO, validation, auth, CSRF, layout |
| `database/portfolio.sql` | Schema plus sample records, ready to import |
| `database/schema.sql`, `seed.sql` | The same, split (the seed holds a password placeholder) |
| `assets/` | Compiled CSS and JS, self-hosted fonts, images, resume PDF |
| `src/` | SCSS and JS sources, built with `npm run build` |
| `tests/` | Playwright test suite, results and evidence screenshots |
| `docs/SETUP.md` | Installation on XAMPP, database import, admin login, troubleshooting |
| `docs/USER_GUIDE.md` | Using the site and the admin area |

## Quick start

1. Copy this folder to `C:\xampp\htdocs\portfolio`.
2. Start Apache and MySQL in XAMPP.
3. phpMyAdmin, Import, choose `database/portfolio.sql`.
4. Open <http://localhost/portfolio/>. Admin: `/admin/login.php`, user `admin` (password submitted privately).

Full steps: [docs/SETUP.md](docs/SETUP.md).

## Requirement map

| Requirement | Where |
|---|---|
| 3 to 4 pages, semantic HTML, Bootstrap responsive | Four pages; one `h1`, landmarks, skip link; Bootstrap 5.3.3 grid, navbar, forms, modal |
| Content from the database | Projects, technologies, skills, education, experience, headline numbers and site text are all queried (`includes/repo.php`) |
| Admin CRUD with validation | `admin/projects.php`, `project-edit.php`, `manage.php`; rules in `includes/validation.php`; prepared statements only |
| Password protection | `includes/auth.php`: bcrypt, lockout, session rotation, idle timeout |
| Contact form with JS and PHP validation, saved to DB | `contact.php`, `src/js/contact.js`, table `messages` |
| At least two JavaScript features | Live project search and filters, project dialog with deep links, theme switch, command palette, live clock and duration maths, counters, pointer-reactive variable-font hero, swinging ID badge, scroll-driven text reveal, layers accordion, magnetic buttons, form validation |
| Output escaping | `e()` on every dynamic value; strict CSP with per-request nonce |
| Testing with evidence | `tests/RESULTS.md`, `tests/screenshots/` |
