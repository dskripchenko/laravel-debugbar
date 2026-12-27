<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * The modes and their state: config sets what is available and the default,
 * the admin_settings table (group 'debugbar') holds the overrides.
 */
final class Modes
{
    public const GROUP = 'debugbar';

    private const CACHE_KEY = 'debugbar:modes';

    public const NAMES = ['panel', 'request', 'queries', 'cookies', 'session', 'environment', 'logs', 'console'];

    /** @var array<string, bool>|null */
    private ?array $overrides = null;

    public function available(string $mode): bool
    {
        return (bool) config("debugbar.modes.{$mode}.available", false);
    }

    public function enabled(string $mode): bool
    {
        if (! config('debugbar.enabled') || ! $this->available($mode)) {
            return false;
        }
        $overrides = $this->overrides();

        return array_key_exists($mode, $overrides)
            ? $overrides[$mode]
            : (bool) config("debugbar.modes.{$mode}.default", false);
    }

    /**
     * @return array<string, array{available: bool, enabled: bool}>
     */
    public function all(): array
    {
        $out = [];
        foreach (self::NAMES as $mode) {
            $out[$mode] = ['available' => $this->available($mode), 'enabled' => $this->enabled($mode)];
        }

        return $out;
    }

    public function storable(): bool
    {
        try {
            return Schema::hasTable('admin_settings');
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @param  array<string, bool>  $values
     */
    public function save(array $values): void
    {
        foreach ($values as $mode => $on) {
            DB::table('admin_settings')->updateOrInsert(
                ['group' => self::GROUP, 'key' => $mode, 'owner_type' => null, 'owner_id' => null],
                ['value' => json_encode((bool) $on), 'updated_at' => now(), 'created_at' => now()],
            );
        }
        $this->flush();
    }

    public function flush(): void
    {
        $this->overrides = null;
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // No cache to clear: the next read goes to the table.
        }
    }

    /**
     * @return array<string, bool>
     */
    private function overrides(): array
    {
        if ($this->overrides !== null) {
            return $this->overrides;
        }
        // Every request asks for the modes before it is known who sends it, so a guest's or a
        // static page's request must not cost the database (a connection, then two queries).
        $ttl = (int) config('debugbar.modes_ttl', 60);
        if ($ttl <= 0) {
            return $this->overrides = $this->load();
        }
        try {
            $stored = Cache::remember(self::CACHE_KEY, $ttl, fn (): array => $this->load());
        } catch (Throwable) {
            $stored = $this->load();
        }

        return $this->overrides = $stored;
    }

    /**
     * @return array<string, bool>
     */
    private function load(): array
    {
        $overrides = [];
        if (! $this->storable()) {
            return $overrides;
        }
        try {
            $rows = DB::table('admin_settings')
                ->where('group', self::GROUP)->whereNull('owner_type')->whereNull('owner_id')
                ->get(['key', 'value']);
        } catch (Throwable) {
            return $overrides;
        }
        foreach ($rows as $row) {
            $mode = (string) $row->key;
            if (in_array($mode, self::NAMES, true)) {
                $overrides[$mode] = filter_var(json_decode((string) $row->value, true), FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $overrides;
    }
}
