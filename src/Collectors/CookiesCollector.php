<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Collectors;

use Dskripchenko\LaravelDebugbar\Support\Redactor;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

final class CookiesCollector implements Collector
{
    public function __construct(private readonly Redactor $redactor) {}

    public function mode(): string
    {
        return 'cookies';
    }

    public function start(): void {}

    public function collect(Request $request, Response $response): array
    {
        $reveal = (bool) config('debugbar.cookies.reveal_values', false);
        $sent = [];
        foreach ($request->cookies->all() as $name => $value) {
            $sent[] = $this->row((string) $name, $value, $reveal);
        }
        $set = [];
        foreach ($response->headers->getCookies() as $cookie) {
            /** @var Cookie $cookie */
            $row = $this->row($cookie->getName(), $cookie->getValue(), $reveal);
            $row['expires'] = $cookie->getExpiresTime() === 0 ? null : date('c', $cookie->getExpiresTime());
            $row['flags'] = array_values(array_filter([
                $cookie->isSecure() ? 'Secure' : null,
                $cookie->isHttpOnly() ? 'HttpOnly' : null,
                $cookie->getSameSite() !== null ? 'SameSite='.$cookie->getSameSite() : null,
            ]));
            $set[] = $row;
        }

        return ['request' => $sent, 'response' => $set];
    }

    /**
     * @return array<string, mixed>
     */
    private function row(string $name, mixed $value, bool $reveal): array
    {
        $string = is_scalar($value) ? (string) $value : '';
        $shown = $reveal && ! $this->redactor->sensitive($name)
            ? (mb_strlen($string) > 200 ? mb_substr($string, 0, 200).'…' : $string)
            : Redactor::MASK;

        return ['name' => $name, 'size' => strlen($string), 'value' => $shown];
    }
}
