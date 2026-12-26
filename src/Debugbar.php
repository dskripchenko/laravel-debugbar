<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar;

use Closure;
use Dskripchenko\LaravelDebugbar\Collectors\Collector;
use Dskripchenko\LaravelDebugbar\Collectors\CookiesCollector;
use Dskripchenko\LaravelDebugbar\Collectors\EnvironmentCollector;
use Dskripchenko\LaravelDebugbar\Collectors\LogCollector;
use Dskripchenko\LaravelDebugbar\Collectors\QueryCollector;
use Dskripchenko\LaravelDebugbar\Collectors\RequestCollector;
use Dskripchenko\LaravelDebugbar\Collectors\SessionCollector;
use Dskripchenko\LaravelDebugbar\Storage\RequestStore;
use Dskripchenko\LaravelDebugbar\Support\Access;
use Dskripchenko\LaravelDebugbar\Support\Modes;
use Dskripchenko\LaravelDebugbar\Support\Redactor;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * The entry point: starts the collectors of the enabled modes, and turns a
 * finished request into a stored record.
 */
final class Debugbar
{
    /** @var list<Collector> */
    private array $running = [];

    public function __construct(
        private readonly Modes $modes,
        private readonly Access $access,
        private readonly RequestStore $store,
    ) {}

    public function modes(): Modes
    {
        return $this->modes;
    }

    public function access(): Access
    {
        return $this->access;
    }

    public function store(): RequestStore
    {
        return $this->store;
    }

    /**
     * Replaces the config/Gate/hasAccess check with your own.
     *
     * @param  Closure(object, string, Request): bool  $callback  user, ability (view|console|manage), request
     */
    public function authorizeUsing(Closure $callback): void
    {
        $this->access->using($callback);
    }

    public function handles(Request $request): bool
    {
        return (bool) config('debugbar.enabled')
            && $this->modes->enabled('panel')
            && ! $request->is(trim((string) config('debugbar.path'), '/').'/*');
    }

    public function start(): void
    {
        $redactor = Redactor::fromConfig();
        $all = [
            new RequestCollector($redactor),
            new QueryCollector($redactor),
            new LogCollector($redactor),
            new CookiesCollector($redactor),
            new SessionCollector($redactor),
            new EnvironmentCollector,
        ];
        $this->running = [];
        foreach ($all as $collector) {
            if ($this->modes->enabled($collector->mode())) {
                $collector->start();
                $this->running[] = $collector;
            }
        }
    }

    /**
     * @return array{id: string, record: array<string, mixed>}
     */
    public function finish(Request $request, Response $response): array
    {
        $sections = [];
        foreach ($this->running as $collector) {
            $sections[$collector->mode()] = $collector->collect($request, $response);
        }
        $this->running = [];

        $id = (string) Str::uuid();
        $req = $sections['request'] ?? [];
        $queries = $sections['queries'] ?? [];
        $record = [
            'id' => $id,
            'at' => now()->toIso8601String(),
            'summary' => [
                'id' => $id,
                'at' => now()->toIso8601String(),
                'method' => $request->method(),
                'uri' => $request->getRequestUri(),
                'status' => $response->getStatusCode(),
                'duration_ms' => $req['duration_ms'] ?? null,
                'memory_peak_mb' => $req['memory_peak_mb'] ?? null,
                'queries' => $queries['count'] ?? null,
                'queries_ms' => $queries['time_ms'] ?? null,
            ],
            'sections' => $sections,
        ];
        $this->store->put($id, $record);

        return ['id' => $id, 'record' => $record];
    }
}
