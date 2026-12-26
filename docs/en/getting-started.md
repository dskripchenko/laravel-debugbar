---
title: Getting Started
locale: en
status: stable
---

# Getting Started

`dskripchenko/laravel-debugbar` is a debug panel for any Laravel application. It does
not need the admin panel; if `dskripchenko/laravel-admin` is installed it also adds
role permissions and a settings page.

## Install

```bash
composer require --dev dskripchenko/laravel-debugbar
php artisan vendor:publish --tag=debugbar-config
```

Requirements: PHP 8.2+, Laravel 11, 12 or 13.

## Switch it on

Nothing runs until you say so. In `.env`:

```
DEBUGBAR_ENABLED=true
```

This is the master switch. While it is false the package registers no routes,
profiles nothing and injects nothing.

## Decide who may look

Out of the box **nobody** may. Pick one way to grant it:

```php
// app/Providers/AppServiceProvider.php
use Illuminate\Support\Facades\Gate;

Gate::define('debugbar.view', fn ($user) => $user->isDeveloper());
Gate::define('debugbar.console', fn ($user) => $user->isLead());
Gate::define('debugbar.manage', fn ($user) => $user->isLead());
```

or one callback for all three abilities:

```php
use Dskripchenko\LaravelDebugbar\Debugbar;

app(Debugbar::class)->authorizeUsing(
    fn ($user, string $ability, $request) => $user->is_admin,
);
```

or, with the admin panel, give the roles the permissions
`admin.system.debugbar.view` and `admin.system.debugbar.console`.

See [Security](security.md) for the order the checks run in.

## First look

Sign in as a user who has `view`, open any HTML page and look at the bottom edge:
a thin bar with the status, the time, the memory and the number of SQL queries.
Click it to open the panel.

JSON and other non-HTML responses get an `X-Debugbar-Id` header instead of the widget.
If the page then calls them with `fetch` or `XMLHttpRequest`, they show up in the
panel's request list.

## With laravel-admin

Install the package next to the admin and the plugin registers itself through package
discovery. It adds:

- the permissions `admin.system.debugbar.view`, `admin.system.debugbar.console`,
  `admin.settings.debugbar.view`, `admin.settings.debugbar.update`;
- the settings page "Панель отладки" with a switch for every mode the config makes available.

The admin SPA is served as an HTML page, so the widget appears there too, and the
admin's own API calls are listed in the panel.

## Troubleshooting

- **No bar.** `DEBUGBAR_ENABLED` is false, the response has no `</body>`, or the user has no `view`.
  Check `curl -I` for `X-Debugbar-Id`: with the header the page is profiled and only the
  widget is missing.
- **403 from `/_debugbar/state`.** The user is signed in on a guard the check does not see;
  set `debugbar.guards` to the right guard names.
- **The modes tab is read-only.** The user has no `manage`, or the `admin_settings` table does not exist.
- **The console tab is missing.** The mode is off or not available, the app runs in production,
  the client IP is not on the list, or the user has no `console`.
