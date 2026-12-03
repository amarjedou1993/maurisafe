<?php

use App\Http\Controllers\Account\SecurityController;
use App\Http\Controllers\Admin\ArchiveController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\ExamController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\PaperController;
use App\Http\Controllers\Admin\RegistrationController;
use App\Http\Controllers\Admin\ResultController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\RosterController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\TraineeController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Auth\TwoFactorSetupController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Review\DashboardController as ReviewDashboard;
use App\Http\Controllers\Review\PaperController as ReviewPaperController;
use App\Http\Controllers\Review\ReviewController as ReviewReviewController;
use App\Http\Controllers\Site\AboutController;
use App\Http\Controllers\Site\ContactController;
use App\Http\Controllers\Site\CourseController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\ReservationController;
use App\Http\Controllers\Site\SitemapController;
use Illuminate\Support\Facades\Route;

// ── Public site ─────────────────────────────────────────────
// Every page exists once per language: English at the root, Arabic under /ar.
// Route names: site.en.courses.show, site.ar.courses.show... Use localized_route().
foreach (config('maurisafe.locales') as $code => $locale) {
    Route::prefix($locale['prefix'])
        ->name("site.{$code}.")
        ->middleware("site.locale:{$code}")
        ->group(function () {
            Route::get('/', HomeController::class)->name('home');
            Route::get('/about', AboutController::class)->name('about');
            Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
            Route::get('/courses/{course:slug}', [CourseController::class, 'show'])->name('courses.show');
            Route::get('/reserve', [ReservationController::class, 'create'])->name('reserve');
            Route::post('/reserve', [ReservationController::class, 'store'])->middleware('throttle:public-forms')->name('reserve.store');
            Route::get('/contact', [ContactController::class, 'create'])->name('contact');
            Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:public-forms')->name('contact.store');
        });
}

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// Old maurisafe.com addresses, kept alive for links and search results.
Route::permanentRedirect('/basic-first-aid', '/courses/basic-first-aid-cpr-aed');
// The fire safety course was dropped (Dec 2026): send old links to the course list.
Route::permanentRedirect('/fire-safety', '/courses');
Route::permanentRedirect('/inscription', '/reserve');

Route::get('/lang/{locale}', LocaleController::class)->name('locale');

// Design system reference, never on the live site.
if (! app()->isProduction()) {
    Route::view('/styleguide', 'styleguide')->name('styleguide');
}

// ── Staff sign-in ───────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:staff-login');

    Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:staff-login');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:staff-login')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:staff-login')->name('password.update');

    // Link sent from Staff accounts: a new member (or a reset) chooses their own password.
    Route::get('/welcome/{token}', [InvitationController::class, 'show'])->name('invitation.show');
    Route::post('/welcome', [InvitationController::class, 'store'])->middleware('throttle:staff-login')->name('invitation.store');
});

