---
title: laravel-debugbar
locale: ru
status: stable
translated_from: ../../README.md
---

# dskripchenko/laravel-debugbar

> 🌐 [English](../../README.md) · **Русский** · [Deutsch](../de/README.md) · [中文](../zh/README.md)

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
