# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- First version: floating widget, collectors (request, queries, cookies, session,
  environment, logs), a request store, per-ability access (callback, Gate,
  `hasAccess`), config-set and admin-switched modes, and a guarded tinker-like
  console (disabled by default, refused in production, rolled-back transaction,
  audit log, rate limit, IP allow list).
- Optional integration with `dskripchenko/laravel-admin`: permissions and a
  settings page for the modes.
