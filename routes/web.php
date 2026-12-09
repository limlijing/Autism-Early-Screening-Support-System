<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\PasswordResetController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Entry point
|--------------------------------------------------------------------------
*/
Route::get('/', fn () => redirect()->route('choose-mode'));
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

    // TODO: replace these placeholders when the Routine / Child Profile modules are migrated.
    Route::view('/home', 'placeholder', ['title' => 'Parent Dashboard'])->name('parent.home');
    Route::view('/children/create', 'placeholder', ['title' => 'Create Child Profile'])->name('parent.child-profile.create');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    // TODO: replace with the NGO module (currently ngo_analysed/) once it is migrated.
    Route::view('/dashboard', 'placeholder', ['title' => 'NGO Administrator Dashboard'])->name('admin.dashboard');
});
