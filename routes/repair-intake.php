<?php

use App\Http\Controllers\RepairIntakeController;
use Illuminate\Support\Facades\Route;

Route::controller(RepairIntakeController::class)->group(function () {
    Route::get('/baru', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/pelanggan', 'customers')->name('customers');
    Route::get('/pelanggan/{id}', 'customer')->whereNumber('id')->name('customer');
    Route::get('/{id}/foto', 'photo')->whereNumber('id')->name('photo');
});
