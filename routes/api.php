<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClaimController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\ItemController;
use App\Http\Controllers\Api\MetaController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Middleware\RequireWhatsApp;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:20,1')
        ->name('auth.login');

    Route::get('/items', [ItemController::class, 'index'])->name('items.index');
    Route::get('/items/{item}', [ItemController::class, 'show'])->name('items.show');
    Route::get('/items/{item}/comments', [CommentController::class, 'index'])->name('items.comments.index');
    Route::get('/meta', [MetaController::class, 'index'])->name('meta');

    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::patch('/auth/me', [AuthController::class, 'updateContact'])->name('auth.contact');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    });

    Route::middleware(['auth:sanctum', 'throttle:60,1', RequireWhatsApp::class])->group(function (): void {
        Route::post('/items', [ItemController::class, 'store'])->name('items.store');
        Route::patch('/items/{item}', [ItemController::class, 'update'])->name('items.update');
        Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');

        Route::get('/claims', [ClaimController::class, 'index'])->name('claims.index');
        Route::post('/items/{item}/claims', [ClaimController::class, 'store'])->name('claims.store');
        Route::patch('/claims/{claim}', [ClaimController::class, 'decide'])->name('claims.decide');
        Route::patch('/claims/{claim}/confirm', [ClaimController::class, 'confirm'])->name('claims.confirm');
        Route::patch('/claims/{claim}/cancel', [ClaimController::class, 'cancel'])->name('claims.cancel');

        Route::post('/items/{item}/comments', [CommentController::class, 'store'])->name('items.comments.store');
        Route::post('/items/{item}/reports', [ReportController::class, 'store'])->name('items.reports.store');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    });
});
