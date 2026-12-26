# dskripchenko/laravel-debugbar

> 🌐 **English** · [Русский](docs/ru/README.md) · [Deutsch](docs/de/README.md) · [中文](docs/zh/README.md)

[![tests](https://img.shields.io/github/actions/workflow/status/dskripchenko/laravel-debugbar/ci.yml?branch=main&logo=github&label=tests)](https://github.com/dskripchenko/laravel-debugbar/actions/workflows/ci.yml)
[![packagist](https://img.shields.io/packagist/v/dskripchenko/laravel-debugbar?logo=packagist&logoColor=white&label=packagist)](https://packagist.org/packages/dskripchenko/laravel-debugbar)
[![downloads](https://img.shields.io/packagist/dt/dskripchenko/laravel-debugbar?label=downloads)](https://packagist.org/packages/dskripchenko/laravel-debugbar)
[![license](https://img.shields.io/packagist/l/dskripchenko/laravel-debugbar?label=license)](https://github.com/dskripchenko/laravel-debugbar/blob/main/LICENSE)
[![PHP](https://img.shields.io/packagist/dependency-v/dskripchenko/laravel-debugbar/php?logo=php&logoColor=white&label=PHP&color=777bb4)](https://packagist.org/packages/dskripchenko/laravel-debugbar)
[![Laravel](https://img.shields.io/badge/Laravel-11%20%7C%2012%20%7C%2013-ff2d20?logo=laravel&logoColor=white)](https://laravel.com)

A role-aware debug panel for Laravel. It shows the SQL queries, the request metrics
(status, timing, memory, route, headers), cookies, session, environment and
package versions, the request's log lines, and a guarded console that runs
code the way `tinker` does.

It lives in the page as a floating widget with absolute positioning, so it works
anywhere in the app, not only in the admin. Every mode is switched by config; with
[`dskripchenko/laravel-admin`](https://github.com/dskripchenko/laravel-admin) installed the modes
also get a settings page and role permissions.

## Install

```bash
composer require --dev dskripchenko/laravel-debugbar
php artisan vendor:publish --tag=debugbar-config
```

Nothing is on by default. In `.env`:

```
DEBUGBAR_ENABLED=true
```

and decide who may look (see below). A request profiled by the panel gets an
`X-Debugbar-Id` header; an HTML page also gets the widget script before `</body>`.
The widget picks up the AJAX requests the page makes after that.

## Who sees what

Three abilities: `view` (the panel), `console` (run code), `manage` (switch modes).
Nobody has them until one of these says yes, checked in this order:

1. `Debugbar::authorizeUsing(fn ($user, string $ability, Request $request): bool => ...)`
2. a Gate ability named `debugbar.view`, `debugbar.console`, `debugbar.manage`
3. `$user->hasAccess('<permission>')` with the permission from `debugbar.permissions`
   (the admin's users have it; the defaults are `admin.system.debugbar.view`,
   `admin.system.debugbar.console`, `admin.settings.debugbar.update`)

```php
Gate::define('debugbar.view', fn ($user) => $user->isDeveloper());
Gate::define('debugbar.console', fn ($user) => $user->isLead());
```

All guards are tried (`debugbar.guards` narrows them). A visitor without `view` gets
no header, no script, and the endpoints answer 403.

## Modes

`debugbar.modes` lists `panel`, `request`, `queries`, `cookies`, `session`, `environment`,
`logs` and `console`. Each has `available` (the ceiling the config sets) and `default`.
A mode that is not available cannot be switched on from anywhere. Overrides are stored in
the `admin_settings` table (group `debugbar`); they are written from the widget's
*modes* tab or the admin's "Панель отладки" settings page, both for users with `manage`.
Without that table the modes are config-only.

## The console

The console runs arbitrary PHP in your application, so it is the most guarded part:

- `console` is not available by default, and refused in production unless
  `console.allow_in_production` is true;
- it needs its own `console` ability on top of `view`;
- optional client IP allow list (`console.allowed_ips`), rate limit per user, timeout;
- the run sits in a database transaction that is **always rolled back**, unless
  `console.allow_commit` is true and the caller ticks "keep database changes"
  (note that MySQL commits DDL on its own; mail, queues and HTTP calls are not undone);
- every execution is written to the log (`console.audit_channel`) with the user, IP and the code.

An expression returns its value; statements return their last expression, like tinker.

## What is hidden

Values of keys that match `debugbar.redact` (password, token, secret, authorization,
cookie, key...) are masked everywhere: headers, input, session, log context, query
bindings of queries that mention them. Cookie values are masked unless
`cookies.reveal_values` is true, and sensitive names stay masked even then.

## Cost

While `DEBUGBAR_ENABLED` is true, every request in the configured middleware
groups (`web`, `api`) is profiled, whoever sends it; the data is thrown away for visitors
who may not view it. Keep the switch off where you do not need the panel.

## Documentation

- [Getting started](docs/en/getting-started.md)
- [Usage](docs/en/usage.md)
- [Configuration](docs/en/configuration.md)
- [Security](docs/en/security.md)

## Development

```bash
composer install
vendor/bin/phpunit
vendor/bin/pint --test
vendor/bin/phpstan analyse
php vendor/bin/testbench serve    # a demo page with the widget
```

The widget is a single dependency-free file, `resources/dist/debugbar.js`, served by the package.

MIT.
