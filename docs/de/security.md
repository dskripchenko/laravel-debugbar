---
title: Sicherheit
locale: de
status: stable
translated_from: ../en/security.md
---

# Sicherheit

Ein Debug-Panel zeigt Dinge, die ein Besucher nie sehen darf, und seine Konsole führt Code aus. Lesen Sie diese
Seite, bevor Sie das Panel irgendwo außerhalb Ihres eigenen Rechners einschalten.

## Standardwerte

- `DEBUGBAR_ENABLED` ist `false`.
- Niemand hat ein Recht, bis Sie es vergeben.
- Der Modus `console` ist nicht verfügbar.

## Rechte

Drei Rechte: `view` (Panel und seine Daten), `console` (Code ausführen), `manage` (Modi umschalten).
Für jedes entscheidet die erste zutreffende Regel:

1. der mit `Debugbar::authorizeUsing()` gesetzte Callback;
2. eine Gate-Ability `debugbar.<ability>`, falls Sie sie definiert haben;
3. `$user->hasAccess(config('debugbar.permissions.<ability>'))`, falls der Benutzer diese Methode hat.

Trifft keine zu, lautet die Antwort Nein. Jeder Guard aus `debugbar.guards` (standardmäßig alle) wird versucht,
und der erste Benutzer, der besteht, handelt.

Die Konsole braucht das Recht `console`, `view` allein genügt nicht. `manage` ist wiederum getrennt, damit
jemand, der zuschauen darf, nicht erweitern kann, was gesammelt wird.

## Maskierung

Werte, deren Schlüssel ein Fragment aus `debugbar.redact` enthält, werden auf jeder Ebene durch `********` ersetzt:
Request-Header, Query-String und Eingabe, Session-Daten, Log-Kontext. Query-Bindings werden bei jeder Abfrage maskiert,
deren SQL einen solchen Schlüssel erwähnt (zum Beispiel eine Spalte `password`). Cookie-Werte sind maskiert,
solange `cookies.reveal_values` nicht true ist, und ein Cookie mit sensiblem Namen bleibt auch dann maskiert.
Die Session-ID wird nie angezeigt.

Maskierung ist ein Sicherheitsnetz, keine Garantie: Ein Geheimnis unter einem nicht passenden Schlüssel oder
innerhalb eines Strings wird angezeigt. Ergänzen Sie eigene Fragmente.

## Die Konsole

Die Konsole führt beliebiges PHP mit den Rechten Ihrer Anwendung aus. Behandeln Sie das Recht `console` wie
Shell-Zugriff auf den Server.

Schutzmaßnahmen, die alle zugleich gelten:

- der Modus muss in der Konfiguration verfügbar **und** eingeschaltet sein;
- Ablehnung, wenn die App-Umgebung `production` ist, außer bei `console.allow_in_production`;
- der Benutzer braucht `console`;
- ist `console.allowed_ips` nicht leer, muss die Client-IP darin stehen (hinter einem Proxy die vertrauenswürdigen
  Proxys von Laravel konfigurieren, sonst ist es die IP des Proxys);
- höchstens `console.rate_limit` Läufe pro Minute und Benutzer;
- `console.timeout` Sekunden;
- jeder Lauf steckt in einer Datenbanktransaktion, die zurückgerollt wird. Änderungen behalten kann ein Benutzer nur,
  wenn `console.allow_commit` true ist **und** das Häkchen gesetzt wurde;
- jeder Lauf wird auf Stufe `warning` mit Benutzer-ID, IP, Code und Ergebnis in `console.audit_channel` protokolliert.
  Leiten Sie diesen Kanal dorthin, wo die Konsolen-Benutzer ihn nicht ändern können.

Was das Zurückrollen nicht abdeckt: DDL, das implizit committet (MySQL), geschriebene Dateien, gesendete Mails,
Jobs in einer Queue, die nicht die Datenbank ist, HTTP-Aufrufe sowie Schreibzugriffe auf Cache und Redis.

Ein fataler Fehler (Speicher erschöpft, ein `die`) beendet den Request ohne JSON-Antwort.

## Production

Der ehrliche Rat: dort nicht installieren. Wenn es sein muss, lassen Sie `modes.console.available` auf false,
vergeben Sie `view` an eine kurze Liste und bedenken Sie: Solange `DEBUGBAR_ENABLED` true ist, zahlt jeder Request
der profilierten Gruppen für das Sammeln, auch wenn der Besucher nichts sieht.

## Sicherheitslücke melden

Schreiben Sie dem Autor bitte privat (Adresse in `composer.json`), statt ein öffentliches Issue zu eröffnen.
