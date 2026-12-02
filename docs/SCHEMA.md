# Maurisafe database schema

Laravel 13 migrations for the rebuilt maurisafe.com. Written 2 December 2026.
Tested: all migrations run, roll back and run again on SQLite and on MariaDB 10.11 (Laravel 13.45, PHP 8.3).
The app test suite also passes on MariaDB 10.11.

## How to use

1. `laravel new maurisafe` (or `composer create-project laravel/laravel maurisafe`).
2. Delete the default `database/migrations/0001_01_01_000000_create_users_table.php`.
3. Copy every file from `migrations/` here into `database/migrations/`.
4. `php artisan migrate`.

## Tables

| Table | Purpose | Item |
| --- | --- | --- |
| users | Staff only: super_admin, admin, reviewer. 2FA and lockout columns | all |
| courses | Course profile, language-neutral fields, draft/published/archived | 3 |
| course_translations | All visible course text per locale (en, ar, fr?) | 3 |
| course_sessions | A dated run of a course: dates, place, fees, public or not | 1, 3 |
| trainees | Trainee personal data, never public; ULID in URLs | 1 |
| enrollments | Trainee x course session | 1 |
| exam_sessions | An exam held within a course session | 1 |
| exam_attempts | Trainee x exam session: result, score, certificate no. (the hub) | 1, 2 |
| exam_papers | Scanned paper files on the private disk; soft replace keeps history | 1, 2 |
| reviewer_assignments | Which courses or sessions a reviewer may see | 2 |
| review_comments | Reviewer comments, versioned, never deleted | 2 |
| registrations | Public "Inscription" requests (no account created) | 3 |
| contact_messages | Public consultation/contact form | 3 |
| audit_logs | Append-only log of logins, paper views, uploads, result changes | all |

Plus Laravel's own: password_reset_tokens, sessions, cache, jobs.

## Relationships

```mermaid
erDiagram
    courses ||--o{ course_translations : "text per locale"
    courses ||--o{ course_sessions : "runs as"
    course_sessions ||--o{ enrollments : ""
    trainees ||--o{ enrollments : ""
    course_sessions ||--o{ exam_sessions : "has"
    exam_sessions ||--o{ exam_attempts : ""
    trainees ||--o{ exam_attempts : "sits"
    exam_attempts ||--o{ exam_papers : "scanned as"
    exam_attempts ||--o{ review_comments : "reviewed in"
    users ||--o{ review_comments : "writes (reviewer)"
    users ||--o{ reviewer_assignments : ""
    courses ||--o{ reviewer_assignments : "scope"
    courses ||--o{ registrations : "requested"
    users ||--o{ audit_logs : "acts"
```

## Rules the app must enforce (not expressible in the schema)

- A reviewer only sees attempts with `result = pass` in an assigned course or session.
- `reviewer_assignments`: exactly one of `course_id` / `course_session_id` is set. MySQL allows duplicate rows when a column is NULL, so the model checks for duplicates too.
- The current paper for an attempt is the one with `replaced_at IS NULL`; replacing sets `replaced_at` and `replaced_by_id` on the old row.
- Editing a comment inserts a new row (`version + 1`, `supersedes_id`) and sets `is_current = false` on the old one.
- Every result change, paper view/download/upload and comment writes an `audit_logs` row. Nothing updates or deletes `audit_logs`.
- Status-like columns are strings checked by PHP enums (`App\Enums\...`), not DB enums, so adding a value needs no migration.
- Public pages read only `courses` (published), `course_translations` and `course_sessions` (is_public, scheduled, future).

## Decided

- No trainee logins (Amar, 2 December 2026). The old /inscription sign-up becomes a registration request the admin follows up.

## Guesses to confirm

- Languages: English and Arabic seen on the old site; French assumed possible.
- Default currency MRU.
- One exam per course session is typical, but several are allowed.
