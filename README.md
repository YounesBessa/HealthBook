# HealthBook

An electronic vaccination record: users log their vaccines and injection dates, and HealthBook works out when each booster is due and flags the overdue and upcoming ones.

**Live demo:** https://healthbook.demo.younesbessa.com (demo account in “Run it locally”, data resets nightly)

![Profile page with booster reminders](docs/screenshots/profile.webp)

> School project (NFactory, November 2020), team of 4 — my role: front-end (site styling, home, profile, header/footer, legal notice page).
> Fork of the team repository [ClemBlue/Sant-Connect-](https://github.com/ClemBlue/Sant-Connect-).

## Features
- Sign up and log in, with a password reset link sent by e-mail (single use, valid for one hour).
- Pick vaccines from a catalogue and record the date of the last injection (when adding it or later).
- Next booster date computed for each vaccine, with "overdue" and "due soon" reminders on the profile and home page.
- Optional weekly e-mail digest of upcoming boosters (cron command).
- Admin back office: dashboard with charts, vaccine catalogue (add, edit, booster interval, enable/disable), user accounts and all recorded vaccinations.

More screenshots: [home page](docs/screenshots/home.webp) · [admin dashboard](docs/screenshots/admin-dashboard.webp) · [profile on mobile](docs/screenshots/profile-mobile.webp)

## Tech stack
**PHP 8.4 (plain PHP, PDO) · MariaDB 11.8 · HTML/CSS · Bootstrap 5.3 · DataTables 2 · Chart.js 4 · PHPMailer · Docker**

## Run it locally
```bash
docker compose -f compose.demo.yaml up -d --build
```
Open <http://localhost:8080> and log in with **demo@example.com / demo-password**
(admin back office: **admin@example.com / admin-password**). The database is created and filled
with demo data on the first start. To wipe it and reload the demo data (e.g. from a nightly cron job):
```bash
docker compose -f compose.demo.yaml exec -T app php bin/reset-demo.php
```

<details><summary>Without Docker (XAMPP/MAMP)</summary>

Requires PHP 8.2+ with `pdo_mysql` and MySQL 8 or MariaDB 10.6+.

```bash
mysql -u root -p -e "CREATE DATABASE sante_connecte CHARACTER SET utf8mb4"
mysql -u root -p sante_connecte < database/01_schema.sql
mysql -u root -p sante_connecte < database/02_seed.sql
composer install           # only needed to send real e-mails (PHPMailer)
php -S localhost:8000
```
Settings are read from environment variables, or from `inc/config.php` if you copy
`inc/config.example.php` there (ignored by git).
</details>

## How it works
- Every page includes `inc/app.php`, which loads the configuration, opens the PDO connection, starts the session and installs an error handler that shows a friendly error page (404, 500, database unavailable).
- `vaccins.delay` is the booster interval in months: next booster = last injection + delay. `inc/reminders.php` turns that into a status (overdue, due within 60 days, up to date, no booster, date missing) for the profile, the home page, the admin charts and `bin/send-reminders.php`.
- Password reset: a random 256-bit token is e-mailed; only its SHA-256 hash is stored, with an expiry date, and it is deleted or marked used after one use.
- Every state change is a POST form with a CSRF token; all output goes through the `e()` escaping helper; login, sign-up and reset requests are rate limited with a small database counter.
- Demo mode (`APP_DEMO=1`): e-mails are written to `storage/mail.log` instead of being sent, the demo accounts cannot be deactivated, and a banner says the data is reset nightly.

<details><summary>Project structure</summary>

```
index.php                  home: login, sign-up, reminder summary when logged in
profil.php                 my vaccines, reminders, catalogue (add with a date)
vaccins.php                POST actions: add / set date / remove a vaccine
mot_de_passe_oublier.php   request a reset link by e-mail
mdp_modif.php              choose a new password from the link
contact.php, mentionlegal.php, logout.php, 404.php
inc/
  app.php                  bootstrap (config, errors, session, DB)
  config.example.php       settings read from environment variables
  function.php             escaping, CSRF, auth, validation, rate limiting, error pages
  reminders.php            booster date and status calculation
  mail.php                 PHPMailer over SMTP, or log file
  header-front.php, footer-front.php, error-page.php
admin/                     back office (dashboard + vaccines, users, vaccinations)
bin/
  reset-demo.php           wipe and reseed the database (demo mode)
  send-reminders.php       e-mail booster reminders (cron)
database/                  01_schema.sql, 02_seed.sql (demo data)
tests/run.php              tests for the reminder and validation helpers
docker/, Dockerfile, compose.demo.yaml
asset/                     CSS, fonts, images
```
</details>

<details><summary>Configuration</summary>

Environment variables (see `.env.example`; `compose.demo.yaml` provides demo defaults):

| Variable | Default | Purpose |
|---|---|---|
| `APP_URL` | `http://localhost:8000` | Public URL, used in e-mailed links |
| `APP_DEMO` | `0` (`1` in compose) | Demo mode: no e-mails sent, demo accounts protected |
| `APP_DEBUG` | `0` | Show error details on the error page |
| `APP_PORT` | `8080` | Host port of the app container |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | `localhost`, `3306`, `sante_connecte`, `root`, empty | Database connection |
| `MAIL_TRANSPORT` | `log` | `smtp` to send with PHPMailer, `log` to write `storage/mail.log` |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASSWORD` | | SMTP server |
| `SMTP_ENCRYPTION` | `tls` | `tls`, `ssl` or `none` |
| `MAIL_FROM`, `MAIL_FROM_NAME` | `no-reply@healthbook.local`, `HealthBook` | Sender |
| `TRUSTED_PROXY_IP_HEADER` | empty | Header holding the visitor IP behind a proxy (e.g. `CF-Connecting-IP`), used by rate limiting |
| `TZ` | `Europe/Paris` | Time zone of PHP and MariaDB (reminder dates) |

Booster reminders by e-mail, e.g. every Monday:
`0 8 * * 1  docker compose -f compose.demo.yaml exec -T app php bin/send-reminders.php` (`--days=30`, `--dry-run`).
Tests: `docker compose -f compose.demo.yaml exec app php tests/run.php`.
</details>

## Notes
- Booster intervals are simplified (one interval per vaccine); HealthBook is a student project, not medical advice.

## Team & credits
Built in about two weeks by Younès Bessa ([YounesBessa](https://github.com/YounesBessa)), Cyril Bationo,
Clément Blin ([ClemBlue](https://github.com/ClemBlue)) and Julien Morel.
Original repository: [ClemBlue/Sant-Connect-](https://github.com/ClemBlue/Sant-Connect-).

- **Clément Blin**: project skeleton, database, profile page and the user/vaccine logic, logout.
- **Julien Morel**: sign-up/login, forgotten-password flow, admin back office (vaccines, users, statistics).
- **`Oliebat` account** (presumably Cyril Bationo): header, logo, contact page, responsive home page.
- **Younès Bessa** (28 of 73 commits, mostly front-end): site styling (`asset/css/style.css`), home page
  forms, header, footer, legal notice and profile page layout; sign-up/login form markup, home page
  text and background images, Montserrat font, logo; legal notice page; contact page markup; fix of a
  division by zero in the admin statistics.

The back office was built on the [SB Admin 2](https://startbootstrap.com/theme/sb-admin-2) template
(MIT, Start Bootstrap), now ported to Bootstrap 5.
