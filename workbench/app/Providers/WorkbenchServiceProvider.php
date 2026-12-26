<?php

declare(strict_types=1);

namespace Workbench\App\Providers;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/** Local demo app for trying the widget by hand: php vendor/bin/testbench serve. */
final class WorkbenchServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        config(['debugbar.modes.console.available' => true, 'debugbar.modes.console.default' => true]);
        $this->app->booted(function (): void {
            Auth::setUser(new User);
            Gate::define('debugbar.view', fn () => true);
            Gate::define('debugbar.console', fn () => true);
            Gate::define('debugbar.manage', fn () => false);
        });

        Route::middleware('web')->group(function (): void {
            Route::get('/', function () {
                DB::select('select 1');
                session(['demo' => 'x']);

                return response('<html><body><h1>Demo</h1><button onclick="fetch(\'/api\')">ajax</button></body></html>')
                    ->header('Content-Type', 'text/html')->cookie('demo', 'v');
            });
            Route::get('/api', fn () => ['ok' => true]);
        });
    }
}
