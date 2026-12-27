<?php

declare(strict_types=1);

return [
    /*
     * The master kill switch. While it is false the package does nothing: no
     * collectors run, the routes answer 404 and no script is injected.
     */
    'enabled' => (bool) env('DEBUGBAR_ENABLED', false),

    /*
     * URL prefix of the panel's own endpoints (the widget script, the data
     * API, the console). Requests under it are never profiled.
     */
    'path' => env('DEBUGBAR_PATH', '_debugbar'),

    /*
     * Middleware of the panel's endpoints. They need a session for CSRF and
     * for the authenticated user, so keep 'web' unless you know better.
     */
    'route_middleware' => ['web'],

    /*
     * The middleware groups the collector is appended to. Every request that
     * goes through one of them can be profiled, wherever it lives in the app.
     */
    'middleware_groups' => ['web', 'api'],

    /*
     * Seconds the stored modes are kept in the cache, so a request does not ask the
     * database for them (they are asked for on every request, before the viewer is
     * known). A change made in the panel is seen at once; one made on the admin
     * settings page, within this time. 0 reads the table on every request.
     */
    'modes_ttl' => 60,

    /*
     * The modes. 'available' is the ceiling the config sets: a mode that is
     * not available can not be switched on from anywhere. 'default' is the
     * state until someone changes it in the admin settings (or through the
     * panel's own toggles), which is stored in the admin_settings table.
     */
    'modes' => [
        'panel' => ['available' => true, 'default' => true],
        'request' => ['available' => true, 'default' => true],
        'queries' => ['available' => true, 'default' => true],
        'cookies' => ['available' => true, 'default' => true],
        'session' => ['available' => true, 'default' => true],
        'environment' => ['available' => true, 'default' => true],
        'logs' => ['available' => true, 'default' => true],
        // Remote code execution. Off unless you both make it available and
        // switch it on, and refused in production unless console.allow_in_production.
        'console' => ['available' => false, 'default' => false],
    ],

    /*
     * Who may do what. Each ability is checked, in this order:
     *   1. the callback given to Debugbar::authorizeUsing();
     *   2. a Gate ability named 'debugbar.<ability>', if you define one;
     *   3. $user->hasAccess('<permission below>'), which the admin's users have.
     * Nobody is allowed when none of them says yes. The guards listed are
     * all tried; null means every guard from config('auth.guards').
     */
    'guards' => null,
    'permissions' => [
        'view' => 'admin.system.debugbar.view',
        'console' => 'admin.system.debugbar.console',
        'manage' => 'admin.settings.debugbar.update',
    ],

    'queries' => [
        'slow_ms' => 100,
        'limit' => 500,
        'bindings' => true,
        'backtrace' => true,
    ],

    'logs' => [
        'limit' => 200,
    ],

    // Key fragments whose values are never shown (case-insensitive).
    'redact' => ['password', 'passwd', 'token', 'secret', 'authorization', 'api_key', 'apikey', 'cookie', 'csrf', 'session', 'key'],

    'cookies' => [
        // Show cookie values. Off by default: only names and sizes are shown.
        'reveal_values' => false,
    ],

    'storage' => [
        // Cache store for the recorded requests; null is the default store.
        'store' => null,
        'prefix' => 'debugbar',
        'ttl' => 3600,
        'keep' => 50,
    ],

    'console' => [
        'allow_in_production' => false,
        // Empty means any address; otherwise only these client IPs.
        'allowed_ips' => [],
        'timeout' => 15,
        // Runs inside a database transaction that is always rolled back,
        // unless allow_commit is true and the caller asks to keep the changes.
        'rollback' => true,
        'allow_commit' => false,
        // Executions per minute per user.
        'rate_limit' => 30,
        // Log channel for the audit trail; null is the default channel.
        'audit_channel' => null,
        'max_output' => 200000,
    ],
];
