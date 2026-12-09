<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Web\ApprovalController;
use App\Http\Controllers\Web\AssetController;
use App\Http\Controllers\Web\AssetVersionController;
use App\Http\Controllers\Web\BrandController;
use App\Http\Controllers\Web\ClientController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\LandingController;
use App\Http\Controllers\Web\ProjectController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\TagController;
use App\Http\Controllers\Web\TokenController;
use App\Http\Controllers\Web\UserController;
use App\Http\Controllers\Web\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');

Route::middleware(['auth', 'active', 'auth.session'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::middleware('can:view-web-assets')->group(function () {
        Route::resource('assets', AssetController::class)->except('destroy');
        Route::get('/assets/{asset}/download', [AssetController::class, 'download'])->name('assets.download');
        Route::patch('/assets/{asset}/archive', [AssetController::class, 'archive'])->name('assets.archive');
        Route::patch('/assets/{asset}/restore', [AssetController::class, 'restore'])->name('assets.restore');
        Route::post('/assets/{asset}/versions', [AssetVersionController::class, 'store'])->name('assets.versions.store');
        Route::get('/versions/{version}/preview', [AssetVersionController::class, 'preview'])->name('versions.preview');
        Route::post('/versions/{version}/submit', [AssetVersionController::class, 'submit'])->name('versions.submit');
        Route::post('/versions/{version}/approve', [AssetVersionController::class, 'approve'])->name('versions.approve');
        Route::post('/versions/{version}/reject', [AssetVersionController::class, 'reject'])->name('versions.reject');
    });
    Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
    Route::resource('clients', ClientController::class)->only(['index', 'store', 'update']);
    Route::resource('brands', BrandController::class)->only(['index', 'store', 'update']);
    Route::resource('projects', ProjectController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('users', UserController::class)->only(['index', 'store', 'update']);
    Route::resource('tags', TagController::class)->only(['index', 'store', 'update']);
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export')->middleware('throttle:30,1');
    Route::resource('tokens', TokenController::class)->only(['index', 'store', 'destroy'])->middleware('throttle:30,1');
    Route::get('/settings', SettingsController::class)->name('settings.index');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/account', [ProfileController::class, 'account'])->name('account.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
