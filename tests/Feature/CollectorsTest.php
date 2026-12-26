<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Tests\Feature;

use Dskripchenko\LaravelDebugbar\Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

final class CollectorsTest extends TestCase
{
    private function record(string $uri, array $cookies = []): array
    {
        $this->allow();
        $res = $this->withUnencryptedCookies($cookies)->get($uri);

        return $this->getJson('/_debugbar/requests/'.$res->headers->get('X-Debugbar-Id'))->assertOk()->json();
    }

    protected function defineRoutes($router): void
    {
        parent::defineRoutes($router);
        Route::middleware('web')->get('/work', function () {
            DB::select('select 1 as a');
            DB::select('select 1 as a');
            DB::select('select ? as password', ['hunter2']);
            Log::warning('careful', ['token' => 'abc', 'x' => 1]);
            session(['user_token' => 'zzz', 'plain' => 'v']);

            return response('<body></body>', 201, ['Content-Type' => 'text/html'])->cookie('fresh', 'val');
        });
    }

    public function test_collects_all_sections(): void
    {
        $r = $this->record('/work?q=1&api_token=abc', ['theme' => 'dark']);
        $s = $r['sections'];

        $this->assertSame(201, $s['request']['status']);
        $this->assertSame(201, $r['summary']['status']);
        $this->assertSame('GET', $s['request']['method']);
        $this->assertArrayHasKey('duration_ms', $s['request']);
        $this->assertSame('********', $s['request']['query']['api_token']);
        $this->assertSame('1', $s['request']['query']['q']);

        $this->assertSame(3, $s['queries']['count']);
        $this->assertSame(1, $s['queries']['duplicates'] > 0 ? 1 : 0);
        $this->assertSame(['********'], $s['queries']['items'][2]['bindings']);

        $logged = array_values(array_filter($s['logs']['items'], static fn (array $i): bool => $i['message'] === 'careful'));
        $this->assertCount(1, $logged);
        $this->assertSame('********', $logged[0]['context']['token']);
        $this->assertSame(1, $logged[0]['context']['x']);

        $this->assertSame('theme', $s['cookies']['request'][0]['name']);
        $this->assertSame('********', $s['cookies']['request'][0]['value']);
        $this->assertSame('fresh', $s['cookies']['response'][0]['name']);

        $this->assertSame('********', $s['session']['data']['user_token']);
        $this->assertSame('v', $s['session']['data']['plain']);

        $this->assertSame(PHP_VERSION, $s['environment']['php']);
        $this->assertArrayHasKey('laravel/framework', $s['environment']['packages']);
    }

    public function test_cookie_values_can_be_revealed_but_sensitive_names_stay_masked(): void
    {
        config(['debugbar.cookies.reveal_values' => true]);
        \Illuminate\Cookie\Middleware\EncryptCookies::except(['theme', 'api_token']);
        $r = $this->record('/page', ['theme' => 'dark', 'api_token' => 'x']);
        $byName = array_column($r['sections']['cookies']['request'], 'value', 'name');
        $this->assertSame('dark', $byName['theme']);
        $this->assertSame('********', $byName['api_token']);
    }

    public function test_a_disabled_mode_is_not_collected(): void
    {
        config(['debugbar.modes.queries.default' => false]);
        $r = $this->record('/work');
        $this->assertArrayNotHasKey('queries', $r['sections']);
        $this->assertArrayHasKey('request', $r['sections']);
    }

    public function test_the_panel_endpoints_are_not_profiled(): void
    {
        $this->allow();
        $this->getJson('/_debugbar/state')->assertHeaderMissing('X-Debugbar-Id');
    }

    public function test_store_keeps_only_the_newest(): void
    {
        config(['debugbar.storage.keep' => 2]);
        $this->allow();
        foreach (range(1, 4) as $_) {
            $this->get('/json');
        }
        $this->assertCount(2, $this->getJson('/_debugbar/requests')->json('items'));
        $this->deleteJson('/_debugbar/requests')->assertOk();
        $this->assertCount(0, $this->getJson('/_debugbar/requests')->json('items'));
    }
}
