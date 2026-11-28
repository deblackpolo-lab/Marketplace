<?php

use App\Http\Controllers\Auth\AdminSessionController;
use App\Http\Controllers\Auth\ClientSessionController;
use App\Http\Controllers\Auth\ClientRecordController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredClientController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth.headers')->group(function (): void {
    Route::get('/client', [ClientSessionController::class, 'create'])->name('client');
    Route::get('/login_client/{id}', [ClientSessionController::class, 'create'])->name('login_client');
    Route::get('/admin', [AdminSessionController::class, 'create'])->name('Login');
    Route::get('/register', [RegisteredClientController::class, 'create'])->name('register');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::get('/forgot_password', [PasswordResetLinkController::class, 'create'])->name('forgot_password');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');

    Route::middleware('auth.foundation')->group(function (): void {
        Route::post('/clientPost', [ClientSessionController::class, 'store'])->middleware('throttle:auth.client-login')->name('clientPost');
        Route::post('/loginclientPost', [ClientSessionController::class, 'store'])->middleware('throttle:auth.client-login')->name('loginclientPost');
        Route::post('/loginPost', [AdminSessionController::class, 'store'])->middleware('throttle:auth.admin-login')->name('loginPost');
        Route::post('/registerPost', [RegisteredClientController::class, 'store'])->middleware('throttle:auth.register')->name('registerPost');
        Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:auth.recovery')->name('password.email');
        Route::post('/forgot_passwordPost', [PasswordResetLinkController::class, 'store'])->middleware('throttle:auth.recovery')->name('forgot_passwordPost');
        Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:auth.reset')->name('password.store');
        Route::post('/Deconnexion_client', [ClientSessionController::class, 'destroy'])->name('Deconnexion_client');
        Route::post('/Deconnexion', [AdminSessionController::class, 'destroy'])->name('Deconnexion');

        Route::middleware(['auth:client', 'auth.session', 'client.verification'])->group(function (): void {
            Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
            Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])->middleware('throttle:auth.verify')->name('verification.send');
            Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware(['signed', 'throttle:auth.verify'])->name('verification.verify');
        });

        Route::get('/account', [ClientSessionController::class, 'account'])
            ->middleware(['auth:client', 'auth.session', 'client.active'])->name('auth.account');
        Route::middleware(['auth:client', 'auth.session', 'client.active'])->group(function (): void {
            foreach (['wishlist', 'addresses', 'password', 'notifications', 'support'] as $page) {
                Route::get('/account/'.$page, [ClientRecordController::class, 'page'])
                    ->defaults('account_page', $page)->name('auth.customer.'.$page);
            }
            Route::get('/detail_compte', [ClientRecordController::class, 'profile'])->name('detail_compte');
            Route::get('/client_commande', [ClientRecordController::class, 'orders'])->name('client_commande');
            Route::get('/detail_commande_client/{id}', [ClientRecordController::class, 'order'])->name('detail_commande_client');
        });
        Route::get('/admin/account', [AdminSessionController::class, 'account'])
            ->middleware(['auth:admin', 'auth.session', 'admin.active'])->name('auth.admin-status');
    });
});
