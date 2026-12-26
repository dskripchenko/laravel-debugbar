<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Collectors;

use Dskripchenko\LaravelDebugbar\Support\Redactor;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequestCollector implements Collector
{
    private float $started = 0.0;

    public function __construct(private readonly Redactor $redactor) {}

    public function mode(): string
    {
        return 'request';
    }

    public function start(): void
    {
        $this->started = microtime(true);
    }

    public function collect(Request $request, Response $response): array
    {
        $now = microtime(true);
        $origin = defined('LARAVEL_START') ? (float) LARAVEL_START : (float) ($_SERVER['REQUEST_TIME_FLOAT'] ?? $this->started);
        $route = $request->route();

        return [
            'method' => $request->method(),
            'uri' => $request->getRequestUri(),
            'ip' => $request->ip(),
            'status' => $response->getStatusCode(),
            'content_type' => $response->headers->get('Content-Type'),
            'duration_ms' => round(($now - $origin) * 1000, 2),
            'handling_ms' => round(($now - $this->started) * 1000, 2),
            'boot_ms' => round(max(0.0, $this->started - $origin) * 1000, 2),
            'memory_peak_mb' => round(memory_get_peak_usage(true) / 1048576, 2),
            'route' => $route === null ? null : [
                'name' => $route->getName(),
                'action' => $route->getActionName(),
                'middleware' => array_values(array_map('strval', $route->gatherMiddleware())),
            ],
            'request_headers' => $this->headers($request->headers->all()),
            'response_headers' => $this->headers($response->headers->all()),
            'query' => $this->redactor->scrub($request->query->all()),
            'input' => $this->redactor->scrub($request->request->all()),
        ];
    }

    /**
     * @param  array<string, list<string|null>>  $headers
     * @return array<string, string>
     */
    private function headers(array $headers): array
    {
        $out = [];
        foreach ($headers as $name => $values) {
            $out[$name] = $this->redactor->sensitive($name)
                ? Redactor::MASK
                : implode(', ', array_map(static fn ($v): string => (string) $v, $values));
        }
        ksort($out);

        return $out;
    }
}
