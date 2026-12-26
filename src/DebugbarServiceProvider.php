<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar;

use Dskripchenko\LaravelDebugbar\Http\Middleware\CollectRequest;
use Dskripchenko\LaravelDebugbar\Storage\RequestStore;
use Dskripchenko\LaravelDebugbar\Support\Access;
use Dskripchenko\LaravelDebugbar\Support\Modes;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Kernel as FoundationKernel;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

final class DebugbarServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/debugbar.php', 'debugbar');

        $this->app->singleton(Modes::class);
        $this->app->singleton(Access::class);
        $this->app->singleton(RequestStore::class);
        $this->app->singleton(Debugbar::class);
        $this->app->alias(Debugbar::class, 'debugbar');

        // The admin is optional: without it the modes are config-only and
        // the roles come from a Gate or authorizeUsing().
        if (interface_exists(\Dskripchenko\LaravelAdmin\Plugin\AdminPlugin::class)) {
            $plugins = (array) config('admin.plugins', []);
            if (! in_array(Admin\DebugbarPlugin::class, $plugins, true)) {
                config(['admin.plugins' => [...$plugins, Admin\DebugbarPlugin::class]]);
            }
        }
    }

    public function boot(Router $router): void
    {
        $this->publishes([
            __DIR__.'/../config/debugbar.php' => config_path('debugbar.php'),
        ], 'debugbar-config');

        if (! config('debugbar.enabled')) {
            return;
        }

        $this->loadRoutesFrom(__DIR__.'/../routes/debugbar.php');

        // After every provider has booted: a group another provider defines in its
        // own boot() (laravel-api's, for one) replaces whatever was added to it
        // earlier. Both the kernel and the router are told, because the kernel
        // re-syncs its groups to the router and would drop a push made on the router alone.
        $this->app->booted(function () use ($router): void {
            $kernel = $this->app->make(Kernel::class);
            foreach ((array) config('debugbar.middleware_groups', []) as $group) {
                // The kernel refuses a group it does not know; those live on the router only.
                if ($kernel instanceof FoundationKernel && array_key_exists((string) $group, $kernel->getMiddlewareGroups())) { // @phpstan-ignore instanceof.alwaysTrue
                    $kernel->appendMiddlewareToGroup((string) $group, CollectRequest::class);
                }
                $router->pushMiddlewareToGroup((string) $group, CollectRequest::class);
            }
        });
    }
}
