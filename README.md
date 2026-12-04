# Maurisafe

The rebuilt maurisafe.com: public site, back office and reviewer portal for Maurisafe safety training (Nouakchott).

- **Backend:** Laravel 13, PHP 8.3+, MySQL/MariaDB (SQLite for local work and tests).
- **Front end:** hand-written HTML5 (Blade), CSS and vanilla JS. No Tailwind, no Vite, no Node build. Files are served straight from `public/assets/`.
- **Hosting target:** LWS. Nothing needs a queue worker or long-running process.

## Build phases

1. **Foundation** (done): schema, staff sign-in with a second step and lockout, roles, audit log, design system.
2. **Public site** (done): home, courses, course pages, "Reserve a seat" and contact forms, English and Arabic, SEO.
3. **Courses admin** (done): courses (English and Arabic side by side, photo, SEO, publish / take off / archive), sessions, registrations and messages inbox with status and notes, staff accounts screen.
4. **Trainees, results and exam papers** (done).
5. **Reviewer portal** (this phase): reviewers invited from Staff accounts, scoped to assigned courses or sessions, watermarked view-only papers, approve or raise a query, versioned reviews, admin inbox.
6. Launch on LWS: private preview first at demo.maurisafe.com. Click-by-click guide: [docs/deploy-lws.md](docs/deploy-lws.md) (installer `deploy/lws/setup.sh`, settings `.env.lws.example`, `php artisan maurisafe:mail-test`, `php artisan maurisafe:demo-data`).

