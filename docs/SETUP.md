# Setup guide (XAMPP, Windows)

Time needed: about five minutes. No Node.js, Composer or internet connection is required to run the site: the compiled CSS, JavaScript and fonts are included.

## 1. Requirements

| Item | Version | Notes |
|---|---|---|
| XAMPP | any build with PHP 8.0 or newer | Apache and MySQL (MariaDB) modules |
| Browser | any current Chrome, Edge, Firefox or Safari | |

## 2. Put the files in place

1. Unzip the submission.
2. Copy the folder `portfolio` to `C:\xampp\htdocs\` so that `C:\xampp\htdocs\portfolio\index.php` exists.
   The folder can be renamed; the site works from any sub-folder (or from the web root).

## 3. Start the services

1. Open the **XAMPP Control Panel**.
2. Click **Start** next to **Apache** and next to **MySQL**. Both rows turn green.

## 4. Import the database

The file `database/portfolio.sql` creates the database `portfolio_db`, all tables, constraints and the sample records (16 projects, 9 skill groups, education, experience, headline numbers, site text and the admin account).

**With phpMyAdmin (easiest)**

1. Open <http://localhost/phpmyadmin>.
2. Click the **Import** tab (do not select a database first).
3. **Choose file**, select `portfolio\database\portfolio.sql`, then press **Import** at the bottom.
4. `portfolio_db` appears in the left-hand list.

**With the command line (alternative)**

```
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\portfolio\database\portfolio.sql
```

Importing again at any time resets the data to the sample state.

## 5. Open the site

| Address | What it is |
|---|---|
| <http://localhost/portfolio/> | Public site |
| <http://localhost/portfolio/admin/login.php> | Admin area |

Admin user name: `admin`. The password is **submitted privately** with the assignment (it is deliberately not written in any file of the project).

## 6. Database settings (only if yours differ)

The defaults match a fresh XAMPP install: host `127.0.0.1`, port `3306`, database `portfolio_db`, user `root`, empty password. If you set a MySQL password or use another port:

1. Copy `includes\config.local.sample.php` to `includes\config.local.php`.
2. Edit the values you need. Nothing else has to change.

If the database cannot be reached the site shows a plain explanation page instead of an error trace.

## 7. Reset or change the admin password

Inside the admin area: **Account** in the sidebar, enter the current password and a new one (at least 10 characters).

If the password is lost, run this from a Command Prompt (it only works from the command line, never from the browser):

```
cd C:\xampp\htdocs\portfolio
C:\xampp\php\php.exe tools\set_admin_password.php admin "a-new-long-password"
```

## 8. Troubleshooting

| Symptom | Cause and fix |
|---|---|
| "The database is not reachable" | MySQL is not started, or `portfolio.sql` has not been imported, or `config.local.php` has wrong credentials. |
| Page is unstyled / 404 on `assets/...` | The folder was copied one level too deep (`htdocs\portfolio\portfolio\`). `index.php` must sit directly in the site folder. |
| 500 Internal Server Error on every page | Your Apache ignores a directive in `.htaccess`. Rename `.htaccess` to `.htaccess.off`; the site works without it (you only lose the extra file blocking and caching). |
| Port 80 in use, Apache will not start | Another program (often Skype or IIS) uses it. Change Apache to port 8080 in XAMPP (Config, then `httpd.conf`) and browse to `http://localhost:8080/portfolio/`. |
| Admin login says "Too many failed sign-in attempts" | Five wrong passwords lock that address for 15 minutes. Wait, or run `DELETE FROM login_attempts;` in phpMyAdmin (SQL tab, database `portfolio_db`). |
| Contact form says "wait a moment" | The form refuses submissions made within 3 seconds of the page opening (anti-bot). Try again. |

## 9. Optional: rebuilding the CSS and JavaScript

Only needed if you edit files in `src/`.

```
cd portfolio
npm install
npm run build
```

This compiles a trimmed Bootstrap 5.3.3 plus the custom theme (`src/scss`) into `assets/css/main.css` and bundles `src/js` into `assets/js`.

## 10. Optional: running the automated tests

Needs Python 3, Playwright (`pip install playwright` then `playwright install chromium`), the `mysql` command line client on the PATH, and the site running.

```
python tests/run_tests.py --base http://localhost/portfolio --admin-password "<password>" --axe path\to\axe.min.js
```

The suite resets the database from `portfolio.sql`, runs 65 checks, writes screenshots to `tests/screenshots/` and a results table to `tests/RESULTS.md`, then resets the database again. Do not run it against a site holding data you want to keep.
