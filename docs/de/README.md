---
title: laravel-debugbar
locale: de
status: stable
translated_from: ../../README.md
---

# dskripchenko/laravel-debugbar

> 🌐 [English](../../README.md) · [Русский](../ru/README.md) · **Deutsch** · [中文](../zh/README.md)

Ein rollenbasiertes Debug-Panel für Laravel. Es zeigt SQL-Abfragen, Request-Metriken
(Status, Zeit, Speicher, Route, Header), Cookies, Session, Umgebung und Paketversionen,
die Log-Zeilen des Requests und eine abgesicherte Konsole, die Code wie `tinker` ausführt.

Das Panel lebt als schwebendes Widget mit absoluter Positionierung auf der Seite und
funktioniert deshalb überall in der Anwendung, nicht nur im Admin-Bereich. Alle Modi werden
über die Konfiguration gesteuert; ist [`dskripchenko/laravel-admin`](https://github.com/dskripchenko/laravel-admin)
installiert, gibt es für die Modi zusätzlich eine Einstellungsseite und Rollenrechte.

## Installation

```bash
composer require --dev dskripchenko/laravel-debugbar
php artisan vendor:publish --tag=debugbar-config
```

Standardmäßig ist alles ausgeschaltet. Setzen Sie in `.env` `DEBUGBAR_ENABLED=true` und legen Sie fest, wer das Panel sehen darf.

## Dokumentation

- [Erste Schritte](getting-started.md)
- [Verwendung](usage.md)
- [Konfiguration](configuration.md)
- [Sicherheit](security.md)

## Lizenz

[MIT](../../LICENSE) © Denis Skripchenko
