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
