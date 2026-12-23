<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChildrenController;
use App\Http\Controllers\ChildModeController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\OkuController;
use App\Http\Controllers\NgoController;
use App\Http\Controllers\NgoTherapistController;
use App\Http\Controllers\ParentController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\RoutineController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ScreeningController;
use Illuminate\Support\Facades\Route;



/*
|--------------------------------------------------------------------------
| Entry point
|--------------------------------------------------------------------------
*/

Route::get('/', fn() => redirect()->route('choose-mode'));
Route::get('/choose-mode', [AuthController::class, 'showChooseMode'])->name('choose-mode');

/*
|--------------------------------------------------------------------------
| Guests only: register, sign in, forgot / reset password
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');

    Route::get('/parent/login', [AuthController::class, 'showLogin'])->name('parent.login');
    Route::post('/parent/login', [AuthController::class, 'login'])->name('parent.login.store');

    Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'showRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

/*
|--------------------------------------------------------------------------
| Email verification (reachable while signed out)
|--------------------------------------------------------------------------
*/
Route::get('/check-email', [AuthController::class, 'showCheckEmail'])->name('auth.check-email');
Route::post('/email/resend', [EmailVerificationController::class, 'resend'])
    ->middleware('throttle:3,1')
    ->name('verification.resend');
Route::get('/email/verify/{token}', [EmailVerificationController::class, 'verify'])->name('email.verify');
Route::get('/email/verified', [EmailVerificationController::class, 'showVerified'])->name('auth.email-verified');

/*
|--------------------------------------------------------------------------
| Signed in
|--------------------------------------------------------------------------
*/
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:parent'])->prefix('parent')->group(function () {
    Route::get('/welcome', [AuthController::class, 'showWelcome'])->name('parent.welcome');

    // Parent Mode pages
    Route::get('/home', [ParentController::class, 'home'])->name('parent.home');
    Route::get('/profile', [ParentController::class, 'profile'])->name('parent.profile');
    Route::post('/profile', [ParentController::class, 'updateProfile'])->name('parent.profile.update');
    Route::get('/mode', [ParentController::class, 'chooseMode'])->name('parent.mode');

    Route::get('/child-mode', [ChildModeController::class, 'home'])->name('parent.child-mode');
    Route::prefix('child-mode')->name('child.')->group(function () {
        Route::post('/start', [ChildModeController::class, 'start'])->name('start');
        Route::get('/task', [ChildModeController::class, 'task'])->name('task');
        Route::post('/task/done', [ChildModeController::class, 'finish'])->name('finish');
        Route::get('/done', [ChildModeController::class, 'done'])->name('done');
        Route::get('/break', [ChildModeController::class, 'breakPage'])->name('break');
        Route::post('/break/giveup', [ChildModeController::class, 'giveUp'])->name('giveup');
        Route::get('/change', [ChildModeController::class, 'changePage'])->name('change');
        Route::post('/change', [ChildModeController::class, 'storeChange'])->name('change.store');
        Route::get('/help', [ChildModeController::class, 'help'])->name('help');
        Route::post('/help', [ChildModeController::class, 'sendHelp'])->name('help.send');
        Route::get('/tasks', [ChildModeController::class, 'tasks'])->name('tasks');
        Route::get('/rewards', [ChildModeController::class, 'rewards'])->name('rewards');
        Route::post('/rewards', [ChildModeController::class, 'redeem'])->name('rewards.redeem');
    });
    // BPPOKU Form
    Route::get('/oku', [OkuController::class, 'index'])->name('parent.oku');
    Route::get('/oku/{child}/edit', [OkuController::class, 'edit'])->whereNumber('child')->name('parent.oku.edit');
    Route::post('/oku/{child}', [OkuController::class, 'save'])->whereNumber('child')->name('parent.oku.save');

    // Daily Routine (was routine/parent/routine.php, daily.php, customise.php, add_activity.php, requests.php, progress.php)
    Route::get('/routine', [RoutineController::class, 'index'])->name('parent.routine');
    Route::get('/routine/daily', [RoutineController::class, 'daily'])->name('parent.routine.daily');
    Route::get('/routine/customise', [RoutineController::class, 'customise'])->name('parent.routine.customise');
    Route::post('/routine/customise', [RoutineController::class, 'saveCustomise'])->name('parent.routine.customise.save');
    Route::get('/routine/activities/create', [RoutineController::class, 'createActivity'])->name('parent.routine.activities.create');
    Route::post('/routine/activities', [RoutineController::class, 'storeActivity'])->name('parent.routine.activities.store');
    Route::get('/routine/requests', [RoutineController::class, 'requests'])->name('parent.routine.requests');
    Route::post('/routine/requests', [RoutineController::class, 'answerRequest'])->name('parent.routine.requests.answer');
    Route::get('/routine/progress', [RoutineController::class, 'progress'])->name('parent.routine.progress');

    // My Children (was routine/parent/children.php and child_form.php)
    Route::get('/children', [ChildrenController::class, 'index'])->name('parent.children');
    Route::post('/children', [ChildrenController::class, 'action'])->name('parent.children.action');
    Route::get('/children/create', [ChildrenController::class, 'create'])->name('parent.child-profile.create');
    Route::post('/children/create', [ChildrenController::class, 'store'])->name('parent.children.store');
    Route::get('/children/{child}/edit', [ChildrenController::class, 'edit'])->whereNumber('child')->name('parent.children.edit');
    Route::post('/children/{child}/edit', [ChildrenController::class, 'update'])->whereNumber('child')->name('parent.children.update');


    // BPPOKU form, Bahagian A: Biodata Pemohon (one per child; add and edit use the same page)
    Route::get('/oku', [OkuController::class, 'index'])->name('parent.oku');
    Route::get('/oku/{child}', [OkuController::class, 'edit'])->whereNumber('child')->name('parent.oku.edit');
    Route::post('/oku/{child}', [OkuController::class, 'save'])->whereNumber('child')->name('parent.oku.save');
    // M-CHAT-R Screening
    Route::get('/screening', [ScreeningController::class, 'start'])->name('parent.screening.start');
    Route::get('/screening/question/{step}', [ScreeningController::class, 'question'])->whereNumber('step')->name('parent.screening.question');
    Route::post('/screening/question/{step}', [ScreeningController::class, 'answer'])->whereNumber('step')->name('parent.screening.answer');
    Route::get('/screening/result/{record}', [ScreeningController::class, 'result'])->whereNumber('record')->name('parent.screening.result');

    // Parent Notifications
    Route::get('/notifications', [NotificationController::class, 'parentIndex'])->name('parent.notifications');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->whereNumber('notification')->name('parent.notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('parent.notifications.read-all');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->whereNumber('notification')->name('parent.notifications.destroy');
    Route::get('/report', [NgoController::class, 'parentReport'])->name('parent.report');
    Route::get('/report/{screeningId}/referral', [NgoController::class, 'parentReferralLetter'])
        ->whereNumber('screeningId')
        ->name('parent.report.referral');
});

