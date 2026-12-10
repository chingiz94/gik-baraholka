<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureModerator;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', EnsureModerator::class])->group(function () {
    Route::get('/', fn () => response()->noContent())->name('home');
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::resource('categories', CategoryController::class)->except('show');
    Route::resource('users', UserController::class)->only('index', 'show');
});
