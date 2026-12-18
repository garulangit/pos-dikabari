<?php

use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/products/{id}/image', [ProductController::class, 'image'])
    ->whereNumber('id')->name('products.image');

Route::middleware('access:owner')->group(function () {
    Route::controller(ProductController::class)->prefix('products')->name('products.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->middleware('throttle:40,1,store')->name('store');
        Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
        Route::put('/{id}', 'update')->whereNumber('id')->middleware('throttle:40,1,update')->name('update');
        Route::post('/{id}/archive', 'archive')->whereNumber('id')->name('archive');
        Route::post('/{id}/restore', 'restore')->whereNumber('id')->name('restore');
    });

    Route::controller(InventoryController::class)->prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::post('/{id}', 'adjust')->whereNumber('id')->name('adjust');
    });
});
