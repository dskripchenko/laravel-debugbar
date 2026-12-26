---
title: Security
locale: en
status: stable
---

# Security

A debug panel exposes things a visitor must never see, and its console runs code. Read this page
before enabling it anywhere that is not your own machine.

## Defaults

- `DEBUGBAR_ENABLED` is `false`.
- Nobody has any ability until you grant it.
- The `console` mode is not available.

## Abilities

Three abilities: `view` (the panel and its data), `console` (run code), `manage` (switch modes).
For each, the first rule that applies decides:

1. the callback set by `Debugbar::authorizeUsing()`;
2. a Gate ability `debugbar.<ability>`, if you defined it;
3. `$user->hasAccess(config('debugbar.permissions.<ability>'))`, if the user has that method.

If none applies, the answer is no. Every guard of `debugbar.guards` (all by default) is tried,
and the first user who passes is the one who acts.

`console` needs the `console` ability, not just `view`. `manage` is separate again so that someone
who may watch cannot widen what is collected.

## Redaction

Values whose key contains a fragment from `debugbar.redact` are replaced with `********`,
at any depth: request headers, query string and input, session data, log context.
Query bindings are masked for any query whose SQL mentions such a key (for example a
`password` column). Cookie values are masked unless `cookies.reveal_values` is true, and a cookie
with a sensitive name stays masked even then. The session id is never shown.

Redaction is a safety net, not a guarantee: a secret under a key that does not match,
or inside a string, is shown. Add your own fragments.

## The console

The console runs arbitrary PHP with the permissions of your application. Treat the `console`
ability like shell access to the server.

Guards, all of which apply together:

- the mode must be available in the config **and** switched on;
- refused when the app environment is `production`, unless `console.allow_in_production`;
- the user needs `console`;
- if `console.allowed_ips` is not empty, the client IP must be in it (behind a proxy, make sure
  Laravel's trusted proxies are configured, or the IP is the proxy's);
- at most `console.rate_limit` runs per minute per user;
- `console.timeout` seconds;
- every run is wrapped in a database transaction that is rolled back. A user can keep the changes
  only if `console.allow_commit` is true **and** the box is ticked;
- every run is logged at `warning` level with the user id, the IP, the code and the outcome to
  `console.audit_channel`. Send that channel somewhere the users of the console cannot edit.

What the rollback does not cover: DDL that commits implicitly (MySQL), files written, mail sent,
jobs dispatched to a queue that is not the database, HTTP calls, cache and Redis writes.

A fatal error (out of memory, a `die`) ends the request without a JSON answer.

## Production

The honest advice is not to install it there. If you must, keep `modes.console.available` false,
grant `view` to a short list, and remember that while `DEBUGBAR_ENABLED` is true every request in
the profiled groups pays for collection even when the visitor sees nothing.

## Reporting a vulnerability

Please write to the author privately (see `composer.json`) instead of opening a public issue.
