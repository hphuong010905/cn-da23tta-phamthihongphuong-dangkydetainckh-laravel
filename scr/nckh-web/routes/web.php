<?php

use App\Enums\UserRole;
use App\Http\Controllers\Accounts\AccountStatusController;
use App\Http\Controllers\Accounts\LecturerApprovalController;
use App\Http\Controllers\Accounts\ProfileController;
use App\Http\Controllers\Accounts\SchoolStaffController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\RoleHomeController;
use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Controllers\Projects\ProjectDocumentDownloadController;
use App\Http\Controllers\Projects\ExecutionDocumentController;
use App\Http\Controllers\Projects\AcceptanceController;
use App\Http\Controllers\Projects\ExtensionController;
use App\Http\Controllers\Projects\ProgressController;
use App\Http\Controllers\Projects\ResearchStatisticsController;
use App\Http\Controllers\Projects\ReferenceTemplateController;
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
use App\Http\Middleware\EnsureExecutionDocumentsReady;
use App\Http\Middleware\EnsureAcceptanceReady;
use App\Http\Middleware\EnsureExtensionsReady;
use App\Http\Middleware\EnsureProgressReady;
use App\Http\Middleware\EnsureUserHasAnyRole;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Support\Facades\Route;

Route::view('/', 'public.home')->name('public.home');
Route::get('/bieu-mau', [ReferenceTemplateController::class, 'index'])->name('templates.index');
Route::get('/bieu-mau/{template}/tai', [ReferenceTemplateController::class, 'download'])
    ->whereNumber('template')->name('templates.download');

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

    Route::middleware(EnsureUserHasAnyRole::class)->group(function () {
        Route::get('/app/profile', [ProfileController::class, 'show'])->name('account.profile');
        Route::patch('/app/profile/password', [ProfileController::class, 'updatePassword'])
            ->middleware('throttle:5,1,profile-password:')->name('account.password.update');
    });

    Route::prefix('/app/acceptance/{project}')->name('acceptance.')
        ->where(array_fill_keys(['project', 'application', 'result', 'submission', 'document', 'attachment', 'link'], '[0-9]+'))
        ->middleware(['verified', EnsureUserHasAnyRole::class, EnsureAccountIsApproved::class, EnsureAcceptanceReady::class])
        ->controller(AcceptanceController::class)->group(function () {
            Route::get('/', 'show')->name('show');
            Route::post('/applications', 'submit')->name('submit');
            Route::post('/applications/{application}/review', 'review')->name('review');
            Route::post('/applications/{application}/inspect', 'inspect')->name('inspect');
            Route::post('/authority', 'authority')->name('authority');
            Route::post('/applications/{application}/council', 'council')->name('council');
            Route::post('/applications/{application}/schedule', 'schedule')->name('schedule');
            Route::post('/applications/{application}/results', 'recordResult')->name('record-result');
            Route::patch('/applications/{application}/results/{result}', 'updateResult')->name('update-result');
            Route::post('/applications/{application}/results/{result}/publish', 'publish')->name('publish');
            Route::post('/final', 'submitFinal')->name('submit-final');
            Route::post('/final/{submission}/review', 'reviewFinal')->name('review-final');
            Route::post('/close', 'close')->name('close');
            Route::get('/applications/{application}/documents/{document}', 'downloadDocument')->name('download-document');
            Route::get('/applications/{application}/results/{result}/files/{attachment}', 'downloadEvidence')->name('download-evidence');
            Route::get('/authority/{link}/file', 'downloadAuthority')->name('download-authority');
        });

    Route::prefix('/app/extensions/{project}')->where(['project' => '[0-9]+'])->name('extensions.')
        ->middleware(['verified', EnsureUserHasAnyRole::class, EnsureAccountIsApproved::class, EnsureExtensionsReady::class])
        ->controller(ExtensionController::class)->group(function () {
            Route::get('/', 'show')->name('show');
            Route::post('/requests', 'submit')->name('submit');
            Route::post('/requests/{application}/review', 'review')->whereNumber('application')->name('review');
            Route::get('/requests/{application}/file', 'downloadApplication')->whereNumber('application')->name('download.application');
            Route::post('/requests/{application}/decisions', 'record')->whereNumber('application')->name('record');
            Route::post('/requests/{application}/decisions/{decision}/publish', 'publish')
                ->whereNumber(['application', 'decision'])->name('publish');
            Route::get('/requests/{application}/decisions/{decision}/file', 'downloadDecision')
                ->whereNumber(['application', 'decision'])->name('download.decision');
        });

    Route::prefix('/app/progress')->name('progress.')
        ->middleware(['verified', EnsureUserHasAnyRole::class, EnsureAccountIsApproved::class, EnsureProgressReady::class])
        ->controller(ProgressController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{project}', 'show')->name('show');
            Route::post('/{project}/plans', 'submitPlan')->name('plans.store');
            Route::post('/{project}/plans/{plan}/review', 'reviewPlan')->whereNumber('plan')->name('plans.review');
            Route::post('/{project}/milestones/{milestone}/updates', 'submitUpdate')->whereNumber('milestone')->name('updates.store');
            Route::post('/{project}/milestones/{milestone}/updates/{update}/review', 'reviewUpdate')
                ->whereNumber(['milestone', 'update'])->name('updates.review');
            Route::get('/{project}/milestones/{milestone}/updates/{update}/file', 'downloadUpdate')
                ->whereNumber(['milestone', 'update'])->name('updates.download');
            Route::post('/{project}/periods', 'createPeriod')->name('periods.store');
            Route::post('/{project}/periods/{period}/publish', 'publishPeriod')->whereNumber('period')->name('periods.publish');
            Route::post('/{project}/periods/{period}/cancel', 'cancelPeriod')->whereNumber('period')->name('periods.cancel');
            Route::post('/{project}/periods/{period}/reports', 'submitReport')->whereNumber('period')->name('reports.store');
            Route::post('/{project}/periods/{period}/reports/{report}/review', 'reviewReport')
                ->whereNumber(['period', 'report'])->name('reports.review');
            Route::get('/{project}/periods/{period}/reports/{report}/file', 'downloadReport')
                ->whereNumber(['period', 'report'])->name('reports.download');
        });

    Route::prefix('/app/execution')->name('execution.')
        ->middleware(['verified', EnsureUserHasAnyRole::class, EnsureAccountIsApproved::class, EnsureExecutionDocumentsReady::class])
        ->controller(ExecutionDocumentController::class)
        ->group(function () {
            Route::get('/supervised', 'supervised')
                ->middleware(EnsureUserHasRole::class.':'.UserRole::Lecturer->value)->name('supervised');
            Route::get('/projects/{project}', 'show')->name('show');
            Route::get('/projects/{project}/decisions/{link}', 'downloadDecision')->whereNumber('link')->name('decisions.download');
            Route::get('/projects/{project}/contracts/{contract}', 'downloadContract')->whereNumber('contract')->name('contracts.download');

            Route::middleware(EnsureUserHasRole::class.':'.UserRole::SchoolStaff->value)->group(function () {
                Route::get('/decisions/create', 'createDecision')->name('decisions.create');
                Route::post('/decisions', 'storeDecision')->name('decisions.store');
                Route::get('/projects/{project}/decisions/{link}/edit', 'editDecision')->whereNumber('link')->name('decisions.edit');
                Route::patch('/projects/{project}/decisions/{link}', 'updateDecision')->whereNumber('link')->name('decisions.update');
                Route::post('/projects/{project}/contracts', 'storeContract')->name('contracts.store');
                Route::patch('/projects/{project}/contracts/{contract}', 'updateContract')->whereNumber('contract')->name('contracts.update');
                Route::post('/projects/{project}/decisions/{link}/publish', 'publishDecision')->whereNumber('link')->name('decisions.publish');
                Route::post('/projects/{project}/contracts/{contract}/publish', 'publishContract')->whereNumber('contract')->name('contracts.publish');
                Route::post('/projects/{project}/start', 'start')->name('start');
            });
        });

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

    Route::middleware(['verified', EnsureUserHasRole::class.':'.UserRole::Lecturer->value, EnsureAccountIsApproved::class])
        ->prefix('/app/lecturer/statistics')->name('lecturer.statistics.')->group(function () {
            Route::get('/', [ResearchStatisticsController::class, 'index'])->name('index');
            Route::get('/export', [ResearchStatisticsController::class, 'export'])->name('export');
        });

    Route::middleware(['verified', EnsureUserHasRole::class.':'.UserRole::SchoolStaff->value])
        ->prefix('/app/school-staff/statistics')->name('staff.statistics.')->group(function () {
            Route::get('/', [ResearchStatisticsController::class, 'index'])->name('index');
            Route::get('/export/{report}', [ResearchStatisticsController::class, 'export'])
                ->whereIn('report', array_keys(ResearchStatisticsController::REPORTS))->name('export');
        });

    Route::prefix('/app/school-staff/bieu-mau')->name('staff.templates.')
        ->middleware(['verified', EnsureUserHasRole::class.':'.UserRole::SchoolStaff->value])
        ->group(function () {
            Route::get('/', [ReferenceTemplateController::class, 'manage'])->name('index');
            Route::post('/', [ReferenceTemplateController::class, 'store'])->name('store');
            Route::patch('/{template}', [ReferenceTemplateController::class, 'update'])
                ->whereNumber('template')->name('update');
            Route::get('/{template}/tai', [ReferenceTemplateController::class, 'downloadManaged'])
                ->whereNumber('template')->name('download');
            Route::post('/{template}/cong-bo', [ReferenceTemplateController::class, 'publish'])
                ->whereNumber('template')->name('publish');
            Route::post('/{template}/ngung-cong-bo', [ReferenceTemplateController::class, 'unpublish'])
                ->whereNumber('template')->name('unpublish');
            Route::delete('/{template}', [ReferenceTemplateController::class, 'destroy'])
                ->whereNumber('template')->name('destroy');
        });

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
            Route::patch('/{project}/review-results/{result}', [ProjectReviewResultController::class, 'update'])
                ->whereNumber('result')->name('review-results.update');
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
            Route::get('/app/admin/accounts', [AccountStatusController::class, 'index'])->name('admin.accounts.index');
            Route::get('/app/admin/accounts/export', [AccountStatusController::class, 'export'])->name('admin.accounts.export');
            Route::post('/app/admin/accounts/{account}/lock', [AccountStatusController::class, 'lock'])->name('admin.accounts.lock');
            Route::post('/app/admin/accounts/{account}/unlock', [AccountStatusController::class, 'unlock'])->name('admin.accounts.unlock');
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
        \App\Http\Middleware\EnsureAccountIsActive::class,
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
