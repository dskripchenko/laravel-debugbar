<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Support;

final class Redactor
{
    public const MASK = '********';

    /**
     * @param  list<string>  $fragments
     */
    public function __construct(private readonly array $fragments) {}

    public static function fromConfig(): self
    {
        return new self(array_map('strval', (array) config('debugbar.redact', [])));
    }

    public function sensitive(string $name): bool
    {
        foreach ($this->fragments as $fragment) {
            if ($fragment !== '' && stripos($name, $fragment) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Masks the values of sensitive keys, at any depth, and flattens objects
     * and long strings into something the panel can show.
     */
    public function scrub(mixed $value, string $key = '', int $depth = 0): mixed
    {
        if ($key !== '' && $this->sensitive($key)) {
            return self::MASK;
        }
        if (is_array($value)) {
            if ($depth > 6) {
                return '[…]';
            }
            $out = [];
            foreach ($value as $k => $v) {
                $out[$k] = $this->scrub($v, (string) $k, $depth + 1);
            }

            return $out;
        }
        if (is_object($value)) {
            return '['.get_class($value).']';
        }
        if (is_string($value) && mb_strlen($value) > 500) {
            return mb_substr($value, 0, 500).'…';
        }

        return $value;
    }
}
