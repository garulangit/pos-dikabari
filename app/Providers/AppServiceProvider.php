<?php

namespace App\Providers;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Paginator::defaultView('pagination');
        if (app()->environment(['production', 'staging'])) {
            TrustProxies::at(array_filter(array_map('trim', explode(',', config('app.trusted_proxies')))));
            TrustProxies::withHeaders(Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        }

        Event::listen(DiagnosingHealth::class, static function () {
            DB::table('platforms')->where('id', 1)->firstOrFail();
            DB::table('stock_movements')->limit(1)->get(['id']);
        });
    }
}
