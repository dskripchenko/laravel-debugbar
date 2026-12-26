<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Collectors;

use Composer\InstalledVersions;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnvironmentCollector implements Collector
{
    public function mode(): string
    {
        return 'environment';
    }

    public function start(): void {}

    public function collect(Request $request, Response $response): array
    {
        $packages = [];
        foreach (InstalledVersions::getInstalledPackages() as $name) {
            $packages[$name] = InstalledVersions::getPrettyVersion($name) ?? '?';
        }
        ksort($packages);

        return [
            'php' => PHP_VERSION,
            'sapi' => PHP_SAPI,
            'os' => PHP_OS_FAMILY,
            'laravel' => app()->version(),
            'environment' => app()->environment(),
            'debug' => (bool) config('app.debug'),
            'url' => (string) config('app.url'),
            'locale' => app()->getLocale(),
            'timezone' => (string) config('app.timezone'),
            'drivers' => [
                'database' => (string) config('database.default'),
                'cache' => (string) config('cache.default'),
                'session' => (string) config('session.driver'),
                'queue' => (string) config('queue.default'),
                'mail' => (string) config('mail.default'),
            ],
            'memory_limit' => (string) ini_get('memory_limit'),
            'opcache' => function_exists('opcache_get_status') && ini_get('opcache.enable') === '1',
            'extensions' => count(get_loaded_extensions()),
            'packages' => $packages,
        ];
    }
}
