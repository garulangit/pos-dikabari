<?php

use App\Http\Controllers\SaleController;
use App\Http\Controllers\ShiftController;
use Illuminate\Support\Facades\Route;

Route::get('/pos', [SaleController::class, 'pos'])->name('pos');
Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
Route::get('/sales/status/{key}', [SaleController::class, 'status'])->whereUuid('key')->middleware('throttle:30,1,sale-status');
Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
Route::get('/sales/{id}', [SaleController::class, 'show'])->whereNumber('id')->name('sales.show');
Route::post('/sales/{id}/reverse', [SaleController::class, 'reverse'])
    ->whereNumber('id')->middleware('access:owner')->name('sales.reverse');

Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts.index');
Route::post('/shifts', [ShiftController::class, 'store'])->name('shifts.store');
Route::get('/shifts/{id}', [ShiftController::class, 'show'])->whereNumber('id')->name('shifts.show');
Route::post('/shifts/{id}/close', [ShiftController::class, 'close'])->whereNumber('id')->name('shifts.close');
