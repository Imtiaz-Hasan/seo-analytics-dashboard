<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Google\GoogleConnectController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Sites
    Route::get('/sites', [SiteController::class, 'index'])->name('sites.index');
    Route::post('/sites/{site}/sync', [SiteController::class, 'sync'])->name('sites.sync');
    Route::delete('/sites/{site}', [SiteController::class, 'destroy'])->name('sites.destroy');

    // Google Search Console OAuth + property selection
    Route::get('/google/connect', [GoogleConnectController::class, 'connect'])->name('google.connect');
    Route::get('/google/callback', [GoogleConnectController::class, 'callback'])->name('google.callback');
    Route::get('/google/properties', [GoogleConnectController::class, 'properties'])->name('google.properties');
    Route::post('/google/properties', [GoogleConnectController::class, 'store'])->name('google.properties.store');

    // Profile (Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
