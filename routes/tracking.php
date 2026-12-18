<?php

use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

Route::prefix('cek/{slug}')->name('tracking.')->controller(TrackingController::class)
    ->where(['slug' => '[a-z0-9-]+', 'token' => '[A-Za-z0-9]{48}'])
    ->group(function () {
        Route::get('/', 'index')->middleware('throttle:60,1,tracking')->name('index');
        Route::post('/', 'lookup')->middleware('throttle:8,1,tracking-lookup')->name('lookup');
        Route::get('logo', 'logo')->middleware('throttle:60,1,tracking-logo')->name('logo');
        Route::get('t/{token}', 'show')->middleware('throttle:60,1,tracking-ticket')->name('show');
        Route::get('penawaran/{token}', 'approval')->middleware('throttle:30,1,tracking-offer')->name('approval');
        Route::post('penawaran/{token}', 'decide')->middleware('throttle:8,1,tracking-decision')->name('decide');
    });
