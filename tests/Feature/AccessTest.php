<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Tests\Feature;

use Dskripchenko\LaravelDebugbar\Tests\TestCase;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Gate;

final class AccessTest extends TestCase
{
    public function test_nobody_is_allowed_by_default(): void
    {
        $this->getJson('/_debugbar/state')->assertForbidden();
        $this->actingAs(new User);
        $this->getJson('/_debugbar/state')->assertForbidden();
    }

    public function test_gate_ability_decides(): void
    {
        $this->actingAs(new User);
        Gate::define('debugbar.view', fn () => true);
        $this->getJson('/_debugbar/state')->assertOk()->assertJsonPath('can.console', false);
    }

    public function test_has_access_permission_decides(): void
    {
        $user = new class extends User
        {
            public function hasAccess(string $permission): bool
            {
                return $permission === 'admin.system.debugbar.view';
            }
        };
        $this->actingAs($user);
        $this->getJson('/_debugbar/state')->assertOk()->assertJsonPath('can.console', false)->assertJsonPath('can.manage', false);
        $this->postJson('/_debugbar/console', ['code' => '1'])->assertForbidden();
    }

    public function test_console_needs_its_own_ability(): void
    {
        $this->allow(['view']);
        $this->postJson('/_debugbar/console', ['code' => '1'])->assertForbidden();
    }

    public function test_toggling_needs_manage(): void
    {
        $this->allow(['view']);
        $this->putJson('/_debugbar/modes', ['modes' => ['queries' => false]])->assertForbidden();
    }
}
