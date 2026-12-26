<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Tests\Feature;

use Dskripchenko\LaravelDebugbar\Tests\TestCase;

final class InjectionTest extends TestCase
{
    public function test_authorised_viewer_gets_widget_and_header(): void
    {
        $this->allow();
        $res = $this->get('/page');
        $res->assertOk()->assertHeader('X-Debugbar-Id');
        $this->assertStringContainsString('data-debugbar=', $res->getContent());
        $this->assertStringContainsString('/_debugbar/assets/debugbar.js', $res->getContent());
        $this->assertLessThan(strpos($res->getContent(), '</body>'), strpos($res->getContent(), 'debugbar.js'));
    }

    public function test_json_gets_header_but_no_script(): void
    {
        $this->allow();
        $res = $this->get('/json');
        $res->assertHeader('X-Debugbar-Id');
        $this->assertStringNotContainsString('debugbar', $res->getContent());
    }

    public function test_unauthorised_visitor_sees_nothing(): void
    {
        $res = $this->get('/page');
        $res->assertHeaderMissing('X-Debugbar-Id');
        $this->assertStringNotContainsString('debugbar', $res->getContent());
    }

    public function test_user_without_view_ability_sees_nothing(): void
    {
        $this->allow(['console']);
        $this->get('/page')->assertHeaderMissing('X-Debugbar-Id');
    }

    public function test_disabled_master_switch_does_nothing(): void
    {
        $this->allow();
        config(['debugbar.enabled' => false]);
        $this->get('/page')->assertHeaderMissing('X-Debugbar-Id');
        $this->getJson('/_debugbar/state')->assertNotFound();
    }

    public function test_panel_mode_off_stops_profiling(): void
    {
        $this->allow();
        config(['debugbar.modes.panel.default' => false]);
        $this->get('/page')->assertHeaderMissing('X-Debugbar-Id');
    }
}
