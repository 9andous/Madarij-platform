<?php

use App\Http\Controllers\Admin\AssignmentController;
use App\Http\Controllers\Admin\CohortSettingsController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\NoticeTemplateController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\ResearchAdminController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Applicant\ApplicationController;
use App\Http\Controllers\Applicant\PassTestController;
use App\Http\Controllers\Auth\EmailLoginController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Reviewer\ReviewController;
use App\Http\Controllers\Screening\MeasurementResultsController;
use App\Http\Controllers\Screening\ScreeningController;
use App\Http\Controllers\Screening\WithdrawalController;
use App\Http\Controllers\Supervisor\SupervisionController;
use App\Http\Controllers\Trainee\JourneyController;
use App\Http\Controllers\Trainee\MeasurementController;
use App\Http\Controllers\Trainee\ResearchController;
use App\Http\Controllers\Trainee\SubmissionController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::view('/privacy', 'privacy')->name('privacy');
Route::get('/guide', [ContentController::class, 'guide'])->name('guide');

Route::middleware('guest')->group(function () {
    Route::get('/login', [EmailLoginController::class, 'show'])->name('login');
    Route::post('/login', [EmailLoginController::class, 'send'])->name('login.send');
    Route::get('/login/verify', [EmailLoginController::class, 'showVerify'])->name('login.verify');
    Route::post('/login/verify', [EmailLoginController::class, 'verify'])->name('login.verify.submit');

    Route::get('/two-factor/challenge', [TwoFactorController::class, 'showChallenge'])->name('two-factor.challenge');
    Route::post('/two-factor/challenge', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge.submit');
    Route::get('/two-factor/setup', [TwoFactorController::class, 'showSetup'])->name('two-factor.setup');
    Route::post('/two-factor/setup', [TwoFactorController::class, 'setup'])->name('two-factor.setup.submit');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::middleware(['role:applicant', 'throttle:120,1'])->group(function () {
        Route::get('/apply', [ApplicationController::class, 'show'])->name('apply');
        Route::post('/apply/nationality', [ApplicationController::class, 'nationality'])->name('apply.nationality');
        Route::get('/apply/form', [ApplicationController::class, 'form'])->name('apply.form');
        Route::post('/apply/form', [ApplicationController::class, 'save'])->name('apply.save');
        Route::post('/apply/autosave', [ApplicationController::class, 'autosave'])->name('apply.autosave');
        Route::get('/status', [ApplicationController::class, 'status'])->name('status');
        Route::get('/test/book', [PassTestController::class, 'book'])->name('test.book');
        Route::post('/test/start', [PassTestController::class, 'start'])->name('test.start');
        Route::get('/test', [PassTestController::class, 'show'])->name('test.show');
        Route::post('/test/answers', [PassTestController::class, 'answer'])->name('test.answer');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/cohort', [CohortSettingsController::class, 'show'])->name('cohort');
        Route::post('/cohort', [CohortSettingsController::class, 'save'])->name('cohort.save');
        Route::get('/courses', [CourseController::class, 'index'])->name('courses');
        Route::post('/courses', [CourseController::class, 'store'])->name('courses.store');
        Route::post('/courses/seed', [CourseController::class, 'seed'])->name('courses.seed');
        Route::get('/courses/{course}', [CourseController::class, 'show'])->name('courses.show');
        Route::get('/courses/{course}/report', [CourseController::class, 'report'])->name('courses.report');
        Route::post('/courses/{course}/meetings', [CourseController::class, 'storeMeeting'])->name('courses.meetings');
        Route::post('/courses/{course}/kit', [CourseController::class, 'uploadKit'])->name('courses.kit');
        Route::post('/courses/{course}/trainer', [CourseController::class, 'trainer'])->name('courses.trainer');
        Route::post('/courses/{course}/send-report', [CourseController::class, 'sendReport'])->name('courses.send-report');
        Route::post('/meetings/{meeting}/code', [CourseController::class, 'newCode'])->name('meetings.code');
        Route::post('/meetings/{meeting}/close', [CourseController::class, 'close'])->name('meetings.close');
        Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments');
        Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
        Route::get('/submissions/{submission}', [AssignmentController::class, 'download'])->name('submissions.download');
        Route::get('/content', [ContentController::class, 'index'])->name('content');
        Route::post('/content/faq', [ContentController::class, 'storeFaq'])->name('content.faq');
        Route::post('/content/faq/{faq}/delete', [ContentController::class, 'deleteFaq'])->name('content.faq.delete');
        Route::post('/content/guide', [ContentController::class, 'uploadGuide'])->name('content.guide');
        Route::get('/notices', [NoticeTemplateController::class, 'index'])->name('notices');
        Route::post('/notices', [NoticeTemplateController::class, 'save'])->name('notices.save');
        Route::get('/team', [TeamController::class, 'index'])->name('team');
        Route::post('/team', [TeamController::class, 'store'])->name('team.store');
        Route::post('/team/{user}', [TeamController::class, 'update'])->name('team.update');
        Route::post('/cohort/screening', [CohortSettingsController::class, 'saveScreening'])->name('cohort.screening');
        Route::post('/cohort/book', [CohortSettingsController::class, 'uploadBook'])->name('cohort.book');
        Route::post('/cohort/questions', [CohortSettingsController::class, 'uploadQuestions'])->name('cohort.questions');
    });
    Route::middleware('role:applicant')->group(function () {
        Route::get('/measure/{kind}', [MeasurementController::class, 'show'])->name('measure.show');
        Route::post('/measure/{kind}', [MeasurementController::class, 'submit'])->name('measure.submit');
        Route::get('/journey', [JourneyController::class, 'show'])->name('journey');
        Route::get('/journey/kits/{course}', [JourneyController::class, 'kit'])->name('journey.kit');
        Route::post('/assignments/{assignment}/submission', [SubmissionController::class, 'store'])->name('submissions.store');
        Route::get('/research', [ResearchController::class, 'show'])->name('research');
        Route::post('/research', [ResearchController::class, 'upload'])->name('research.upload');
        Route::get('/certificates/program', [JourneyController::class, 'programCertificate'])->name('certificates.program');
        Route::get('/certificates/courses', [JourneyController::class, 'courseCertificate'])->name('certificates.courses');
        Route::get('/attend/{meeting}', [JourneyController::class, 'attendForm'])->name('attend.form');
        Route::post('/attend/{meeting}', [JourneyController::class, 'attend'])->middleware('throttle:10,1,attend')->name('attend.submit');
        Route::post('/measure/{kind}/autosave', [MeasurementController::class, 'autosave'])->middleware('throttle:120,1')->name('measure.autosave');
    });

    Route::middleware('role:committee,admin')->prefix('measurements')->name('measure.results')->group(function () {
        Route::get('/', [MeasurementResultsController::class, 'index']);
        Route::get('/export', [MeasurementResultsController::class, 'export'])->middleware(['role:admin', 'throttle:30,1'])->name('.export');
        Route::post('/open-post', [MeasurementResultsController::class, 'openPost'])->name('.open-post');
    });

    Route::middleware('role:committee,admin')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportsController::class, 'index'])->name('index');
        Route::get('/final', [ReportsController::class, 'final'])->middleware('role:admin')->name('final');
        Route::post('/notice', [ReportsController::class, 'notice'])->name('notice');
        Route::get('/export/{report}', [ReportsController::class, 'export'])->middleware('throttle:30,1')->name('export');
    });

    Route::middleware('role:committee,admin')->prefix('research-admin')->name('research.admin')->group(function () {
        Route::get('/', [ResearchAdminController::class, 'index']);
        Route::post('/settings', [ResearchAdminController::class, 'settings'])->name('.settings');
        Route::post('/pick', [ResearchAdminController::class, 'pickTen'])->name('.pick');
        Route::post('/winners', [ResearchAdminController::class, 'winners'])->name('.winners');
        Route::post('/{research}/assign', [ResearchAdminController::class, 'assign'])->name('.assign');
        Route::post('/{research}/nominate', [ResearchAdminController::class, 'nominate'])->name('.nominate');
        Route::get('/versions/{version}', [ResearchAdminController::class, 'download'])->name('.download');
    });

    Route::middleware('role:supervisor')->prefix('supervision')->name('supervision.')->group(function () {
        Route::get('/', [SupervisionController::class, 'index'])->name('index');
        Route::get('/versions/{version}', [SupervisionController::class, 'download'])->name('download');
        Route::get('/{research}', [SupervisionController::class, 'show'])->name('show');
        Route::post('/{research}/notes', [SupervisionController::class, 'note'])->name('note');
        Route::post('/{research}/sessions', [SupervisionController::class, 'session'])->name('session');
        Route::post('/{research}/decision', [SupervisionController::class, 'decide'])->name('decide');
    });

    Route::middleware('role:reviewer')->prefix('reviews')->name('reviews.')->group(function () {
        Route::get('/', [ReviewController::class, 'index'])->name('index');
        Route::get('/{review}', [ReviewController::class, 'show'])->name('show');
        Route::post('/{review}', [ReviewController::class, 'submit'])->name('submit');
        Route::get('/{review}/file', [ReviewController::class, 'download'])->name('download');
    });

    Route::middleware('role:committee,admin')->prefix('screening')->name('screening.')->group(function () {
        Route::get('/', [ScreeningController::class, 'index'])->name('index');
        Route::post('/approve', [ScreeningController::class, 'approve'])->name('approve');
        Route::get('/applications/{application}', [ScreeningController::class, 'show'])->name('show');
        Route::get('/applications/{application}/files/{kind}', [ScreeningController::class, 'file'])->name('file');
        Route::post('/applications/{application}/exclude', [ScreeningController::class, 'exclude'])->name('exclude');
        Route::post('/applications/{application}/withdraw', [WithdrawalController::class, 'store'])->name('withdraw');
        Route::post('/applications/{application}/restore', [ScreeningController::class, 'restore'])->name('restore');
    });

    Route::post('/logout', [EmailLoginController::class, 'logout'])->name('logout');
});
