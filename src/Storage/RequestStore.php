<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Storage;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

/**
 * The recorded requests, kept in the cache: the newest first, trimmed to
 * storage.keep entries, each living storage.ttl seconds.
 */
final class RequestStore
{
    /**
     * @param  array<string, mixed>  $record
     */
    public function put(string $id, array $record): void
    {
        $cache = $this->cache();
        $ttl = (int) config('debugbar.storage.ttl', 3600);
        $cache->put($this->key('r:'.$id), $record, $ttl);

        $index = array_values(array_filter((array) $cache->get($this->key('index'), []), static fn ($i): bool => $i !== $id));
        array_unshift($index, $id);
        $keep = max(1, (int) config('debugbar.storage.keep', 50));
        foreach (array_slice($index, $keep) as $old) {
            $cache->forget($this->key('r:'.$old));
        }
        $cache->put($this->key('index'), array_slice($index, 0, $keep), $ttl);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $id): ?array
    {
        $record = $this->cache()->get($this->key('r:'.$id));

        return is_array($record) ? $record : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function summaries(): array
    {
        $out = [];
        foreach ((array) $this->cache()->get($this->key('index'), []) as $id) {
            $record = $this->find((string) $id);
            if ($record === null) {
                continue;
            }
            $out[] = $record['summary'];
        }

        return $out;
    }

    public function clear(): void
    {
        $cache = $this->cache();
        foreach ((array) $cache->get($this->key('index'), []) as $id) {
            $cache->forget($this->key('r:'.$id));
        }
        $cache->forget($this->key('index'));
    }

    private function cache(): Repository
    {
        $store = config('debugbar.storage.store');

        return Cache::store(is_string($store) ? $store : null);
    }

    private function key(string $name): string
    {
        return config('debugbar.storage.prefix', 'debugbar').':'.$name;
    }
}
