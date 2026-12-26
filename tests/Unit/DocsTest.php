<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class DocsTest extends TestCase
{
    private const ROOT = __DIR__.'/../..';

    private const LOCALES = ['en', 'ru', 'de', 'zh'];

    private const PAGES = ['README.md', 'getting-started.md', 'usage.md', 'configuration.md', 'security.md'];

    public function test_every_locale_has_every_page(): void
    {
        foreach (self::LOCALES as $locale) {
            foreach (self::PAGES as $page) {
                $this->assertFileExists(self::ROOT."/docs/{$locale}/{$page}", "{$locale}/{$page}");
            }
        }
    }

    public function test_pages_declare_their_locale_and_status(): void
    {
        foreach (self::LOCALES as $locale) {
            foreach (self::PAGES as $page) {
                $text = (string) file_get_contents(self::ROOT."/docs/{$locale}/{$page}");
                $this->assertStringStartsWith("---\n", $text, "{$locale}/{$page}");
                $this->assertStringContainsString("locale: {$locale}\n", $text, "{$locale}/{$page}");
                $this->assertStringContainsString("status: stable\n", $text, "{$locale}/{$page}");
            }
        }
    }

    public function test_relative_links_resolve(): void
    {
        $files = array_merge(
            [self::ROOT.'/README.md'],
            glob(self::ROOT.'/docs/*/*.md') ?: [],
        );
        foreach ($files as $file) {
            preg_match_all('/\]\((?!https?:|#|mailto:)([^)#\s]+)(?:#[^)]*)?\)/', (string) file_get_contents($file), $m);
            foreach ($m[1] as $link) {
                $this->assertFileExists(dirname($file).'/'.$link, basename(dirname($file)).'/'.basename($file)." links to {$link}");
            }
        }
    }

    public function test_every_locale_documents_every_config_key(): void
    {
        $config = (string) file_get_contents(self::ROOT.'/config/debugbar.php');
        $keys = ['enabled', 'path', 'route_middleware', 'middleware_groups', 'guards', 'redact', 'allow_in_production', 'allowed_ips', 'allow_commit', 'rate_limit', 'audit_channel', 'reveal_values', 'slow_ms'];
        foreach ($keys as $key) {
            $this->assertStringContainsString($key, $config, $key);
            foreach (self::LOCALES as $locale) {
                $this->assertStringContainsString($key, (string) file_get_contents(self::ROOT."/docs/{$locale}/configuration.md"), "{$locale}: {$key}");
            }
        }
    }

    public function test_every_mode_is_documented_in_every_locale(): void
    {
        $modes = ['panel', 'request', 'queries', 'cookies', 'session', 'environment', 'logs', 'console'];
        foreach (self::LOCALES as $locale) {
            $usage = (string) file_get_contents(self::ROOT."/docs/{$locale}/usage.md");
            foreach ($modes as $mode) {
                if ($mode === 'panel') {
                    continue;
                }
                $this->assertStringContainsString("| {$mode} |", $usage, "{$locale}: {$mode}");
            }
        }
    }
}
