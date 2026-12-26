---
title: laravel-debugbar
locale: ru
status: stable
translated_from: ../../README.md
---

# dskripchenko/laravel-debugbar

> 🌐 [English](../../README.md) · **Русский** · [Deutsch](../de/README.md) · [中文](../zh/README.md)

[![tests](https://img.shields.io/github/actions/workflow/status/dskripchenko/laravel-debugbar/ci.yml?branch=main&logo=github&label=tests)](https://github.com/dskripchenko/laravel-debugbar/actions/workflows/ci.yml)
[![packagist](https://img.shields.io/packagist/v/dskripchenko/laravel-debugbar?logo=packagist&logoColor=white&label=packagist)](https://packagist.org/packages/dskripchenko/laravel-debugbar)
[![downloads](https://img.shields.io/packagist/dt/dskripchenko/laravel-debugbar?label=downloads)](https://packagist.org/packages/dskripchenko/laravel-debugbar)
[![license](https://img.shields.io/packagist/l/dskripchenko/laravel-debugbar?label=license)](https://github.com/dskripchenko/laravel-debugbar/blob/main/LICENSE)
[![PHP](https://img.shields.io/packagist/dependency-v/dskripchenko/laravel-debugbar/php?logo=php&logoColor=white&label=PHP&color=777bb4)](https://packagist.org/packages/dskripchenko/laravel-debugbar)
[![Laravel](https://img.shields.io/badge/Laravel-11%20%7C%2012%20%7C%2013-ff2d20?logo=laravel&logoColor=white)](https://laravel.com)

Панель отладки для Laravel с учётом ролей. Показывает SQL-запросы, метрики запроса
(статус, время, память, маршрут, заголовки), куки, сессию, окружение и версии пакетов,
строки лога запроса и защищённую консоль, которая выполняет код как `tinker`.

Панель живёт на странице плавающим виджетом с абсолютным позиционированием, поэтому
работает в любом месте приложения, а не только в админке. Все режимы включаются
конфигом; если установлен [`dskripchenko/laravel-admin`](https://github.com/dskripchenko/laravel-admin),
у режимов появляется страница настроек и права ролей.

## Установка

```bash
composer require --dev dskripchenko/laravel-debugbar
php artisan vendor:publish --tag=debugbar-config
```

По умолчанию всё выключено. В `.env` задайте `DEBUGBAR_ENABLED=true` и определите, кто может смотреть.

## Документация

- [Быстрый старт](getting-started.md)
- [Использование](usage.md)
- [Конфигурация](configuration.md)
- [Безопасность](security.md)

## Лицензия

[MIT](../../LICENSE) © Denis Skripchenko
