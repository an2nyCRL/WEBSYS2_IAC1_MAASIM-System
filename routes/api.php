<?php

use App\Http\Controllers\Api\AssetController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'active', 'integration.token', 'throttle:120,1'])->name('api.')->group(function () {
    Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
    Route::get('/assets/{asset}', [AssetController::class, 'show'])->name('assets.show');
    Route::get('/assets/{asset}/download', [AssetController::class, 'download'])->name('assets.download');
});
