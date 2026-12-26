---
title: Erste Schritte
locale: de
status: stable
translated_from: ../en/getting-started.md
---

# Erste Schritte

`dskripchenko/laravel-debugbar` ist ein Debug-Panel für jede Laravel-Anwendung. Das Admin-Panel
wird nicht benötigt; ist `dskripchenko/laravel-admin` installiert, kommen zusätzlich Rollenrechte
und eine Einstellungsseite hinzu.

## Installation

```bash
composer require --dev dskripchenko/laravel-debugbar
php artisan vendor:publish --tag=debugbar-config
```

Voraussetzungen: PHP 8.2+, Laravel 11, 12 oder 13.

## Einschalten

Nichts läuft, bevor Sie es erlauben. In `.env`:

```
DEBUGBAR_ENABLED=true
```

Das ist der Hauptschalter. Solange er aus ist, registriert das Paket keine Routen, profiliert nichts
und fügt nichts in Seiten ein.

## Festlegen, wer schauen darf

Ab Werk darf **niemand** etwas. Wählen Sie einen Weg, Zugriff zu geben:

```php
// app/Providers/AppServiceProvider.php
use Illuminate\Support\Facades\Gate;

Gate::define('debugbar.view', fn ($user) => $user->isDeveloper());
Gate::define('debugbar.console', fn ($user) => $user->isLead());
Gate::define('debugbar.manage', fn ($user) => $user->isLead());
```

oder einen Callback für alle drei Rechte:

```php
use Dskripchenko\LaravelDebugbar\Debugbar;

app(Debugbar::class)->authorizeUsing(
    fn ($user, string $ability, $request) => $user->is_admin,
);
```

oder, mit dem Admin-Panel, geben Sie den Rollen die Rechte `admin.system.debugbar.view` und
`admin.system.debugbar.console`.

Die Reihenfolge der Prüfungen steht unter [Sicherheit](security.md).

## Erster Blick

Melden Sie sich als Benutzer mit dem Recht `view` an, öffnen Sie eine beliebige HTML-Seite und schauen
Sie an den unteren Rand: eine schmale Leiste mit Status, Zeit, Speicher und Anzahl der SQL-Abfragen.
Ein Klick öffnet das Panel.

JSON und andere Nicht-HTML-Antworten erhalten statt des Widgets einen `X-Debugbar-Id`-Header. Ruft die Seite
sie danach per `fetch` oder `XMLHttpRequest` auf, erscheinen sie in der Request-Liste des Panels.

## Mit laravel-admin

Installieren Sie das Paket neben dem Admin-Panel; das Plugin registriert sich über die Package Discovery.
Es fügt hinzu:

- die Rechte `admin.system.debugbar.view`, `admin.system.debugbar.console`,
  `admin.settings.debugbar.view`, `admin.settings.debugbar.update`;
- die Einstellungsseite «Панель отладки» mit einem Schalter für jeden Modus, den die Konfiguration erlaubt.

Die Admin-SPA wird als HTML-Seite ausgeliefert, daher erscheint das Widget auch dort, und die eigenen
API-Aufrufe des Admin-Panels stehen in der Request-Liste.

## Fehlersuche

- **Keine Leiste.** `DEBUGBAR_ENABLED` ist aus, die Antwort enthält kein `</body>` oder der Benutzer hat kein `view`.
  Prüfen Sie mit `curl -I` auf `X-Debugbar-Id`: Ist der Header da, wird die Seite profiliert und nur das Widget fehlt.
- **403 bei `/_debugbar/state`.** Der Benutzer ist an einem Guard angemeldet, den die Prüfung nicht sieht;
  setzen Sie `debugbar.guards` auf die richtigen Namen.
- **Der Tab «modes» ist schreibgeschützt.** Dem Benutzer fehlt `manage`, oder die Tabelle `admin_settings` existiert nicht.
- **Der Tab «console» fehlt.** Der Modus ist aus oder nicht verfügbar, die Anwendung läuft in production,
  die Client-IP steht nicht auf der Liste oder dem Benutzer fehlt `console`.
