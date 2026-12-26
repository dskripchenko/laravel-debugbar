---
title: Быстрый старт
locale: ru
status: stable
translated_from: ../en/getting-started.md
---

# Быстрый старт

`dskripchenko/laravel-debugbar` — панель отладки для любого приложения на Laravel. Админка ей
не нужна; если установлен `dskripchenko/laravel-admin`, пакет добавляет ещё права ролей и
страницу настроек.

## Установка

```bash
composer require --dev dskripchenko/laravel-debugbar
php artisan vendor:publish --tag=debugbar-config
```

Требования: PHP 8.2+, Laravel 11, 12 или 13.

## Включение

Пока вы не скажете, ничего не работает. В `.env`:

```
DEBUGBAR_ENABLED=true
```

Это главный выключатель. Пока он выключен, пакет не регистрирует маршруты, ничего не профилирует
и ничего не вставляет в страницы.

## Кто может смотреть

Из коробки не может **никто**. Выберите один из способов дать доступ:

```php
// app/Providers/AppServiceProvider.php
use Illuminate\Support\Facades\Gate;

Gate::define('debugbar.view', fn ($user) => $user->isDeveloper());
Gate::define('debugbar.console', fn ($user) => $user->isLead());
Gate::define('debugbar.manage', fn ($user) => $user->isLead());
```

или один callback на все три права:

```php
use Dskripchenko\LaravelDebugbar\Debugbar;

app(Debugbar::class)->authorizeUsing(
    fn ($user, string $ability, $request) => $user->is_admin,
);
```

или, при наличии админки, выдайте ролям права `admin.system.debugbar.view` и
`admin.system.debugbar.console`.

Порядок проверок описан в разделе [Безопасность](security.md).

## Первый взгляд

Войдите пользователем с правом `view`, откройте любую HTML-страницу и посмотрите на нижний край:
тонкая полоса со статусом, временем, памятью и числом SQL-запросов. Нажмите на неё, и панель откроется.

Ответы JSON и другие не-HTML получают заголовок `X-Debugbar-Id` вместо виджета. Если страница
потом вызывает их через `fetch` или `XMLHttpRequest`, они появляются в списке запросов панели.

## С laravel-admin

Установите пакет рядом с админкой, и плагин зарегистрируется через автообнаружение пакетов. Он добавляет:

- права `admin.system.debugbar.view`, `admin.system.debugbar.console`,
  `admin.settings.debugbar.view`, `admin.settings.debugbar.update`;
- страницу настроек «Панель отладки» с переключателем для каждого режима, который разрешает конфиг.

SPA админки отдаётся как HTML-страница, поэтому виджет есть и в ней, а собственные API-вызовы
админки видны в списке запросов.

## Если не работает

- **Нет полосы.** `DEBUGBAR_ENABLED` выключен, в ответе нет `</body>` или у пользователя нет `view`.
  Проверьте через `curl -I` наличие `X-Debugbar-Id`: если заголовок есть, страница профилируется,
  а не хватает только виджета.
- **403 на `/_debugbar/state`.** Пользователь вошёл через guard, которого проверка не видит;
  укажите правильные имена в `debugbar.guards`.
- **Вкладка modes только для чтения.** У пользователя нет `manage` или нет таблицы `admin_settings`.
- **Нет вкладки console.** Режим выключен или недоступен, приложение в production, IP клиента не в
  списке или у пользователя нет `console`.
