---
title: Configuration
locale: en
status: stable
---

# Configuration

Publish with `php artisan vendor:publish --tag=debugbar-config`. The file is `config/debugbar.php`.

| Key | Default | Meaning |
|---|---|---|
| `enabled` | `env('DEBUGBAR_ENABLED', false)` | Master switch. Off means no routes, no profiling, no injection. |
| `path` | `_debugbar` | URL prefix of the panel's endpoints. Requests under it are never profiled. |
| `route_middleware` | `['web']` | Middleware of the endpoints. They need the session for CSRF and the user. |
| `middleware_groups` | `['web', 'api']` | Groups the collector is appended to, including groups other providers define themselves. |
| `modes.<name>.available` | all `true`, `console` `false` | The ceiling. A mode that is not available cannot be switched on. |
| `modes.<name>.default` | all `true`, `console` `false` | State until a different one is saved. |
| `modes_ttl` | `60` | Seconds the saved modes are kept in the cache, so a request does not read the table. `0` reads it every time. Saving or resetting the modes clears the cache at once. |
| `guards` | `null` | Guards to look for the user in; `null` means all of `auth.guards`. |
| `permissions.view` / `console` / `manage` | `admin.system.debugbar.view` / `admin.system.debugbar.console` / `admin.settings.debugbar.update` | Permission strings for `hasAccess()`. |
| `queries.slow_ms` | `100` | A query this slow or slower is marked. |
| `queries.limit` | `500` | Queries kept per request (the count keeps going). |
| `queries.bindings` | `true` | Show the bindings. |
| `queries.backtrace` | `true` | Find the file:line of each query (a little extra work per query). |
| `logs.limit` | `200` | Log lines kept per request. |
| `redact` | password, token, secret, authorization, cookie, key... | Case-insensitive key fragments whose values are masked. |
| `cookies.reveal_values` | `false` | Show cookie values. Sensitive names stay masked. |
| `storage.store` | `null` | Cache store for recorded requests; `null` is the default store. |
| `storage.prefix` | `debugbar` | Cache key prefix. |
| `storage.ttl` | `3600` | Seconds a record lives. |
| `storage.keep` | `50` | Records kept. |
| `console.allow_in_production` | `false` | Allow the console when the app environment is `production`. |
| `console.allowed_ips` | `[]` | Client IPs allowed to use the console; empty means any. |
| `console.timeout` | `15` | Seconds (`set_time_limit`). |
| `console.rollback` | `true` | Run inside a transaction that is rolled back. |
| `console.allow_commit` | `false` | Let a user keep the changes by ticking the box. |
| `console.rate_limit` | `30` | Runs per minute per user; `0` turns the limit off. |
| `console.audit_channel` | `null` | Log channel for the audit trail; `null` is the default channel. |
| `console.max_output` | `200000` | Characters of output and result returned. |

The recorded requests need a cache store shared between your PHP processes (file, Redis,
database); the `array` store forgets everything when the request ends.
