---
title: Usage
locale: en
status: stable
---

# Usage

## The bar and the panel

The bar shows the status and method of the request, its total time, the peak memory and
the SQL count with their total time. A blue badge counts the AJAX requests made since you
last opened the panel. Click the bar to open the panel, click it again (or ✕) to close it.

The panel has a tab per mode. The selector at the top right switches between the recorded
requests (the newest first); *Clear* forgets them all.

| Tab | Shows |
|---|---|
| request | status, method, URI, route and action, middleware, total / boot / handling time, peak memory, query string, input, request and response headers |
| queries | every SQL query with its bindings, time, connection and the file:line that issued it; slow ones are marked `!`, repeated ones show how many times |
| cookies | cookies the browser sent and cookies the response sets, with size and flags; values are masked |
| session | the session driver and data |
| environment | PHP, Laravel, environment, drivers, memory limit, OPcache, and every installed package with its version |
| logs | the log lines written while the request ran |
| console | run code (see below) |
| modes | switch the modes on and off |

Recorded requests live in the cache (`debugbar.storage`): the newest `keep` of them,
each for `ttl` seconds.

## The console

Type PHP and press **Run** or Ctrl/Cmd+Enter:

```php
User::count()
```

```php
$user = User::first(); $user->posts()->count();
```

An expression returns its value, which is shown the way `dump` shows it. Several statements
return the last expression; use `return` to be explicit. `echo` and `dump` output appears above the result.
Exceptions are reported with class, message and a short trace instead of failing the page.
The result also tells you whether the database changes were rolled back.

Variables do not persist between runs: every run starts clean.

## Switching modes

Open the **modes** tab (or the admin's settings page "Панель отладки") and tick the modes you want.
The change applies from the next request. A mode the config does not make available is not listed.

In the config:

```php
'modes' => [
    'queries' => ['available' => true,  'default' => true],
    'console' => ['available' => false, 'default' => false],
],
```

`available` is the ceiling; `default` applies until someone saves a different state.
The effective state is `DEBUGBAR_ENABLED && available && (saved ?? default)`.

## Look and keyboard

The panel takes its colours, corner radius and fonts from the UI system's CSS variables (`--uid-*`) of the page it sits in, so it follows the application's light and dark theme and its accent colour. On a page without those variables it uses its own light palette, or a dark one when the system asks for dark.

- The panel is resized by dragging its top edge (or with the arrow keys on it) and remembers the height. Double-click the edge, or use the button in the corner, to fill the screen. `Esc` closes it.
- The tabs show counts; a dot marks slow or repeated queries and logged errors. The filter field narrows the rows of the open tab, and the queries can be put in the order of the slowest first.
- Keys typed in the panel (the console, the filter) are not passed to the page, so the application's own shortcuts do not fire while you type.
- What was typed in the console and its last output stay when you switch tabs.
## Your own check

```php
app(Debugbar::class)->authorizeUsing(function ($user, string $ability, Request $request): bool {
    return match ($ability) {
        'view' => $user->hasRole('developer'),
        'console' => $user->hasRole('lead') && $request->ip() === '10.0.0.5',
        'manage' => $user->hasRole('lead'),
    };
});
```

## Endpoints

All live under `debugbar.path` (`/_debugbar`) and the `debugbar.route_middleware` group.

| Method and path | Needs | Does |
|---|---|---|
| GET `assets/debugbar.js` | master switch | the widget |
| GET `state` | view | modes and what the user can do |
| GET `requests` | view | the recorded requests |
| GET `requests/{id}` | view | one request's data |
| DELETE `requests` | view | forget all |
| PUT `modes` | manage | save the modes |
| POST `console` | console | run code |
