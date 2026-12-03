# Maurisafe

The rebuilt maurisafe.com: public site, back office and reviewer portal for Maurisafe safety training (Nouakchott).

- **Backend:** Laravel 13, PHP 8.3+, MySQL/MariaDB (SQLite for local work and tests).
- **Front end:** hand-written HTML5 (Blade), CSS and vanilla JS. No Tailwind, no Vite, no Node build. Files are served straight from `public/assets/`.
- **Hosting target:** LWS. Nothing needs a queue worker or long-running process.

## Build phases

1. **Foundation** (done): schema, staff sign-in with mandatory two-factor and lockout, roles, audit log, design system.
2. **Public site** (done): home, courses, course pages, "Reserve a seat" and contact forms, English and Arabic, SEO.
3. **Courses admin** (done): courses (English and Arabic side by side, photo, SEO, publish / take off / archive), sessions, registrations and messages inbox with status and notes, staff accounts screen.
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

Then open http://localhost:8000 (English) or http://localhost:8000/ar (Arabic). Staff sign-in is at http://localhost:8000/login. Seeded accounts: `super@maurisafe.test`, `admin@maurisafe.test`, `reviewer@maurisafe.test`. Each is asked to set up two-factor at first sign-in. The design system reference is at http://localhost:8000/styleguide (never served in production).

Tests: `php artisan test`. Code style: `./vendor/bin/pint`.

## Public site

| Page | English | Arabic |
| --- | --- | --- |
| Home | `/` | `/ar` |
| About | `/about` | `/ar/about` |
| Courses and dates | `/courses` | `/ar/courses` |
| Course page | `/courses/{slug}` | `/ar/courses/{slug}` |
| Reserve a seat (public seat or private team session) | `/reserve` | `/ar/reserve` |
| Contact | `/contact` | `/ar/contact` |

- The URL decides the language, so each page has one address per language (good for Google). Use `localized_route('courses.show', [...])` in code; routes are named `site.en.*` and `site.ar.*`.
- Public pages show only published courses and public, scheduled, future sessions.
- Forms store rows in `registrations` and `contact_messages` (no accounts are created). Spam: hidden honeypot field plus 5 posts a minute / 40 a day per IP. Set `MAURISAFE_NOTIFY_EMAIL` to also get each request by email (a mail failure never loses a request).
- SEO: unique title and description per page, canonical, `hreflang` (en, ar, x-default), Open Graph, schema.org JSON-LD (EducationalOrganization, Course with CourseInstance dates, BreadcrumbList), `/sitemap.xml`, `public/robots.txt` (blocks staff areas). Old addresses `/basic-first-aid`, `/fire-safety` and `/inscription` redirect (301).
- Course catalogue (five courses, EN + AR): `database/seeders/CourseCatalogSeeder.php`. Safe on the live server: `php artisan db:seed --class=CourseCatalogSeeder`. Demo dates (`DemoSessionSeeder`) are local only.
- Photos: drop files into `public/assets/img/photos/` with the names listed in the README there; placeholders disappear on their own.

## Back office: courses, sessions, inbox

| Screen | Address | What it does |
| --- | --- | --- |
| Courses | `/admin/courses` | Add and edit courses, English and Arabic side by side. Drafts are not public; staff can preview them on the public URL. Publishing needs both titles and summaries. Archive hides a course and its dates without deleting anything. |
| Sessions | `/admin/sessions` | Dates, place, language (Arabic or English), fee or "price on request", seats, public or private. Public, scheduled, future sessions of a published course show on the site by themselves. |
| Registrations | `/admin/registrations` | "Reserve a seat" requests: call / WhatsApp buttons, status (new, contacted, enrolled, declined), internal notes. |
| Messages | `/admin/messages` | Contact form messages: opening one marks it read; answered status; notes. |
| Archive | `/admin/archive` | Archived courses and sessions, out of the everyday lists. Restore them, or delete one for good while no request points at it. Past or cancelled sessions are archived from their page or all at once from the Past / Cancelled tab. |

Every list has sortable columns, a filter bar (search, dropdowns, date range) and a pager with 10 / 25 / 50 / 100 rows. Filters, sort and page live in the URL, so a refresh or a shared link shows the same view. Tables never scroll sideways: long text is cut, low-priority columns drop out below 1240 px and rows become cards on phones. Every change is written to the audit log. Course photos are saved in `public/uploads/courses` (no `storage:link` needed), scaled to at most 2000 px wide without cropping. The GD extension makes them lighter; without it the file is kept as sent.

