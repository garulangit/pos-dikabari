<?php

use App\Http\Controllers\RepairSettingsController;
use Illuminate\Support\Facades\Route;

Route::get('settings/repairs', [RepairSettingsController::class, 'index'])
    ->middleware('access:owner')->name('repairs.settings');

Route::prefix('settings/repairs')->middleware('access:owner')->name('settings.')
    ->controller(RepairSettingsController::class)->group(function () {
        Route::put('/', 'update')->name('repairs');
        Route::post('technicians', 'storeTechnician')->name('technicians.store');
        Route::put('technicians/{id}', 'updateTechnician')->whereNumber('id')->name('technicians.update');
    });
