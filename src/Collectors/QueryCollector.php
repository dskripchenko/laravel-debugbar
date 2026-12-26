<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Collectors;

use Dskripchenko\LaravelDebugbar\Support\Redactor;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class QueryCollector implements Collector
{
    /** @var list<array<string, mixed>> */
    private array $queries = [];

    private int $total = 0;

    public function __construct(private readonly Redactor $redactor) {}

    public function mode(): string
    {
        return 'queries';
    }

    public function start(): void
    {
        $this->queries = [];
        $this->total = 0;
        DB::listen(function (QueryExecuted $query): void {
            $this->total++;
            if (count($this->queries) >= (int) config('debugbar.queries.limit', 500)) {
                return;
            }
            $this->queries[] = $this->record($query);
        });
    }

    public function collect(Request $request, Response $response): array
    {
        $seen = [];
        foreach ($this->queries as $query) {
            $key = $query['sql'].'|'.json_encode($query['bindings']);
            $seen[$key] = ($seen[$key] ?? 0) + 1;
        }
        $queries = array_map(function (array $q) use ($seen): array {
            $q['duplicates'] = $seen[$q['sql'].'|'.json_encode($q['bindings'])] - 1;

            return $q;
        }, $this->queries);

        return [
            'count' => $this->total,
            'truncated' => $this->total > count($this->queries),
            'time_ms' => round(array_sum(array_column($this->queries, 'time_ms')), 2),
            'slow' => count(array_filter($queries, static fn (array $q): bool => $q['slow'])),
            'duplicates' => count(array_filter($queries, static fn (array $q): bool => $q['duplicates'] > 0)),
            'items' => $queries,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function record(QueryExecuted $query): array
    {
        $bindings = [];
        if (config('debugbar.queries.bindings', true)) {
            $mask = $this->redactor->sensitive($query->sql);
            foreach ($query->bindings as $binding) {
                $bindings[] = $mask ? Redactor::MASK : $this->printable($binding);
            }
        }

        return [
            'sql' => $query->sql,
            'bindings' => $bindings,
            'time_ms' => round($query->time, 2),
            'connection' => $query->connectionName,
            'slow' => $query->time >= (float) config('debugbar.queries.slow_ms', 100),
            'caller' => config('debugbar.queries.backtrace', true) ? $this->caller() : null,
        ];
    }

    private function printable(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }
        if (is_scalar($value) || $value === null) {
            return is_string($value) && mb_strlen($value) > 200 ? mb_substr($value, 0, 200).'…' : $value;
        }

        return is_object($value) ? '['.get_class($value).']' : '[array]';
    }

    private function caller(): ?string
    {
        $base = base_path().DIRECTORY_SEPARATOR;
        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 25) as $frame) {
            $file = $frame['file'] ?? null;
            if ($file === null || str_contains($file, DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR)
                || str_contains($file, 'laravel-debugbar')) {
                continue;
            }

            return str_replace($base, '', $file).':'.($frame['line'] ?? 0);
        }

        return null;
    }
}
