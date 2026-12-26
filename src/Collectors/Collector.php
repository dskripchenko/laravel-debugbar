<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Collectors;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

interface Collector
{
    /** The mode that switches this collector on and names its section. */
    public function mode(): string;

    public function start(): void;

    /**
     * @return array<string, mixed>
     */
    public function collect(Request $request, Response $response): array;
}
