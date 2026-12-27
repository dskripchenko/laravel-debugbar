<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Tests\Feature;

use Dskripchenko\LaravelDebugbar\Support\Modes;
use Dskripchenko\LaravelDebugbar\Tests\TestCase;

final class ModesTest extends TestCase
{
    public function test_config_default_applies_until_overridden(): void
    {
        $this->assertTrue(app(Modes::class)->enabled('queries'));
        $this->allow();
        $this->putJson('/_debugbar/modes', ['modes' => ['queries' => false]])->assertOk()
            ->assertJsonPath('modes.queries.enabled', false);
        $this->assertFalse(app(Modes::class)->enabled('queries'));
        $this->assertDatabaseHas('admin_settings', ['group' => 'debugbar', 'key' => 'queries', 'value' => 'false']);
    }

    public function test_the_stored_modes_are_read_from_the_table_once_a_minute_not_per_request(): void
    {
        $queries = [];
        \Illuminate\Support\Facades\DB::listen(static function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        app(Modes::class)->enabled('queries');
        $first = count($queries);
        $this->assertGreaterThan(0, $first);

        // A later request of the same worker: a new instance, the same cache.
        $this->app->forgetInstance(Modes::class);
        app(Modes::class)->enabled('queries');
        app(Modes::class)->enabled('logs');

        $this->assertCount($first, $queries);
    }

    public function test_a_change_is_seen_at_once_and_the_table_is_read_again(): void
    {
        $this->assertTrue(app(Modes::class)->enabled('queries'));
        app(Modes::class)->save(['queries' => false]);

        $this->app->forgetInstance(Modes::class);
        $this->assertFalse(app(Modes::class)->enabled('queries'));
    }

    public function test_a_zero_ttl_reads_the_table_every_time(): void
    {
        config(['debugbar.modes_ttl' => 0]);
        $queries = [];
        \Illuminate\Support\Facades\DB::listen(static function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        app(Modes::class)->enabled('queries');
        $this->app->forgetInstance(Modes::class);
        app(Modes::class)->enabled('queries');

        $this->assertGreaterThanOrEqual(4, count($queries));
    }

    public function test_an_unavailable_mode_cannot_be_switched_on(): void
    {
        config(['debugbar.modes.logs.available' => false]);
        $this->allow();
        $this->putJson('/_debugbar/modes', ['modes' => ['logs' => true]])->assertStatus(422);
        $this->assertFalse(app(Modes::class)->enabled('logs'));
    }

    public function test_an_override_cannot_exceed_the_config(): void
    {
        $this->allow();
        $this->putJson('/_debugbar/modes', ['modes' => ['console' => true]])->assertOk();
        config(['debugbar.modes.console.available' => false]);
        app(Modes::class)->flush();
        $this->assertFalse(app(Modes::class)->enabled('console'));
    }
}
