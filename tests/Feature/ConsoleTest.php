<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Tests\Feature;

use Dskripchenko\LaravelDebugbar\Tests\TestCase;
use Illuminate\Support\Facades\DB;

final class ConsoleTest extends TestCase
{
    private function run_(string $code, array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/_debugbar/console', ['code' => $code] + $extra);
    }

    public function test_expression_returns_its_value(): void
    {
        $this->allow();
        $this->run_('1 + 2')->assertOk()->assertJsonPath('ok', true)->assertJsonPath('result', '3');
    }

    public function test_statements_return_the_last_expression(): void
    {
        $this->allow();
        $res = $this->run_('$a = 4; $b = 5; $a * $b;')->assertOk();
        $res->assertJsonPath('result', '20');
        $this->run_('echo "hi"; strtoupper("x")')->assertJsonPath('output', 'hi')->assertJsonPath('result', '"X"');
        $this->run_('foreach ([1,2] as $i) { echo $i; }')->assertJsonPath('output', '12');
        $this->run_('return config("app.name") ? 1 : 2;')->assertJsonPath('ok', true);
    }

    public function test_errors_are_reported_not_thrown(): void
    {
        $this->allow();
        $this->run_('throw new RuntimeException("boom");')->assertOk()
            ->assertJsonPath('ok', false)->assertJsonPath('error.class', 'RuntimeException')->assertJsonPath('error.message', 'boom');
        $this->run_('this is not php')->assertOk()->assertJsonPath('ok', false);
    }

    public function test_database_changes_are_rolled_back(): void
    {
        $this->allow();
        $this->run_('\\Illuminate\\Support\\Facades\\DB::table("admin_settings")->insert(["group" => "x", "key" => "k", "created_at" => now(), "updated_at" => now()]); \\Illuminate\\Support\\Facades\\DB::table("admin_settings")->count()')
            ->assertJsonPath('result', '1')->assertJsonPath('rolled_back', true);
        $this->assertSame(0, DB::table('admin_settings')->where('group', 'x')->count());
    }

    public function test_the_time_limit_is_put_back_after_a_run(): void
    {
        $this->allow();
        config(['debugbar.console.timeout' => 7]);
        @set_time_limit(0);

        $this->run_('1')->assertOk();

        $this->assertSame('0', (string) ini_get('max_execution_time'));
    }

    public function test_commit_needs_the_config_to_allow_it(): void
    {
        $this->allow();
        $code = '\\Illuminate\\Support\\Facades\\DB::table("admin_settings")->insert(["group" => "x", "key" => "k", "created_at" => now(), "updated_at" => now()]);';
        $this->run_($code, ['commit' => true])->assertJsonPath('rolled_back', true);
        $this->assertSame(0, DB::table('admin_settings')->where('group', 'x')->count());

        config(['debugbar.console.allow_commit' => true]);
        $this->run_($code, ['commit' => true])->assertJsonPath('rolled_back', false);
        $this->assertSame(1, DB::table('admin_settings')->where('group', 'x')->count());
    }

    public function test_refused_in_production_unless_allowed(): void
    {
        $this->allow();
        $this->withoutMiddleware();
        $this->app['env'] = 'production';
        $this->run_('1')->assertForbidden();
        config(['debugbar.console.allow_in_production' => true]);
        $this->run_('1')->assertOk();
    }

    public function test_refused_when_the_mode_is_off_or_unavailable(): void
    {
        $this->allow();
        config(['debugbar.modes.console.default' => false]);
        $this->run_('1')->assertForbidden();
        config(['debugbar.modes.console.default' => true, 'debugbar.modes.console.available' => false]);
        $this->run_('1')->assertForbidden();
    }

    public function test_ip_allow_list(): void
    {
        $this->allow();
        config(['debugbar.console.allowed_ips' => ['10.9.9.9']]);
        $this->run_('1')->assertForbidden();
        config(['debugbar.console.allowed_ips' => ['127.0.0.1']]);
        $this->run_('1')->assertOk();
    }

    public function test_every_run_is_audited_and_rate_limited(): void
    {
        $this->allow();
        $file = sys_get_temp_dir().'/debugbar-audit-'.uniqid().'.log';
        config(['logging.channels.audit' => ['driver' => 'single', 'path' => $file], 'debugbar.console.audit_channel' => 'audit']);
        $this->run_('7 * 6')->assertOk();
        $logged = (string) file_get_contents($file);
        @unlink($file);
        $this->assertStringContainsString('debugbar.console executed', $logged);
        $this->assertStringContainsString('7 * 6', $logged);

        config(['debugbar.console.rate_limit' => 2]);
        $this->run_('1');
        $this->run_('1')->assertStatus(429);
    }
}
