<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Tests\Feature;

use Dskripchenko\DelayedProcess\Providers\DelayedProcessServiceProvider;
use Dskripchenko\LaravelAdmin\Admin;
use Dskripchenko\LaravelAdmin\AdminServiceProvider;
use Dskripchenko\LaravelAdmin\Settings\SettingsRegistry;
use Dskripchenko\LaravelApi\Providers\ApiServiceProvider;
use Dskripchenko\LaravelDebugbar\Admin\DebugbarPlugin;
use Dskripchenko\LaravelDebugbar\Admin\DebugbarSettings;
use Dskripchenko\LaravelDebugbar\DebugbarServiceProvider;
use Dskripchenko\LaravelDebugbar\Support\Modes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase;

final class AdminIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [ApiServiceProvider::class, DelayedProcessServiceProvider::class, AdminServiceProvider::class, DebugbarServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $app['config']->set('cache.default', 'array');
        $app['config']->set('debugbar.enabled', true);
    }

    public function test_plugin_registers_permissions_and_settings(): void
    {
        $this->assertContains(DebugbarPlugin::class, config('admin.plugins'));

        $this->assertTrue($this->app->make(SettingsRegistry::class)->has('debugbar'));

        $registry = $this->app->make(Admin::class)->getPermissionRegistry();
        foreach (['admin.system.debugbar.view', 'admin.system.debugbar.console', 'admin.settings.debugbar.update'] as $permission) {
            $this->assertTrue($registry->knows($permission), $permission);
        }
    }

    public function test_settings_list_only_available_modes_and_read_the_effective_state(): void
    {
        $resource = new DebugbarSettings;
        $names = array_map(static fn ($f) => $f->name(), $resource->fields());
        $this->assertContains('queries', $names);
        $this->assertNotContains('console', $names);

        $values = $resource->read(app(\Dskripchenko\LaravelAdmin\Settings\Storage\SettingsStorage::class));
        $this->assertTrue($values['queries']);
    }

    public function test_saving_the_settings_page_changes_the_modes(): void
    {
        $resource = new DebugbarSettings;
        $resource->write(app(\Dskripchenko\LaravelAdmin\Settings\Storage\SettingsStorage::class), ['queries' => false, 'logs' => true]);
        app(Modes::class)->flush();

        $this->assertFalse(app(Modes::class)->enabled('queries'));
        $this->assertTrue(app(Modes::class)->enabled('logs'));
    }
}