// ── Signed-in staff ─────────────────────────────────────────
Route::middleware(['auth', 'staff.active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Reachable before two-factor is set up.
    Route::get('/two-factor/setup', [TwoFactorSetupController::class, 'show'])->name('two-factor.setup');
    Route::post('/two-factor/setup', [TwoFactorSetupController::class, 'store'])->middleware('throttle:staff-login');
    Route::get('/two-factor/recovery-codes', [TwoFactorSetupController::class, 'recoveryCodes'])->name('two-factor.recovery-codes');

    Route::middleware('two-factor')->group(function () {
        Route::get('/account/security', [SecurityController::class, 'show'])->name('account.security');
        Route::put('/account/name', [SecurityController::class, 'updateName'])->name('account.name');
        Route::put('/account/password', [SecurityController::class, 'updatePassword'])->name('account.password');
        Route::post('/account/recovery-codes', [SecurityController::class, 'regenerateRecoveryCodes'])->name('account.recovery-codes');

        // Back office: super admins and admins.
        Route::prefix('admin')->name('admin.')->middleware('staff.area:admin')->group(function () {
            Route::get('/', AdminDashboard::class)->name('dashboard');
            Route::get('/audit-log', [AuditLogController::class, 'index'])->middleware('can:view-audit-log')->name('audit-log');

            // Courses shown on the public site (admins and super admins).
            Route::prefix('courses')->name('courses.')->controller(AdminCourseController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/new', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{course:id}/edit', 'edit')->name('edit');
                Route::put('/{course:id}', 'update')->name('update');
                Route::post('/{course:id}/publish', 'publish')->name('publish');
                Route::post('/{course:id}/unpublish', 'unpublish')->name('unpublish');
                Route::post('/{course:id}/archive', 'archive')->name('archive');
                Route::post('/{course:id}/restore', 'restore')->name('restore');
                Route::delete('/{course:id}', 'destroy')->name('destroy');
            });

            // Dated sessions of a course.
            Route::prefix('sessions')->name('sessions.')->controller(SessionController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/new', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::post('/archive-past', 'archivePast')->name('archive-past');
                Route::get('/{session}/edit', 'edit')->name('edit');
                Route::post('/{session}/archive', 'archive')->name('archive');
                Route::post('/{session}/restore', 'restore')->name('restore');
                Route::put('/{session}', 'update')->name('update');
                Route::delete('/{session}', 'destroy')->name('destroy');
            });

            // A session's trainee list (phase 4).
            Route::controller(RosterController::class)->group(function () {
                Route::get('/sessions/{session}/trainees', 'show')->name('sessions.trainees');
                Route::post('/sessions/{session}/trainees', 'store')->name('sessions.trainees.store');
                Route::post('/sessions/{session}/trainees/from-request/{registration}', 'fromRequest')->name('sessions.trainees.from-request');
                Route::put('/enrollments/{enrollment}', 'update')->name('enrollments.update');
                Route::delete('/enrollments/{enrollment}', 'destroy')->name('enrollments.destroy');
            });

            // Trainees: records kept by staff (trainees never sign in).
            Route::prefix('trainees')->name('trainees.')->controller(TraineeController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/new', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{trainee}', 'show')->name('show');
                Route::get('/{trainee}/edit', 'edit')->name('edit');
                Route::put('/{trainee}', 'update')->name('update');
                Route::post('/{trainee}/enrol', 'enrol')->name('enrol');
                Route::delete('/{trainee}', 'destroy')->name('destroy');
            });

            // Exams, results sheets, and the scanned papers.
            Route::prefix('exams')->name('exams.')->controller(ExamController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/new', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{exam}', 'show')->name('show');
                Route::put('/{exam}/results', 'saveResults')->name('results');
                Route::post('/{exam}/sync', 'sync')->name('sync');
                Route::get('/{exam}/edit', 'edit')->name('edit');
                Route::put('/{exam}', 'update')->name('update');
                Route::delete('/{exam}', 'destroy')->name('destroy');
            });
            Route::prefix('results')->name('results.')->controller(ResultController::class)->group(function () {
                Route::get('/{attempt}', 'show')->name('show');
                Route::put('/{attempt}', 'update')->name('update');
                Route::post('/{attempt}/paper', 'upload')->middleware('throttle:60,1')->name('paper');
            });
            Route::get('/papers/{paper}', [PaperController::class, 'show'])->name('papers.show');

            // Reviews written in the reviewer portal (phase 5).
            Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');

            // Archived courses and sessions: restore or delete.
            Route::get('/archive', [ArchiveController::class, 'index'])->name('archive.index');

            // Inbox: requests and messages from the public site.
            Route::prefix('registrations')->name('registrations.')->controller(RegistrationController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::put('/bulk-status', 'bulkStatus')->name('bulk-status');
                Route::put('/bulk-undo', 'bulkUndo')->name('bulk-undo');
                Route::get('/{registration}', 'show')->name('show');
                Route::put('/{registration}/status', 'updateStatus')->name('status');
                Route::post('/{registration}/notes', 'addNote')->name('notes');
            });
            Route::prefix('messages')->name('messages.')->controller(MessageController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/{message}', 'show')->name('show');
                Route::put('/{message}/status', 'updateStatus')->name('status');
                Route::post('/{message}/notes', 'addNote')->name('notes');
            });

            // Staff accounts: super admins only.
            Route::prefix('staff')->name('staff.')->middleware('can:manage-staff')->controller(StaffController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/new', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{member}', 'show')->name('show');
                Route::get('/{member}/edit', 'edit')->name('edit');
                Route::put('/{member}', 'update')->name('update');
                Route::post('/{member}/deactivate', 'deactivate')->name('deactivate');
                Route::post('/{member}/reactivate', 'reactivate')->name('reactivate');
                Route::post('/{member}/reset-password', 'resetPassword')->name('reset-password');
                Route::post('/{member}/resend-invite', 'resendInvite')->name('resend-invite');
                Route::post('/{member}/reset-two-factor', 'resetTwoFactor')->name('reset-two-factor');
                Route::post('/{member}/unlock', 'unlock')->name('unlock');
                Route::post('/{member}/assignments', 'addAssignment')->name('assignments.store');
                Route::delete('/{member}/assignments/{assignment}', 'removeAssignment')->name('assignments.destroy');
            });
        });

        // Reviewer portal: reviewers (and super admins, to check what reviewers see).
        Route::prefix('review')->name('review.')->middleware('staff.area:review')->group(function () {
            Route::get('/', ReviewDashboard::class)->name('dashboard');
            Route::get('/papers', [ReviewPaperController::class, 'index'])->name('papers.index');
            Route::get('/papers/{attempt}', [ReviewPaperController::class, 'show'])->name('papers.show');
            Route::get('/papers/{attempt}/scan', [ReviewPaperController::class, 'scan'])->middleware('signed')->name('papers.scan');
            Route::post('/papers/{attempt}/review', [ReviewReviewController::class, 'store'])->middleware('throttle:60,1')->name('papers.review');
            Route::get('/reviews', [ReviewReviewController::class, 'index'])->name('reviews.index');
        });
    });
});
