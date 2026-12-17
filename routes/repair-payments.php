<?php

use App\Http\Controllers\RepairPaymentController;
use Illuminate\Support\Facades\Route;

Route::post('/{id}/uang-muka', [RepairPaymentController::class, 'deposit'])->whereNumber('id')->name('deposit');
Route::post('/{id}/kembalikan', [RepairPaymentController::class, 'refund'])->middleware('access:owner')->whereNumber('id')->name('return-deposit');
Route::post('/{id}/bayar', [RepairPaymentController::class, 'checkout'])->whereNumber('id')->name('checkout');
