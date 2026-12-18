<?php

use App\Models\Platform;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (config('app.admin_url') && request()->getHost() === parse_url(config('app.admin_url'), PHP_URL_HOST)) {
        return redirect()->route(auth()->check() ? 'admin.index' : 'login');
    }

    if (auth()->check() && request()->getHost() === parse_url(config('app.url'), PHP_URL_HOST)) {
        return redirect()->route(match (auth()->user()->role) {
            'cashier' => 'pos','owner' => 'dashboard','superadmin' => 'admin.index'
        });
    }

    return view('home', ['platform' => Platform::settings()]);
})->name('home');
Route::view('/privasi', 'legal', ['privacy' => true])->name('privacy');
Route::view('/ketentuan', 'legal', ['privacy' => false])->name('terms');
require __DIR__.'/accounts.php';
require __DIR__.'/tracking.php';

Route::middleware(['auth', 'auth.session', 'access:owner,cashier'])->group(function () {
    require __DIR__.'/sales.php';
    require __DIR__.'/catalog.php';
    require __DIR__.'/reports.php';
    require __DIR__.'/repair-settings.php';
    require __DIR__.'/repairs.php';
});
