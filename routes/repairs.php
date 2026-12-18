<?php

use App\Http\Controllers\RepairController;
use App\Http\Middleware\RepairsEnabled;
use Illuminate\Support\Facades\Route;

Route::prefix('servis')->name('repairs.')->middleware(RepairsEnabled::class)->group(function () {
    require __DIR__.'/repair-intake.php';
    require __DIR__.'/repair-payments.php';
    Route::controller(RepairController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::get('/{id}/nota', 'receipt')->whereNumber('id')->name('print');
        Route::post('/{id}/progres', 'progress')->whereNumber('id')->name('progress');
        Route::post('/{id}/penawaran', 'quote')->whereNumber('id')->name('quote');
    });
});
