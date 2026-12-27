---
title: Konfiguration
locale: de
status: stable
translated_from: ../en/configuration.md
---

# Konfiguration

Veröffentlichen mit `php artisan vendor:publish --tag=debugbar-config`. Die Datei ist `config/debugbar.php`.

| Schlüssel | Standard | Bedeutung |
|---|---|---|
| `enabled` | `env('DEBUGBAR_ENABLED', false)` | Hauptschalter. Aus heißt: keine Routen, kein Profiling, keine Einfügung. |
| `path` | `_debugbar` | URL-Präfix der Panel-Endpunkte. Requests darunter werden nie profiliert. |
| `route_middleware` | `['web']` | Middleware der Endpunkte. Sie brauchen die Session für CSRF und den Benutzer. |
| `middleware_groups` | `['web', 'api']` | Gruppen, an die der Collector angehängt wird. |
| `modes.<name>.available` | alle `true`, `console` `false` | Die Obergrenze. Ein nicht verfügbarer Modus lässt sich nicht einschalten. |
| `modes.<name>.default` | alle `true`, `console` `false` | Zustand, bis ein anderer gespeichert wird. |
| `modes_ttl` | `60` | Sekunden, die gespeicherte Modi im Cache liegen, damit eine Anfrage die Tabelle nicht liest. `0` liest sie jedes Mal. Speichern und Zurücksetzen der Modi leert den Cache sofort. |
| `guards` | `null` | Guards, in denen der Benutzer gesucht wird; `null` heißt alle aus `auth.guards`. |
| `permissions.view` / `console` / `manage` | `admin.system.debugbar.view` / `admin.system.debugbar.console` / `admin.settings.debugbar.update` | Rechte-Strings für `hasAccess()`. |
| `queries.slow_ms` | `100` | Eine Abfrage mit dieser Dauer oder länger wird markiert. |
| `queries.limit` | `500` | Pro Request gespeicherte Abfragen (der Zähler zählt weiter). |
| `queries.bindings` | `true` | Bindings anzeigen. |
| `queries.backtrace` | `true` | Datei:Zeile jeder Abfrage ermitteln (etwas Mehraufwand pro Abfrage). |
| `logs.limit` | `200` | Pro Request gespeicherte Log-Zeilen. |
| `redact` | password, token, secret, authorization, cookie, key... | Schlüsselfragmente (ohne Beachtung der Groß-/Kleinschreibung), deren Werte maskiert werden. |
| `cookies.reveal_values` | `false` | Cookie-Werte anzeigen. Sensible Namen bleiben maskiert. |
| `storage.store` | `null` | Cache-Store für aufgezeichnete Requests; `null` ist der Standard-Store. |
| `storage.prefix` | `debugbar` | Präfix der Cache-Schlüssel. |
| `storage.ttl` | `3600` | Sekunden, die ein Eintrag lebt. |
| `storage.keep` | `50` | Anzahl gespeicherter Einträge. |
| `console.allow_in_production` | `false` | Konsole erlauben, wenn die App-Umgebung `production` ist. |
| `console.allowed_ips` | `[]` | Client-IPs, die die Konsole nutzen dürfen; leer heißt beliebige. |
| `console.timeout` | `15` | Sekunden (`set_time_limit`). |
| `console.rollback` | `true` | In einer Transaktion ausführen, die zurückgerollt wird. |
| `console.allow_commit` | `false` | Dem Benutzer erlauben, Änderungen per Häkchen zu behalten. |
| `console.rate_limit` | `30` | Läufe pro Minute und Benutzer; `0` schaltet das Limit ab. |
| `console.audit_channel` | `null` | Log-Kanal für den Audit-Trail; `null` ist der Standardkanal. |
| `console.max_output` | `200000` | Zeichen von Ausgabe und Ergebnis, die zurückgegeben werden. |

Für aufgezeichnete Requests brauchen Sie einen Cache-Store, den Ihre PHP-Prozesse teilen (File, Redis,
Datenbank); der `array`-Store vergisst alles, wenn der Request endet.
