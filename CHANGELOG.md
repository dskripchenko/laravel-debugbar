# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.1] — 2026-12-27

### Fixed

- The modes saved in the `admin_settings` table were read on every request, including pages that never show the panel (the application shell, guests): a table check and a query, and a database connection opened just for that. They are now cached for `modes_ttl` seconds (default 60, `0` reads every time) and the cache is cleared when the modes are saved or reset. If the cache is down, the table is read as before.

## [1.1.0] — 2026-12-27

### Changed

- The panel was redrawn to look like the application it sits in: colours, corner radius and fonts come from the UI system's `--uid-*` variables, so it follows the light and dark theme and the accent colour, with its own light palette (dark when the system asks for it) on pages without them.
- The request view shows the status, the total, boot and handling times and the memory as cards with a timeline; the queries are rows with highlighted SQL, the bindings, the caller, a bar of the time and marks for slow and repeated statements; the modes are switches.
- Tabs show counts and a dot for slow or repeated queries and logged errors; the open tab can be filtered, and the queries sorted by the slowest first.
- The panel can be resized by dragging its top edge (the height is remembered) or filled over the whole screen, and it closes with `Esc`. It is laid out for narrow screens.
- Tabs, buttons and switches are real controls with roles, labels and a visible focus.
- What was typed in the console and its last output stay when the tab is switched.
- An empty section, a failed load and a slow load now have their own states instead of a bare line of text.

### Fixed

- Keys typed in the panel (the console, the filter) were seen by the page's own keyboard shortcuts, as the shadow root shows them as coming from the panel's host element: pressing `c` in the console opened the application's "new task" dialog. The panel now keeps its key events to itself.

### Added

- A design workbench (`design/`, not shipped): a stand-in page with fixtures for every state of the panel, in a light and a dark theme, for a narrow screen and without the UI system's variables.
## [1.0.2] — 2026-12-26

### Fixed

- The console set the PHP time limit for its run and left it set, so in a process that serves more
  than one request (a test suite, a worker) the next requests were cut off by the console's limit.
  The previous limit is now put back after every run.

## [1.0.1] — 2026-12-26

### Fixed

- A middleware group that another provider defines in its own `boot()` (laravel-api's
  `api-middleware-group`) replaced the collector the package had added to it, so those requests
  were never profiled. The collector is now added after every provider has booted.

## [1.0.0] — 2026-12-26

### Added

- Documentation in English, Russian, German and Chinese: getting started, usage,
  configuration and security, with a test that every locale has every page, that
  relative links resolve and that every config key and mode is documented.
- CI (PHP 8.2-8.5 against Laravel 11-13, pint, phpstan, phpunit, widget syntax check,
  `composer validate`) and a release workflow that publishes the GitHub release from
  this file.
- First version: floating widget, collectors (request, queries, cookies, session,
  environment, logs), a request store, per-ability access (callback, Gate,
  `hasAccess`), config-set and admin-switched modes, and a guarded tinker-like
  console (disabled by default, refused in production, rolled-back transaction,
  audit log, rate limit, IP allow list).
- Optional integration with `dskripchenko/laravel-admin`: permissions and a
  settings page for the modes.
