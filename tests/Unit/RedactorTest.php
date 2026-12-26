<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Tests\Unit;

use Dskripchenko\LaravelDebugbar\Support\Redactor;
use PHPUnit\Framework\TestCase;

final class RedactorTest extends TestCase
{
    public function test_masks_sensitive_keys_at_any_depth(): void
    {
        $r = new Redactor(['password', 'token']);
        $out = $r->scrub(['user' => 'a', 'Password' => 'p', 'nested' => ['api_token' => 't', 'ok' => 1]]);
        $this->assertSame(['user' => 'a', 'Password' => '********', 'nested' => ['api_token' => '********', 'ok' => 1]], $out);
    }

    public function test_flattens_objects_and_long_strings(): void
    {
        $r = new Redactor([]);
        $this->assertSame('[stdClass]', $r->scrub(new \stdClass));
        $this->assertSame(501, mb_strlen((string) $r->scrub(str_repeat('a', 900))));
    }
}