## Staff accounts and roles

Trainees never log in. Every account is staff (`App\Enums\StaffRole`):

| Role | /admin back office | /review portal | Audit log |
| --- | --- | --- | --- |
| super_admin | yes | yes | yes |
| admin | yes | no | no |
| reviewer | no | yes | no |

Create the **first** super admin on a server with `php artisan maurisafe:create-staff`. Everyone after that is added in the back office under **Settings > Staff accounts** (`/admin/staff`, super admins only):

- Add a person (name, email, role, language). They get an email with a private link, valid 7 days, to choose their own password; the link is also shown once on screen in case the email does not arrive. Then they set up two-step sign-in.
- Change role, disable / enable, reset password (old one stops working, new link sent), reset two-step sign-in (lost phone), unlock a locked account.
- Accounts are never deleted, only disabled. You cannot demote or disable yourself, nor the last active super admin. Every action is in the audit log.

## Sign-in security

- Two-factor (authenticator app, TOTP) is mandatory. The TOTP code is in-house (`App\Support\Totp`, tested against RFC 6238); secrets are encrypted at rest; a code cannot be used twice.
- 8 one-time recovery codes, stored as hashes only.
- 5 wrong passwords or codes lock the account for 15 minutes (`config/maurisafe.php`), plus a per-IP limit of 10 tries a minute.
- Password reset by email never skips two-factor. Changing a password signs out other devices.
- Disabled accounts are signed out mid-session.
- Strict Content-Security-Policy and security headers (`App\Http\Middleware\SecurityHeaders`). Views therefore carry no inline `<script>` or `style=""`.

## Audit log

`App\Support\Audit::record('paper.viewed', $paper)` writes an `audit_logs` row with user, IP and user agent. Passwords and 2FA secrets are redacted. The model refuses updates and deletes. Super admins read it at `/admin/audit-log`.

## Back office

- **Dashboard** (`/admin`): sessions in the next 30 days, new registration requests and unread messages (with a 14-day trend), published courses, upcoming sessions with seats requested against capacity, the public inbox, recent activity (super admins see everyone, admins see their own), sign-in security and quick actions. The numbers read the real tables. Local demo requests: `php artisan db:seed --class=DemoInboxSeeder`.
- **Keyboard:** `Ctrl K` (`⌘K` on Mac) or `/` opens "Search or jump to"; `G` then `D` dashboard, `G S` staff accounts, `G A` audit log; `?` lists every shortcut.
- Confirmations after an action show as toasts (bottom corner, leave on their own). Audit entries show plain-language labels (`App\Support\AuditAction`); add new actions there.

## Design system

`public/assets/css/maurisafe.css`: tokens (colour, type, space, radius) at the top, then components (`.ms-btn`, `.ms-field`, `.ms-card`, `.ms-table`, `.ms-alert`, `.ms-badge`, app shell, auth screens, public page pieces). Light corporate look (client brief, Dec 2026): white ground, deep teal ink `#0F2A2E` from the logo, safety orange `#F7941D` for actions (orange text uses `#C2410C` for contrast), Plus Jakarta Sans for Latin and Cairo for Arabic. The logo is vector: `public/assets/img/maurisafe-logo.svg` (use `maurisafe-logo-light.svg` on ink, `maurisafe-mark.svg` for the shield alone), from the client's official logo file. All layout uses logical properties, so Arabic (`dir="rtl"`) mirrors with no extra CSS. `public/assets/js/maurisafe.js` adds small enhancements switched on by `data-` attributes.

Translations: English strings are the keys; Arabic is in `lang/ar.json` and `lang/ar/validation.php`.

## Database

Migrations in `database/migrations/`, overview in [`docs/SCHEMA.md`](docs/SCHEMA.md). Tested on SQLite and MariaDB 10.11 (migrate, roll back, migrate again; full test suite passes on both).

## Deploying on LWS (shared hosting notes)

- Point the domain's document root at `public/` (or move `public/` contents to `www/` and fix the paths in `index.php`).
- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `DB_CONNECTION=mysql` (or `mariadb`), `SESSION_SECURE_COOKIE=true`, the LWS SMTP settings for password-reset email.
- `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan config:cache route:cache view:cache`.
