# Testing the reviewer portal on Windows (XAMPP, PowerShell)

Two ways: the demo reviewer (fastest), or a real invitation (the full journey).

## 0. Update your copy

```powershell
cd C:\xampp\htdocs\maurisafe        # wherever your copy lives
git fetch origin
git checkout claude/project-thread-pzxqft
git pull
composer install
php artisan migrate
php artisan db:seed --class=DemoReviewSeeder
php artisan serve
```

`migrate` adds one column (the review verdict). The seeder adds two demo reviewers, gives them courses and writes a few reviews. It needs the phase 4 demo data (`DemoTraineeSeeder`); if you start from scratch, `php artisan migrate:fresh --seed` does everything.

## A. Sign in as the demo reviewer

1. Open a **private window** (Ctrl+Shift+N in Chrome or Edge), so your super admin session stays signed in in the normal window.
2. Go to http://localhost:8000/login and sign in with `reviewer@maurisafe.test` / `password`.
3. Type the 6-digit sign-in code. Locally it is not really emailed: open `storage\logs\laravel.log` and search for the latest "sign-in code" (the subject line starts with the code).
4. You land on `/review`. Open **Papers to review**, open a paper, choose **Approve** or **Raise a query**, then **Save and next**.
5. Back in the normal window (super admin): **Inbox > Reviewer comments** shows the review. Open it: the result page shows "Reviewer feedback", and the reviewer now sees "Seen by Maurisafe".

`assessor@maurisafe.test` / `password` is a second reviewer (Arabic, work at height only), handy to check that reviewers only see their own courses.

## B. Invite a real reviewer (the full journey)

1. In the normal window, as super admin: **Settings > Staff accounts > Add a staff member**.
2. Name, an email address, role **Reviewer**, then tick one or more courses under "What can they review?". Create.
3. Locally no email is sent (mail goes to `storage\logs\laravel.log`), so copy the **invitation link shown on screen**.
4. Paste the link in a **private window** and choose a password. They are signed in straight away.
5. The reviewer sees only passed trainees of the ticked courses. To add one single session, open their page under Staff accounts, **What they review**, pick it and **Give access**. **Remove** takes access away at once; their saved reviews are kept.

## Things worth trying

- Type a failed trainee's result address into the reviewer's window: it answers "not found", and **Audit log** shows "Access denied".
- In the reviewer window, try `http://localhost:8000/admin`: refused.
- Change a review: the earlier version stays under "Earlier versions", and the admin sees "Changed, version 2".
- Arabic: switch language from the top bar; everything is translated and right-to-left.
- Super admin: the **Reviewer** switch at the top of the sidebar shows the portal as reviewers see it, read-only.
