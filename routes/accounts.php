<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\QrisController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::get('login', 'loginForm')->name('login');
    Route::post('login', 'login')->middleware('throttle:30,1,login')->name('login.store');
    Route::get('register', 'registerForm')->name('register');
    Route::post('register', 'register')->middleware('throttle:5,1,register')->name('register.store');

    Route::get('forgot-password', 'forgotForm')->name('password.request');
    Route::post('forgot-password', 'sendReset')->middleware('throttle:5,1,forgot')->name('password.email');
    Route::get('reset-password/{token}', 'resetForm')->name('password.reset');
    Route::post('reset-password', 'reset')->middleware('throttle:8,1,reset')->name('password.update');
});

Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('settings/qris', [QrisController::class, 'show'])->middleware('access:owner,cashier')->name('settings.qris');
    Route::put('settings/qris', [QrisController::class, 'update'])->middleware(['access:owner', 'throttle:5,1,qris'])->name('settings.qris.update');

    Route::prefix('settings')->name('settings.')->controller(SettingsController::class)->group(function () {
        Route::middleware('access:owner,cashier,superadmin')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('password', 'password')->middleware('throttle:5,1,security')->name('password');
        });
        Route::get('logo', 'logo')->middleware('access:owner,cashier')->name('logo');
        Route::middleware('access:owner')->group(function () {
            Route::put('business', 'business')->middleware('throttle:15,1,business')->name('business');
            Route::post('cashiers', 'createCashier')->middleware('throttle:10,1,cashiers.store')->name('cashiers.store');
            Route::put('cashiers/{id}', 'updateCashier')->whereNumber('id')->name('cashiers.update');
            Route::put('cashiers/{id}/password', 'cashierPassword')
                ->whereNumber('id')->middleware('throttle:5,1,security')->name('cashiers.password');
        });
    });

    Route::prefix('admin')->middleware('access:superadmin')->name('admin.')->controller(AdminController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('platform', 'platform')->name('platform');
        Route::post('merchants/{id}', 'manage')->whereNumber('id')->name('manage');
    });
});
