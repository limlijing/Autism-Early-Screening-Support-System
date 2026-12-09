<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmailVerificationController;
Route::get('/register', [AuthController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [AuthController::class, 'register'])
    ->name('register.store');

Route::get('/check-email', [AuthController::class, 'showCheckEmail'])
    ->name('auth.check-email');

Route::get('/parent/login', function () {
    return 'Parent Login page will be migrated next.';
})->name('parent.login');

    // Email Verification
Route::get('/email/verify/{token}', [
    EmailVerificationController::class,
    'verify'
])->name('email.verify');

Route::get('/email/verified', [
    EmailVerificationController::class,
    'showVerified'
])->name('auth.email-verified');

Route::get('/', function () {
    return view('welcome');

});
