<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Admin;

use Composer\InstalledVersions;
use Dskripchenko\LaravelAdmin\Admin;
use Dskripchenko\LaravelAdmin\Permission\ItemPermission;
use Dskripchenko\LaravelAdmin\Plugin\AdminPlugin;
use Dskripchenko\LaravelAdmin\Settings\SettingsRegistry;

final class DebugbarPlugin implements AdminPlugin
{
    public function name(): string
    {
        return 'debugbar';
    }

    public function version(): string
    {
        return InstalledVersions::getPrettyVersion('dskripchenko/laravel-debugbar') ?? 'dev';
    }

    public function register(): void
    {
        // No-op.
    }

    public function boot(Admin $admin): void
    {
        if (! config('debugbar.enabled')) {
            return;
        }

        // Source strings: core translates them per request.
        $admin->permissions(
            ItemPermission::group('Системные')
                ->addPermission('admin.system.debugbar.view', 'Панель отладки: просмотр')
                ->addPermission('admin.system.debugbar.console', 'Панель отладки: консоль (выполнение кода)')
                ->addPermission('admin.settings.debugbar.view', 'Панель отладки: настройки, просмотр')
                ->addPermission('admin.settings.debugbar.update', 'Панель отладки: настройки, изменение'),
        );

        app(SettingsRegistry::class)->add(DebugbarSettings::class);
    }
}
