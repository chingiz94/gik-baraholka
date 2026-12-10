<?php

use App\Http\Controllers\AdvertController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureModerator;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', EnsureModerator::class])->group(function () {
    Route::get('/', DashboardController::class)->name('home');
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::resource('categories', CategoryController::class)->except('show');
    Route::resource('users', UserController::class)->only('index', 'show');
    Route::get('/adverts/export', ExportController::class)->name('adverts.export');
    Route::get('/adverts', [AdvertController::class, 'index'])->name('adverts.index');
    Route::get('/adverts/{advert}', [AdvertController::class, 'show'])->name('adverts.show')->whereNumber('advert');
    Route::post('/adverts/{advert}/status', [AdvertController::class, 'status'])->name('adverts.status');
    Route::post('/adverts/{advert}/services', [AdvertController::class, 'enable'])->name('adverts.services.enable');
    Route::post('/adverts/{advert}/services/{service}/disable', [AdvertController::class, 'disable'])
        ->name('adverts.services.disable')->scopeBindings();
});
