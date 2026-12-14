<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ItemReportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\RequireWhatsApp;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/panduan', [PageController::class, 'guide'])->name('pages.guide');
Route::get('/tentang', [PageController::class, 'about'])->name('pages.about');

Route::post('/asisten/chat', [AssistantController::class, 'chat'])
    ->middleware('throttle:15,1')
    ->name('assistant.chat');

Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/masuk', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/daftar', fn () => redirect()->route('login'));

    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->middleware('throttle:10,1')
        ->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->middleware('throttle:10,1')
        ->name('auth.google.callback');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/keluar', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profil', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', RequireWhatsApp::class])->group(function (): void {
    Route::get('/dasbor', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllRead'])->name('notifications.read_all');
    Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::get('/lapor/buat', [ItemController::class, 'create'])->name('items.create');
    Route::post('/lapor', [ItemController::class, 'store'])->name('items.store');
    Route::get('/laporan/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
    Route::patch('/laporan/{item}', [ItemController::class, 'update'])->name('items.update');
    Route::delete('/laporan/{item}', [ItemController::class, 'destroy'])->name('items.destroy');
    Route::patch('/laporan/{item}/status', [ItemController::class, 'updateStatus'])->name('items.status');

    Route::post('/laporan/{item}/klaim', [ClaimController::class, 'store'])->name('claims.store');
    Route::patch('/klaim/{claim}', [ClaimController::class, 'decide'])->name('claims.decide');
    Route::patch('/klaim/{claim}/terima', [ClaimController::class, 'confirm'])->name('claims.confirm');
    Route::patch('/klaim/{claim}/batalkan', [ClaimController::class, 'cancel'])->name('claims.cancel');
    Route::post('/laporan/{item}/komentar', [CommentController::class, 'store'])->name('comments.store');
    Route::post('/laporan/{item}/laporkan', [ItemReportController::class, 'store'])->name('reports.store');
});

Route::get('/laporan/{item}', [ItemController::class, 'show'])->name('items.show');
Route::get('/klaim/{claim}/bukti', [ClaimController::class, 'proof'])
    ->middleware(['auth:sanctum', RequireWhatsApp::class])->name('claims.proof');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin', RequireWhatsApp::class])->group(function (): void {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::resource('kategori', Admin\CategoryController::class)
        ->except(['show'])
        ->parameters(['kategori' => 'category'])
        ->names('categories');

    Route::resource('lokasi', Admin\LocationController::class)
        ->except(['show'])
        ->parameters(['lokasi' => 'location'])
        ->names('locations');

    Route::get('laporan', [Admin\ItemController::class, 'index'])->name('items.index');
    Route::get('laporan/{item}/edit', [Admin\ItemController::class, 'edit'])->name('items.edit');
    Route::patch('laporan/{item}', [Admin\ItemController::class, 'update'])->name('items.update');
    Route::patch('laporan/{item}/turunkan', [Admin\ItemController::class, 'takedown'])->name('items.takedown');
    Route::patch('laporan/{item}/pulihkan', [Admin\ItemController::class, 'restore'])->name('items.restore');

    Route::delete('komentar/{comment}', [Admin\CommentController::class, 'destroy'])->name('comments.destroy');

    Route::get('pengaduan', [Admin\ReportController::class, 'index'])->name('reports.index');
    Route::patch('pengaduan/{report}', [Admin\ReportController::class, 'review'])->name('reports.review');
});
