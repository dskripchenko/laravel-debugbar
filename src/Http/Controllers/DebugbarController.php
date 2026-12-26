<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Http\Controllers;

use Dskripchenko\LaravelDebugbar\Console\ConsoleRunner;
use Dskripchenko\LaravelDebugbar\Debugbar;
use Dskripchenko\LaravelDebugbar\Support\Access;
use Dskripchenko\LaravelDebugbar\Support\Modes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

final class DebugbarController
{
    public function __construct(private readonly Debugbar $debugbar) {}

    public function script(): Response
    {
        $this->guard(null);
        $file = __DIR__.'/../../../resources/dist/debugbar.js';

        return response((string) file_get_contents($file), 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function state(Request $request): JsonResponse
    {
        $this->guard(Access::VIEW, $request);
        $access = $this->debugbar->access();
        $modes = $this->debugbar->modes();

        return response()->json([
            'modes' => $modes->all(),
            'can' => [
                'console' => $access->can(Access::CONSOLE, $request),
                'manage' => $access->can(Access::MANAGE, $request) && $modes->storable(),
                'commit' => (bool) config('debugbar.console.allow_commit', false),
            ],
            'console_rollback' => (bool) config('debugbar.console.rollback', true),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $this->guard(Access::VIEW, $request);

        return response()->json(['items' => $this->debugbar->store()->summaries()]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->guard(Access::VIEW, $request);
        $record = $this->debugbar->store()->find($id);
        abort_if($record === null, 404);

        return response()->json($record);
    }

    public function clear(Request $request): JsonResponse
    {
        $this->guard(Access::VIEW, $request);
        $this->debugbar->store()->clear();

        return response()->json(['ok' => true]);
    }

    public function updateModes(Request $request): JsonResponse
    {
        $this->guard(Access::MANAGE, $request);
        $modes = $this->debugbar->modes();
        abort_unless($modes->storable(), 422, 'Settings storage is not available.');

        $input = $request->validate(['modes' => ['required', 'array'], 'modes.*' => ['boolean']]);
        $values = [];
        foreach ($input['modes'] as $mode => $on) {
            if (! in_array($mode, Modes::NAMES, true)) {
                continue;
            }
            // A mode the config does not make available can only stay off.
            abort_if($on && ! $modes->available($mode), 422, "Mode {$mode} is not available.");
            $values[$mode] = (bool) $on;
        }
        $modes->save($values);

        return response()->json(['modes' => $modes->all()]);
    }

    public function console(Request $request, ConsoleRunner $runner): JsonResponse
    {
        $this->guard(Access::CONSOLE, $request);
        $input = $request->validate(['code' => ['required', 'string', 'max:20000'], 'commit' => ['sometimes', 'boolean']]);

        $actor = $this->debugbar->access()->actor(Access::CONSOLE, $request);
        $who = $actor !== null && method_exists($actor, 'getAuthIdentifier') ? (string) $actor->getAuthIdentifier() : 'unknown';
        $limit = (int) config('debugbar.console.rate_limit', 30);
        $key = 'debugbar-console:'.$who;
        if ($limit > 0 && RateLimiter::tooManyAttempts($key, $limit)) {
            abort(429, 'Too many console executions.');
        }
        RateLimiter::hit($key, 60);

        $result = $runner->run($input['code'], (bool) ($input['commit'] ?? false));

        $channel = config('debugbar.console.audit_channel');
        Log::channel(is_string($channel) ? $channel : null)->warning('debugbar.console executed', [
            'user' => $who,
            'ip' => $request->ip(),
            'code' => $input['code'],
            'ok' => $result['ok'],
            'rolled_back' => $result['rolled_back'],
        ]);

        return response()->json($result);
    }

    private function guard(?string $ability, ?Request $request = null): void
    {
        abort_unless(config('debugbar.enabled'), 404);
        if ($ability !== null) {
            abort_unless($this->debugbar->access()->can($ability, $request), 403);
        }
    }
}
