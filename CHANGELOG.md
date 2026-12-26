# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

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
