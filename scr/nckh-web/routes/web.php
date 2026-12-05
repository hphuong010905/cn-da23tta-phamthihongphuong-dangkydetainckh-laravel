<?php

use App\Enums\UserRole;
use App\Http\Controllers\Accounts\LecturerApprovalController;
use App\Http\Controllers\Accounts\SchoolStaffController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\RoleHomeController;
use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Controllers\Projects\ProjectDocumentDownloadController;
use App\Http\Controllers\Projects\PostReviewCompletionController;
use App\Http\Controllers\SchoolStaff\ProjectController as SchoolStaffProjectController;
use App\Http\Controllers\SchoolStaff\ProjectProcessingController;
use App\Http\Controllers\SchoolStaff\ProjectReviewScheduleController;
use App\Http\Controllers\SchoolStaff\ProjectReviewResultController;
use App\Http\Controllers\SchoolStaff\ProjectReviewResultAttachmentController;
use App\Http\Controllers\SchoolStaff\PostReviewRequestController;
use App\Http\Controllers\SchoolStaff\ReviewMinuteController;
use App\Http\Controllers\Student\ProjectController;
use App\Http\Controllers\Student\ProjectRevisionController;
use App\Http\Middleware\EnsureAccountIsApproved;
use App\Http\Middleware\EnsureUserHasAnyRole;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Support\Facades\Route;

