<?php

use App\Http\Controllers\Admin\SellerReviewController;
use App\Http\Controllers\Seller\ApplicationController;
use App\Http\Controllers\Seller\StoreProfileController;
use App\Http\Controllers\Seller\ProductController;
use Illuminate\Support\Facades\Route;

// Included inside the existing locale group; every route remains default-off.
Route::middleware(['auth.headers', 'auth.foundation', 'seller.onboarding'])->group(function (): void {
    Route::middleware(['auth:client', 'auth.session', 'client.active'])->group(function (): void {
        Route::middleware(['seller.products', 'throttle:seller.profile'])->group(function (): void {
            Route::get('/seller/products', [ProductController::class, 'index'])->name('seller.products.index');
            Route::get('/seller/products/{id}', [ProductController::class, 'show'])->name('seller.products.show');
        });
        Route::get('/seller/application', [ApplicationController::class, 'show'])
            ->middleware('throttle:seller.application')->name('seller.application.show');
        Route::post('/seller/application', [ApplicationController::class, 'store'])
            ->middleware('throttle:seller.application')->name('seller.application.store');
        Route::get('/seller/profile', [StoreProfileController::class, 'show'])
            ->middleware('throttle:seller.profile')->name('seller.profile.show');
        Route::post('/seller/profile', [StoreProfileController::class, 'update'])
            ->middleware('throttle:seller.profile')->name('seller.profile.update');
    });

    Route::middleware(['auth:admin', 'auth.session', 'admin.active', 'can:review-seller-applications', 'throttle:seller.review'])->group(function (): void {
        Route::get('/admin/seller/applications', [SellerReviewController::class, 'index'])
            ->name('admin.seller-applications.index');
        Route::get('/admin/seller/applications/{id}', [SellerReviewController::class, 'show'])
            ->name('admin.seller-applications.show');
        Route::post('/admin/seller/applications/{id}/decision', [SellerReviewController::class, 'decision'])
            ->name('admin.seller-applications.decision');
        Route::post('/admin/seller/applications/{id}/suspend', [SellerReviewController::class, 'suspend'])
            ->name('admin.seller-applications.suspend');
    });
});
