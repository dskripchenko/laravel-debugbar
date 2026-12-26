<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Tests\Feature;

use Dskripchenko\LaravelDebugbar\DebugbarServiceProvider;
use Dskripchenko\LaravelDebugbar\Tests\TestCase;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/** A provider that boots after the package and defines a group of its own. */
final class LateGroupProvider extends ServiceProvider
{
    public function boot(Router $router): void
    {
        $router->middlewareGroup('late-group', []);
        Route::middleware('late-group')->get('/late', fn () => response()->json(['ok' => true]));
    }
}

final class LateGroupTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [DebugbarServiceProvider::class, LateGroupProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('debugbar.middleware_groups', ['web', 'late-group']);
    }

    public function test_a_group_defined_by_a_later_provider_is_profiled_too(): void
    {
        $this->allow();
        $this->get('/late')->assertHeader('X-Debugbar-Id');
        $this->get('/page')->assertHeader('X-Debugbar-Id');
    }
}
