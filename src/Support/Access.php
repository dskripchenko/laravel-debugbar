<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Support;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Role checks. Nothing is allowed unless a callback, a Gate ability or the
 * user's hasAccess() says so.
 */
final class Access
{
    public const VIEW = 'view';

    public const CONSOLE = 'console';

    public const MANAGE = 'manage';

    /** @var (Closure(object, string, Request): bool)|null */
    private ?Closure $callback = null;

    public function __construct(private readonly Modes $modes) {}

    /**
     * @param  Closure(object, string, Request): bool  $callback
     */
    public function using(Closure $callback): void
    {
        $this->callback = $callback;
    }

    public function can(string $ability, ?Request $request = null): bool
    {
        if (! config('debugbar.enabled')) {
            return false;
        }
        $request ??= request();

        foreach ($this->users() as $user) {
            if ($this->allows($user, $ability, $request)) {
                return $ability !== self::CONSOLE || $this->consoleAllowed($request);
            }
        }

        return false;
    }

    /**
     * The first user of any guard that has the ability, for the audit trail.
     */
    public function actor(string $ability, ?Request $request = null): ?object
    {
        $request ??= request();
        foreach ($this->users() as $user) {
            if ($this->allows($user, $ability, $request)) {
                return $user;
            }
        }

        return null;
    }

    public function consoleAllowed(Request $request): bool
    {
        if (! $this->modes->enabled('console')) {
            return false;
        }
        if (app()->isProduction() && ! config('debugbar.console.allow_in_production')) {
            return false;
        }
        $ips = (array) config('debugbar.console.allowed_ips', []);

        return $ips === [] || in_array((string) $request->ip(), $ips, true);
    }

    private function allows(object $user, string $ability, Request $request): bool
    {
        if ($this->callback !== null) {
            return (bool) ($this->callback)($user, $ability, $request);
        }
        $gate = 'debugbar.'.$ability;
        if (Gate::has($gate)) {
            return Gate::forUser($user)->allows($gate);
        }
        $permission = config("debugbar.permissions.{$ability}");

        return is_string($permission) && $permission !== ''
            && method_exists($user, 'hasAccess') && (bool) $user->hasAccess($permission);
    }

    /**
     * @return list<object>
     */
    private function users(): array
    {
        $guards = config('debugbar.guards');
        $guards = is_array($guards) ? $guards : array_keys((array) config('auth.guards', []));
        $users = [];
        foreach ($guards as $guard) {
            try {
                $user = Auth::guard((string) $guard)->user();
            } catch (\Throwable) {
                continue;
            }
            if (is_object($user)) {
                $users[] = $user;
            }
        }

        return $users;
    }
}
