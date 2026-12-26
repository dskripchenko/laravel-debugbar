---
title: laravel-debugbar
locale: de
status: stable
translated_from: ../../README.md
---

# dskripchenko/laravel-debugbar

> 🌐 [English](../../README.md) · [Русский](../ru/README.md) · **Deutsch** · [中文](../zh/README.md)

[![tests](https://img.shields.io/github/actions/workflow/status/dskripchenko/laravel-debugbar/ci.yml?branch=main&logo=github&label=tests)](https://github.com/dskripchenko/laravel-debugbar/actions/workflows/ci.yml)
[![packagist](https://img.shields.io/packagist/v/dskripchenko/laravel-debugbar?logo=packagist&logoColor=white&label=packagist)](https://packagist.org/packages/dskripchenko/laravel-debugbar)
[![downloads](https://img.shields.io/packagist/dt/dskripchenko/laravel-debugbar?label=downloads)](https://packagist.org/packages/dskripchenko/laravel-debugbar)
[![license](https://img.shields.io/packagist/l/dskripchenko/laravel-debugbar?label=license)](https://github.com/dskripchenko/laravel-debugbar/blob/main/LICENSE)
[![PHP](https://img.shields.io/packagist/dependency-v/dskripchenko/laravel-debugbar/php?logo=php&logoColor=white&label=PHP&color=777bb4)](https://packagist.org/packages/dskripchenko/laravel-debugbar)
[![Laravel](https://img.shields.io/badge/Laravel-11%20%7C%2012%20%7C%2013-ff2d20?logo=laravel&logoColor=white)](https://laravel.com)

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
