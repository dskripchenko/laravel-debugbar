<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Tests;

use Dskripchenko\LaravelDebugbar\Debugbar;
use Dskripchenko\LaravelDebugbar\DebugbarServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [DebugbarServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $app['config']->set('cache.default', 'array');
        $app['config']->set('session.driver', 'array');
        $app['config']->set('debugbar.enabled', true);
        $app['config']->set('debugbar.modes.console.available', true);
        $app['config']->set('debugbar.modes.console.default', true);
    }

    protected function defineRoutes($router): void
    {
        Route::middleware('web')->get('/page', fn () => response('<html><body><p>hi</p></body></html>')->header('Content-Type', 'text/html'));
        Route::middleware('web')->get('/json', fn () => response()->json(['ok' => true]));
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('admin_settings', function ($t): void {
            $t->id();
            $t->string('group');
            $t->string('key');
            $t->text('value')->nullable();
            $t->string('owner_type')->nullable();
            $t->unsignedBigInteger('owner_id')->nullable();
            $t->timestamps();
        });
    }

    /** Everyone is allowed, or only the listed abilities. */
    protected function allow(array $abilities = ['view', 'console', 'manage']): void
    {
        $this->actingAs(new \Illuminate\Foundation\Auth\User);
        app(Debugbar::class)->authorizeUsing(fn ($user, string $ability) => in_array($ability, $abilities, true));
    }
}
