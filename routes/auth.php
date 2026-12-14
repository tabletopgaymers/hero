<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::get('onboarding/{token}', [InvitationController::class, 'preview'])
	->whereUuid('token')->name('onboarding.show');
Route::post('onboarding/{token}', [InvitationController::class, 'resume'])
	->whereUuid('token')->middleware('throttle:6,1,onboarding:')->name('onboarding.resume');

Route::get('invitations/{token}', [InvitationController::class, 'show'])
	->whereUuid('token')->name('invitations.show');
Route::post('invitations/{token}', [InvitationController::class, 'accept'])
	->whereUuid('token')->middleware('throttle:6,1,setup:')->name('invitations.accept');
Route::post('invitations/{token}/replace', [InvitationController::class, 'replace'])
	->whereUuid('token')->middleware('throttle:3,1,replace:')->name('invitations.replace');

Route::get('verify-email/{id}/{hash}', [VerifyEmailController::class, 'legacy']);
Route::match(['get', 'post'], 'confirm-email/{id}/{hash}', [VerifyEmailController::class, 'confirm'])
	->middleware(['signed:relative', 'throttle:6,1,confirm:'])->name('verification.verify');

Route::middleware('guest')->group(function()
{
	Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
	Route::post('register', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1,register:');
	Route::get('sign-in', [AuthenticatedSessionController::class, 'create'])->name('sign-in');
	Route::post('sign-in', [AuthenticatedSessionController::class, 'store']);
	Route::get('login', [AuthenticatedSessionController::class, 'create'])
		->middleware('cache.headers:no_store')->name('login');
	Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
	Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
	Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
	Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function()
{
	Route::get('verify-email', EmailVerificationPromptController::class)->name('verification.notice');
	Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])->middleware('throttle:6,1')->name('verification.send');
	Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
	Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);
	Route::put('password', [PasswordController::class, 'update'])->middleware('verified')->name('password.update');
	Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