// Admin pages (was routine/admin/*.php)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    // TODO: replace with the NGO module (currently ngo_analysed/) once it is migrated.

    // Admin Notifications
    Route::get('/notifications', [NotificationController::class, 'adminIndex'])->name('admin.notifications');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->whereNumber('notification')->name('admin.notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('admin.notifications.readAll');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->whereNumber('notification')->name('admin.notifications.destroy');

    Route::get('/dashboard', [NgoController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/accounts', [NgoController::class, 'accounts'])->name('admin.accounts');
    Route::get('/accounts/view', [NgoController::class, 'accountView'])->name('admin.accounts.view');
    Route::get('/records', [NgoController::class, 'records'])->name('admin.records');
    Route::get('/history', [NgoController::class, 'history'])->name('admin.history');

    Route::get('/notes', [NgoController::class, 'notes'])->name('admin.notes');
    Route::post('/notes', [NgoController::class, 'notesAction'])->name('admin.notes.action');

    Route::get('/questions', [NgoController::class, 'questions'])->name('admin.questions');
    Route::post('/questions', [NgoController::class, 'questionsAction'])->name('admin.questions.action');
    Route::match(['get', 'post'], '/questions/form', [NgoController::class, 'questionForm'])->name('admin.questions.form');

    Route::get('/report', [NgoController::class, 'report'])->name('admin.report');
    Route::post('/report', [NgoController::class, 'reportAction'])->name('admin.report.action');
    Route::get('/report/view', [NgoController::class, 'reportView'])->name('admin.report.view');
    Route::get('/report/export', [NgoController::class, 'reportExport'])->name('admin.report.export');

    // Therapist Management, Child Assignment & Progress Monitoring (inside NGO Admin Mode)
    Route::get('/therapists', [NgoTherapistController::class, 'index'])->name('admin.therapists');
    Route::post('/therapists', [NgoTherapistController::class, 'saveTherapist'])->name('admin.therapists.save');
    Route::post('/therapists/action', [NgoTherapistController::class, 'therapistAction'])->name('admin.therapists.action');
    Route::post('/therapists/assign', [NgoTherapistController::class, 'assignChild'])->name('admin.therapists.assign');
    Route::post('/therapists/assignment-action', [NgoTherapistController::class, 'assignmentAction'])->name('admin.therapists.assignment.action');
    Route::post('/therapists/appointments', [NgoTherapistController::class, 'scheduleAppointment'])->name('admin.therapists.appointments.store');
    Route::post('/therapists/appointments/reschedule', [NgoTherapistController::class, 'rescheduleAppointment'])->name('admin.therapists.appointments.reschedule');
    Route::post('/therapists/appointments/action', [NgoTherapistController::class, 'appointmentAction'])->name('admin.therapists.appointments.action');
    Route::get('/therapists/progress/{assignment}', [NgoTherapistController::class, 'progress'])->whereNumber('assignment')->name('admin.therapists.progress');
    Route::post('/therapists/progress/{assignment}', [NgoTherapistController::class, 'storeProgress'])->whereNumber('assignment')->name('admin.therapists.progress.store');
});