Route::view('/', 'public.home')->name('public.home');

Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::get('/register/student', [RegisteredUserController::class, 'createStudent'])->name('register.student');
Route::post('/register/student', [RegisteredUserController::class, 'storeStudent'])->name('register.student.store');
Route::get('/register/lecturer', [RegisteredUserController::class, 'createLecturer'])->name('register.lecturer');
Route::post('/register/lecturer', [RegisteredUserController::class, 'storeLecturer'])->name('register.lecturer.store');

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')->name('verification.send');

    Route::get('/app', [RoleHomeController::class, 'index'])->name('home');

    Route::prefix('/app/notifications')
        ->name('notifications.')
        ->middleware(['verified', EnsureUserHasAnyRole::class, EnsureAccountIsApproved::class])
        ->group(function () {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::post('/read-all', [NotificationController::class, 'readAll'])->name('read-all');
            Route::post('/{notification}/open', [NotificationController::class, 'open'])->name('open');
            Route::post('/{notification}/read', [NotificationController::class, 'read'])->name('read');
        });

    Route::middleware(['verified', EnsureUserHasRole::class.':'.UserRole::Lecturer->value])
        ->get('/account/approval-pending', [RoleHomeController::class, 'pending'])
        ->name('account.approval-pending');

    Route::middleware(['verified', EnsureUserHasRole::class.':'.UserRole::Student->value])
        ->get('/app/student', [RoleHomeController::class, 'student'])->name('app.student');

    Route::prefix('/app/student/projects')
        ->name('student.projects.')
        ->middleware(['verified', EnsureUserHasRole::class.':'.UserRole::Student->value])
        ->group(function () {
            Route::get('/', [ProjectController::class, 'index'])->name('index');
            Route::get('/create', [ProjectController::class, 'create'])->name('create');
            Route::post('/', [ProjectController::class, 'store'])->name('store');
            Route::get('/{project}', [ProjectController::class, 'show'])->name('show');
            Route::get('/{project}/documents/{document}/download', [ProjectDocumentDownloadController::class, 'student'])
                ->name('documents.download');
            Route::post('/{project}/revisions', [ProjectRevisionController::class, 'store'])->name('revisions.store');
            Route::post('/{project}/post-review-requests/{postReviewRequest}/submissions', [PostReviewCompletionController::class, 'submit'])
                ->whereNumber('postReviewRequest')->name('post-review-submissions.store');
        });

    Route::middleware(['verified', EnsureUserHasRole::class.':'.UserRole::Lecturer->value, EnsureAccountIsApproved::class])
        ->get('/app/lecturer', [RoleHomeController::class, 'lecturer'])->name('app.lecturer');

    Route::middleware(['verified', EnsureUserHasRole::class.':'.UserRole::SchoolStaff->value])
        ->get('/app/school-staff', [RoleHomeController::class, 'schoolStaff'])->name('app.school-staff');

    Route::prefix('/app/school-staff/projects')
        ->name('school-staff.projects.')
        ->middleware(['verified', EnsureUserHasRole::class.':'.UserRole::SchoolStaff->value])
        ->group(function () {
            Route::get('/', [SchoolStaffProjectController::class, 'index'])->name('index');
            Route::get('/{project}', [SchoolStaffProjectController::class, 'show'])->name('show');
            Route::get('/{project}/documents/{document}/download', [ProjectDocumentDownloadController::class, 'schoolStaff'])
                ->name('documents.download');
            Route::post('/{project}/receive', [ProjectProcessingController::class, 'receive'])->name('receive');
            Route::post('/{project}/supplementation-requests', [ProjectProcessingController::class, 'requestSupplementation'])
                ->name('supplementation-requests.store');
            Route::post('/{project}/review-schedule', [ProjectReviewScheduleController::class, 'store'])
                ->name('review-schedule.store');
            Route::post('/{project}/review-schedule/reschedule', [ProjectReviewScheduleController::class, 'reschedule'])
                ->name('review-schedule.reschedule');
            Route::post('/{project}/review-schedule/cancel', [ProjectReviewScheduleController::class, 'cancel'])
                ->name('review-schedule.cancel');
            Route::post('/{project}/review-results', [ProjectReviewResultController::class, 'store'])
                ->name('review-results.store');
            Route::post('/{project}/review-results/corrections', [ProjectReviewResultController::class, 'correct'])
                ->name('review-results.correct');
            Route::post('/{project}/review-results/{result}/publish', [ProjectReviewResultController::class, 'publish'])
                ->name('review-results.publish');
            Route::post('/{project}/review-results/{result}/attachments', [ProjectReviewResultAttachmentController::class, 'store'])
                ->name('review-results.attachments.store');
            Route::get('/{project}/review-results/{result}/attachments/{attachment}/download', [ProjectReviewResultAttachmentController::class, 'download'])
                ->name('review-results.attachments.download');
            Route::delete('/{project}/review-results/{result}/attachments/{attachment}', [ProjectReviewResultAttachmentController::class, 'destroy'])
                ->name('review-results.attachments.destroy');
            Route::post('/{project}/post-review-requests', [PostReviewRequestController::class, 'store'])
                ->name('post-review-requests.store');
            Route::post('/{project}/post-review-requests/{postReviewRequest}/replace', [PostReviewRequestController::class, 'replace'])
                ->name('post-review-requests.replace');
            Route::post('/{project}/post-review-requests/{postReviewRequest}/publish', [PostReviewRequestController::class, 'publish'])
                ->name('post-review-requests.publish');
            Route::post('/{project}/post-review-requests/{postReviewRequest}/submissions/{submission}/inspect', [PostReviewCompletionController::class, 'inspect'])
                ->whereNumber(['postReviewRequest', 'submission'])->name('post-review-submissions.inspect');
            Route::post('/{project}/review-results/{result}/completion-not-required', [PostReviewCompletionController::class, 'confirmNotRequired'])
                ->whereNumber('result')->name('post-review-completion.not-required');
        });

    Route::prefix('/app/school-staff/review-minutes')
        ->name('school-staff.review-minutes.')
        ->middleware(['verified', EnsureUserHasRole::class.':'.UserRole::SchoolStaff->value])
        ->group(function () {
            Route::get('/create', [ReviewMinuteController::class, 'create'])->name('create');
            Route::post('/', [ReviewMinuteController::class, 'store'])->name('store');
            Route::get('/{minute}', [ReviewMinuteController::class, 'show'])->name('show');
            Route::get('/{minute}/download', [ReviewMinuteController::class, 'download'])->name('download');
        });

    Route::middleware(['verified', EnsureUserHasRole::class.':'.UserRole::Admin->value])
        ->group(function () {
            Route::get('/app/admin', [RoleHomeController::class, 'admin'])->name('app.admin');
            Route::get('/app/admin/lecturers/pending', [LecturerApprovalController::class, 'index'])
                ->name('admin.lecturers.pending');
            Route::post('/app/admin/lecturers/{lecturer}/approve', [LecturerApprovalController::class, 'approve'])
                ->name('admin.lecturers.approve');
            Route::get('/app/admin/staff', [SchoolStaffController::class, 'index'])->name('admin.staff.index');
            Route::get('/app/admin/staff/create', [SchoolStaffController::class, 'create'])->name('admin.staff.create');
            Route::post('/app/admin/staff', [SchoolStaffController::class, 'store'])->name('admin.staff.store');
        });
});

// Read-only UI previews: no authentication, session storage, or form submission.
// Keep these exclusions scoped to the prototype's GET-only routes.
Route::prefix('prototype')->name('prototype.')
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ])
    ->group(function () {
        $samples = require resource_path('prototype/sample-data.php');

        Route::view('/login', 'prototype.login')->name('login');
        Route::view('/dashboard', 'prototype.dashboard', [
            'sampleProjects' => $samples['projects'],
            'sampleEvents' => $samples['events'],
            'sampleTemplates' => $samples['templates'],
        ])->name('dashboard');
        Route::view('/projects', 'prototype.projects', [
            'sampleProjects' => $samples['projects'],
        ])->name('projects');
        Route::view('/projects/create', 'prototype.projects.create')->name('projects.create');
        Route::view('/schedule', 'prototype.schedule', [
            'sampleEvents' => $samples['events'],
        ])->name('schedule');
        Route::view('/documents', 'prototype.documents', [
            'sampleTemplates' => $samples['templates'],
        ])->name('documents');
    });
