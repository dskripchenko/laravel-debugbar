---
title: Verwendung
locale: de
status: stable
translated_from: ../en/usage.md
---

# Verwendung

## Leiste und Panel

Die Leiste zeigt Status und Methode des Requests, die Gesamtzeit, den Speicherspitzenwert sowie die Zahl der
SQL-Abfragen mit ihrer Gesamtzeit. Ein blaues Abzeichen zählt die AJAX-Requests seit dem letzten Öffnen des Panels.
Ein Klick auf die Leiste öffnet das Panel, ein weiterer Klick (oder ✕) schließt es.

Das Panel hat einen Tab pro Modus. Die Auswahl oben rechts wechselt zwischen den aufgezeichneten Requests
(neueste zuerst); *Clear* vergisst alle.

| Tab | Zeigt |
|---|---|
| request | Status, Methode, URI, Route und Action, Middleware, Gesamt-, Boot- und Verarbeitungszeit, Speicherspitze, Query-String, Eingabe, Request- und Response-Header |
| queries | jede SQL-Abfrage mit Bindings, Zeit, Verbindung und Datei:Zeile des Aufrufers; langsame sind mit `!` markiert, wiederholte zeigen die Anzahl |
| cookies | vom Browser gesendete und von der Antwort gesetzte Cookies mit Größe und Flags; Werte sind maskiert |
| session | Session-Treiber und -Daten |
| environment | PHP, Laravel, Umgebung, Treiber, Speicherlimit, OPcache und alle installierten Pakete mit Version |
| logs | die Log-Zeilen, die während des Requests geschrieben wurden |
| console | Code ausführen (siehe unten) |
| modes | Modi ein- und ausschalten |

Aufgezeichnete Requests liegen im Cache (`debugbar.storage`): die neuesten `keep`, je `ttl` Sekunden.

## Die Konsole

PHP eingeben und **Run** oder Strg/Cmd+Enter drücken:

```php
User::count()
```

```php
$user = User::first(); $user->posts()->count();
```

Ein Ausdruck liefert seinen Wert, dargestellt wie von `dump`. Mehrere Anweisungen liefern den letzten Ausdruck;
mit `return` wird es explizit. Ausgaben von `echo` und `dump` erscheinen über dem Ergebnis. Ausnahmen werden mit
Klasse, Meldung und kurzem Stacktrace gemeldet, statt die Seite abstürzen zu lassen. Die Antwort sagt auch,
ob die Datenbankänderungen zurückgerollt wurden.

Variablen bleiben zwischen Läufen nicht erhalten: Jeder Lauf beginnt sauber.

## Modi umschalten

Öffnen Sie den Tab **modes** (oder die Einstellungsseite «Панель отладки» im Admin-Panel) und haken Sie die
gewünschten Modi an. Die Änderung gilt ab dem nächsten Request. Ein Modus, den die Konfiguration nicht erlaubt,
wird nicht aufgeführt.

In der Konfiguration:

```php
'modes' => [
    'queries' => ['available' => true,  'default' => true],
    'console' => ['available' => false, 'default' => false],
],
```

`available` ist die Obergrenze; `default` gilt, bis jemand einen anderen Zustand speichert. Der tatsächliche Zustand ist
`DEBUGBAR_ENABLED && available && (gespeichert ?? default)`.

## Aussehen und Tastatur

Das Panel übernimmt Farben, Eckenradius und Schriften aus den CSS-Variablen des UI-Systems (`--uid-*`) der Seite, auf der es sitzt, und folgt so dem hellen und dunklen Design der Anwendung und ihrer Akzentfarbe. Auf einer Seite ohne diese Variablen nutzt es eine eigene helle Palette, bei einer Dunkel-Vorgabe des Systems eine dunkle.

- Die Größe ändert sich durch Ziehen der Oberkante (oder mit den Pfeiltasten darauf) und wird gemerkt. Doppelklick auf die Kante oder die Schaltfläche in der Ecke füllt den Bildschirm. `Esc` schließt das Panel.
- Die Tabs zeigen Zähler; ein Punkt markiert langsame oder wiederholte Abfragen und protokollierte Fehler. Das Filterfeld grenzt die Zeilen des offenen Tabs ein, die Abfragen lassen sich nach Dauer sortieren.
- Im Panel getippte Tasten (Konsole, Filter) gehen nicht an die Seite, die eigenen Tastenkürzel der Anwendung greifen beim Tippen also nicht.
- Was in der Konsole getippt wurde und ihre letzte Ausgabe bleiben beim Wechsel der Tabs erhalten.
## Eigene Prüfung

```php
app(Debugbar::class)->authorizeUsing(function ($user, string $ability, Request $request): bool {
    return match ($ability) {
        'view' => $user->hasRole('developer'),
        'console' => $user->hasRole('lead') && $request->ip() === '10.0.0.5',
        'manage' => $user->hasRole('lead'),
    };
});
```

## Endpunkte

Alle liegen unter `debugbar.path` (`/_debugbar`) und der Gruppe `debugbar.route_middleware`.

| Methode und Pfad | Benötigt | Tut |
|---|---|---|
| GET `assets/debugbar.js` | Hauptschalter | liefert das Widget |
| GET `state` | view | Modi und Möglichkeiten des Benutzers |
| GET `requests` | view | die aufgezeichneten Requests |
| GET `requests/{id}` | view | Daten eines Requests |
| DELETE `requests` | view | alles vergessen |
| PUT `modes` | manage | Modi speichern |
| POST `console` | console | Code ausführen |