## Run it locally

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed      # demo staff, password "password"
php artisan serve
```

Then open http://localhost:8000 (English) or http://localhost:8000/ar (Arabic). Staff sign-in is at http://localhost:8000/login. Seeded accounts: `super@maurisafe.test` (Yahya Ould Taleb), `admin@maurisafe.test` (Lalla Mint Bouna), `reviewer@maurisafe.test` (Hamza Ould Dahi). To give an existing local database these names: `php artisan db:seed --class=DemoStaffSeeder`. Anyone can change their own name under Account security. After the password, a 6-digit sign-in code is "emailed": locally mail goes to `storage/logs/laravel.log`, so look for the latest line starting `Subject: ... is your Maurisafe sign-in code`. The design system reference is at http://localhost:8000/styleguide (never served in production).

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

- Add a person (name, email, role, language). They get an email with a private link, valid 7 days, to choose their own password; the link is also shown once on screen in case the email does not arrive. Later sign-ins ask for a 6-digit code sent to their email.
- Change role, disable / enable, reset password (old one stops working, new link sent), forget remembered devices (lost phone or laptop), unlock a locked account.
- Accounts are never deleted, only disabled. You cannot demote or disable yourself, nor the last active super admin. Every action is in the audit log.

## Reviewer portal

Reviewers are staff accounts with the `reviewer` role, invited from **Settings > Staff accounts** like anyone else (no self sign-up). When "Reviewer" is picked, the same form lets you tick the courses they review; single sessions are added later from their page ("What they review").

| Screen | Address | What it does |
| --- | --- | --- |
| Overview | `/review` | Progress ring, what is waiting, assigned courses with progress, latest reviews. |
| Papers to review | `/review/papers` | Passed trainees in the reviewer's scope. Tabs: To review, Approved, Queries, All; search, course, session and exam-date filters. |
| Review screen | `/review/papers/{id}` | The scan (zoom, rotate, pan) beside the verdict form: **Approve** or **Raise a query** (a query needs a comment). "Save and next" opens the next waiting paper. J / K move between trainees of the same exam. |
| My reviews | `/review/reviews` | Every review in force, with whether Maurisafe has read it. |
| Reviewer comments (admin) | `/admin/reviews` | Inbox of reviews: New, Queries, All. Opening the trainee's result page marks them read; the result page shows a "Reviewer feedback" card with every version. |

Rules enforced on the server (`App\Support\ReviewScope`):

- A reviewer sees only attempts with result **pass** in an assigned course (every session) or an assigned session. Anything else answers 404 and writes `access_denied` to the audit log.
- Reviewers see their own reviews only. Super admins can open the portal to see what reviewers see, read-only (they cannot write reviews). Admins cannot open it.
- Every paper opened is logged (`review.paper_opened`), with no de-duplication.
- Scans are view only: served through a signed link that is tied to the reviewer and the paper and expires after 5 minutes, `Content-Disposition: inline`, `no-store`. JPG and PNG scans have the reviewer's name, email and time drawn into the pixels (GD); PDFs get the same text as an overlay. Right-click, drag and print are blocked on the paper. This deters copying; it cannot stop a phone photo.
- Reviews are never edited or deleted: a change inserts version + 1 and keeps the old row (`review_comments.supersedes_id`, `is_current`).

Demo data: `DemoReviewSeeder` (run by `db:seed`) adds `reviewer@maurisafe.test` (first aid course plus one work at height session) and `assessor@maurisafe.test` (work at height, Arabic), with a few reviews. Password `password`. To add it to an existing local database: `php artisan db:seed --class=DemoReviewSeeder`.

## Sign-in security

- Second step by email (decided 2026-12-04, the client found authenticator apps too hard): after the password, a 6-digit code is emailed in the person's language (`App\Support\LoginCode`). It works once, for 10 minutes; only a keyed hash is stored. "Send a new code" waits 60 seconds and replaces the old code; at most 5 codes per 15 minutes.
- "Remember this device for 30 days" (`App\Support\TrustedDevices`): a random token in an encrypted, HTTP-only cookie, matched against a hash. The password is still needed there. People see and forget their devices under Account security; a super admin can forget someone's devices from Staff accounts. Password resets and disabling an account forget them too.
- 5 wrong passwords or codes lock the account for 15 minutes (`config/maurisafe.php`), plus a per-IP limit of 10 tries a minute.
- Password reset by email never skips the emailed code. Changing a password signs out other devices.
- Every step is in the audit log: codes sent, wrong or expired codes, devices remembered and forgotten, and how each sign-in finished (`email_code`, `trusted_device` or `invitation`).
- Disabled accounts are signed out mid-session.
- Strict Content-Security-Policy and security headers (`App\Http\Middleware\SecurityHeaders`). Views therefore carry no inline `<script>` or `style=""`.

## Audit log

`App\Support\Audit::record('paper.viewed', $paper)` writes an `audit_logs` row with user, IP and user agent. Passwords and 2FA secrets are redacted. The model refuses updates and deletes. Super admins read it at `/admin/audit-log`.

## Back office

- **Dashboard** (`/admin`): sessions in the next 30 days, new registration requests and unread messages (with a 14-day trend), published courses, upcoming sessions with seats requested against capacity, the public inbox, recent activity (super admins see everyone, admins see their own), sign-in security and quick actions. The numbers read the real tables. Local demo requests: `php artisan db:seed --class=DemoInboxSeeder`.
- **Keyboard:** `Ctrl K` (`⌘K` on Mac) or `/` opens "Search or jump to"; `G` then `D` dashboard, `G S` staff accounts, `G A` audit log; `?` lists every shortcut.
- Confirmations after an action show as toasts (bottom corner, leave on their own). Audit entries show plain-language labels (`App\Support\AuditAction`); add new actions there.

## Instant page changes

Clicks feel like a single-page app (React, Next.js) without a rewrite: every page is still a normal Laravel page.

- **Pages swap in place** (all browsers): [Turbo](https://turbo.hotwired.dev) 8 (`public/assets/js/vendor/turbo.min.js`, no build step) turns a link click or a form sent into a swap of the page body. CSS, JS and fonts stay loaded, the header, sidebar and top bar never flash, and the sidebar keeps its scroll position.
- **Fetched before the click**: while the pointer rests on a link, Turbo fetches that page. In Search or jump to (Ctrl K) the highlighted result is fetched too.
- **Back, Forward and pages already seen show at once from memory**, then refresh quietly. Pages holding sign-in codes or exam scans are never kept in memory (`@section('no_page_cache', true)` in a view).
- **Smooth swaps** (Chrome, Edge, Safari 18.2+): the content fades while the header, sidebar and top bar stay put. `public/assets/css/page-transitions.css`. A thin yellow loading bar shows only when a page takes a moment.
- **Full page loads on purpose** for switching language (`dir` changes), signing out (nothing signed-in stays in memory), downloads, and after a deploy changes CSS or JS (`data-turbo-track="reload"`). Add `data-turbo="false"` to any link or form that must load in full.
- **Page scripts** run on every page shown, not once per load: wrap them in `MS.onPage(function (signal, onLeave) { ... })` in `maurisafe.js`, and give listeners on `document` or `window` `{ signal: signal }`. See "Page changes" at the top of `maurisafe.js`.
- **Unsaved changes** still ask in the branded dialog for links, menus, shortcuts, other forms and the Back button.
- **Pages that act just by being opened are never fetched early** (marking a message read, logging a paper view, switching language). They are listed in `config/maurisafe.php` → `no_preload`, and their routes carry the `no.preload` middleware, which refuses early requests on the server too. **A new page like that must be added to both.**

**On your own computer:** XAMPP's PHP comes with OPcache off, which makes every click 2 to 3 times slower than on the live server. Turn it on once with [docs/speed-up-xampp.md](docs/speed-up-xampp.md) (3 minutes).

## Design system

`public/assets/css/maurisafe.css`: tokens (colour, type, space, radius) at the top, then components (`.ms-btn`, `.ms-field`, `.ms-card`, `.ms-table`, `.ms-alert`, `.ms-badge`, app shell, auth screens, public page pieces). Light corporate look (client brief, Dec 2026): white ground, deep teal ink `#0F2A2E` from the logo, safety orange `#F7941D` for actions (orange text uses `#C2410C` for contrast), Plus Jakarta Sans for Latin and Cairo for Arabic. The logo is vector: `public/assets/img/maurisafe-logo.svg` (use `maurisafe-logo-light.svg` on ink, `maurisafe-mark.svg` for the shield alone), from the client's official logo file. All layout uses logical properties, so Arabic (`dir="rtl"`) mirrors with no extra CSS. `public/assets/js/maurisafe.js` adds small enhancements switched on by `data-` attributes.

Translations: English strings are the keys; Arabic is in `lang/ar.json` and `lang/ar/validation.php`.

## Database

Migrations in `database/migrations/`, overview in [`docs/SCHEMA.md`](docs/SCHEMA.md). Tested on SQLite and MariaDB 10.11 (migrate, roll back, migrate again; full test suite passes on both).

## Deploying on LWS (shared hosting notes)

- Point the domain's document root at `public/` (or move `public/` contents to `www/` and fix the paths in `index.php`).
- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `DB_CONNECTION=mysql` (or `mariadb`), `SESSION_SECURE_COOKIE=true`, the LWS SMTP settings for password-reset email.
- `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan optimize` (caches config, routes, events and views in one go; run it again after every deploy, and `php artisan optimize:clear` if a change does not show).
- In the LWS panel, keep PHP 8.3+ with **OPcache on** (it usually is). Without it every page pays to re-read the whole framework.
