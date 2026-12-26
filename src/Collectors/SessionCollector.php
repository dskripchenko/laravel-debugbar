<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Collectors;

use Dskripchenko\LaravelDebugbar\Support\Redactor;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SessionCollector implements Collector
{
    public function __construct(private readonly Redactor $redactor) {}

    public function mode(): string
    {
        return 'session';
    }

    public function start(): void {}

    public function collect(Request $request, Response $response): array
    {
        if (! $request->hasSession() || ! $request->session()->isStarted()) {
            return ['started' => false, 'data' => []];
        }
        $session = $request->session();

        return [
            'started' => true,
            'driver' => (string) config('session.driver'),
            'id' => Redactor::MASK,
            'data' => $this->redactor->scrub($session->all()),
        ];
    }
}
