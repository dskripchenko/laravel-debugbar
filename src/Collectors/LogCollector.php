<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Collectors;

use Dskripchenko\LaravelDebugbar\Support\Redactor;
use Illuminate\Http\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Symfony\Component\HttpFoundation\Response;

final class LogCollector implements Collector
{
    /** @var list<array<string, mixed>> */
    private array $records = [];

    public function __construct(private readonly Redactor $redactor) {}

    public function mode(): string
    {
        return 'logs';
    }

    public function start(): void
    {
        $this->records = [];
        Event::listen(MessageLogged::class, function (MessageLogged $event): void {
            if (count($this->records) >= (int) config('debugbar.logs.limit', 200)) {
                return;
            }
            $this->records[] = [
                'level' => $event->level,
                'message' => mb_substr((string) $event->message, 0, 1000),
                'context' => $this->redactor->scrub($event->context),
            ];
        });
    }

    public function collect(Request $request, Response $response): array
    {
        return ['count' => count($this->records), 'items' => $this->records];
    }
}
