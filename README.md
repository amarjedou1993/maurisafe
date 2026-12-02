# Maurisafe

The rebuilt maurisafe.com: public site, back office and reviewer portal for Maurisafe safety training (Nouakchott).

- **Backend:** Laravel 13, PHP 8.3+, MySQL/MariaDB (SQLite for local work and tests).
- **Front end:** hand-written HTML5 (Blade), CSS and vanilla JS. No Tailwind, no Vite, no Node build. Files are served straight from `public/assets/`.
- **Hosting target:** LWS. Nothing needs a queue worker or long-running process.

## Build phases

1. **Foundation** (this code): schema, staff sign-in with mandatory two-factor and lockout, roles, audit log, design system.
2. Public site (home, courses, registration and contact forms, EN/AR).
3. Courses and sessions admin, registrations inbox, staff accounts screen.
4. Trainees, results and exam papers.
5. Reviewer portal.
6. Launch on LWS.

## Run it locally

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed      # demo staff, password "password"
php artisan serve
```

Then open http://localhost:8000/login. Seeded accounts: `super@maurisafe.test`, `admin@maurisafe.test`, `reviewer@maurisafe.test`. Each is asked to set up two-factor at first sign-in. The design system reference is at http://localhost:8000/styleguide (never served in production).

Tests: `php artisan test`. Code style: `./vendor/bin/pint`.

## Staff accounts and roles

Trainees never log in. Every account is staff (`App\Enums\StaffRole`):

| Role | /admin back office | /review portal | Audit log |
| --- | --- | --- | --- |
| super_admin | yes | yes | yes |
| admin | yes | no | no |
| reviewer | no | yes | no |

Create the first super admin on a server with `php artisan maurisafe:create-staff`.

## Sign-in security

- Two-factor (authenticator app, TOTP) is mandatory. The TOTP code is in-house (`App\Support\Totp`, tested against RFC 6238); secrets are encrypted at rest; a code cannot be used twice.
- 8 one-time recovery codes, stored as hashes only.
- 5 wrong passwords or codes lock the account for 15 minutes (`config/maurisafe.php`), plus a per-IP limit of 10 tries a minute.
- Password reset by email never skips two-factor. Changing a password signs out other devices.
- Disabled accounts are signed out mid-session.
- Strict Content-Security-Policy and security headers (`App\Http\Middleware\SecurityHeaders`). Views therefore carry no inline `<script>` or `style=""`.

## Audit log

`App\Support\Audit::record('paper.viewed', $paper)` writes an `audit_logs` row with user, IP and user agent. Passwords and 2FA secrets are redacted. The model refuses updates and deletes. Super admins read it at `/admin/audit-log`.

## Design system

`public/assets/css/maurisafe.css`: tokens (colour, type, space, radius) at the top, then components (`.ms-btn`, `.ms-field`, `.ms-card`, `.ms-table`, `.ms-alert`, `.ms-badge`, app shell, auth screens, public page pieces). Light corporate look (client brief, Dec 2026): white ground, deep teal ink `#0F2A2E` from the logo, safety orange `#F7941D` for actions (orange text uses `#C2410C` for contrast), Plus Jakarta Sans for Latin and Cairo for Arabic. The logo is vector: `public/assets/img/maurisafe-logo.svg` (use `maurisafe-logo-light.svg` on ink, `maurisafe-mark.svg` for the shield alone), redrawn from the client's low-resolution file. All layout uses logical properties, so Arabic (`dir="rtl"`) mirrors with no extra CSS. `public/assets/js/maurisafe.js` adds small enhancements switched on by `data-` attributes.

Translations: English strings are the keys; Arabic is in `lang/ar.json` and `lang/ar/validation.php`.

## Database

Migrations in `database/migrations/`, overview in [`docs/SCHEMA.md`](docs/SCHEMA.md). Tested on SQLite and MariaDB 10.11 (migrate, roll back, migrate again; full test suite passes on both).

## Deploying on LWS (shared hosting notes)

- Point the domain's document root at `public/` (or move `public/` contents to `www/` and fix the paths in `index.php`).
- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `DB_CONNECTION=mysql` (or `mariadb`), `SESSION_SECURE_COOKIE=true`, the LWS SMTP settings for password-reset email.
- `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan config:cache route:cache view:cache`.
