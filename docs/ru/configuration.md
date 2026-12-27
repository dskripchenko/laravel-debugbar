---
title: Конфигурация
locale: ru
status: stable
translated_from: ../en/configuration.md
---

# Конфигурация

Опубликуйте командой `php artisan vendor:publish --tag=debugbar-config`. Файл — `config/debugbar.php`.

| Ключ | По умолчанию | Смысл |
|---|---|---|
| `enabled` | `env('DEBUGBAR_ENABLED', false)` | Главный выключатель. Выключен: нет маршрутов, профилирования и вставки. |
| `path` | `_debugbar` | Префикс URL эндпоинтов панели. Запросы под ним не профилируются. |
| `route_middleware` | `['web']` | Middleware эндпоинтов. Им нужна сессия для CSRF и пользователя. |
| `middleware_groups` | `['web', 'api']` | Группы, в которые добавляется сборщик. |
| `modes.<имя>.available` | все `true`, `console` `false` | Потолок. Недоступный режим включить нельзя. |
| `modes.<имя>.default` | все `true`, `console` `false` | Состояние, пока не сохранено другое. |
| `modes_ttl` | `60` | Секунды, которые сохранённые режимы лежат в кеше, чтобы запрос не читал таблицу. `0` читает её каждый раз. Сохранение и сброс режимов сразу очищают кеш. |
| `guards` | `null` | Guard'ы, где искать пользователя; `null` — все из `auth.guards`. |
| `permissions.view` / `console` / `manage` | `admin.system.debugbar.view` / `admin.system.debugbar.console` / `admin.settings.debugbar.update` | Строки прав для `hasAccess()`. |
| `queries.slow_ms` | `100` | Запрос не быстрее этого помечается как медленный. |
| `queries.limit` | `500` | Сколько запросов хранить за один запрос (счётчик продолжает считать). |
| `queries.bindings` | `true` | Показывать параметры. |
| `queries.backtrace` | `true` | Находить файл:строку каждого запроса (чуть больше работы на запрос). |
| `logs.limit` | `200` | Сколько строк лога хранить за запрос. |
| `redact` | password, token, secret, authorization, cookie, key... | Фрагменты ключей (без учёта регистра), значения которых маскируются. |
| `cookies.reveal_values` | `false` | Показывать значения кук. Чувствительные имена остаются скрытыми. |
| `storage.store` | `null` | Хранилище кеша для записанных запросов; `null` — хранилище по умолчанию. |
| `storage.prefix` | `debugbar` | Префикс ключей кеша. |
| `storage.ttl` | `3600` | Сколько секунд живёт запись. |
| `storage.keep` | `50` | Сколько записей хранить. |
| `console.allow_in_production` | `false` | Разрешить консоль, когда окружение приложения `production`. |
| `console.allowed_ips` | `[]` | IP клиентов, которым можно консоль; пусто — любые. |
| `console.timeout` | `15` | Секунды (`set_time_limit`). |
| `console.rollback` | `true` | Выполнять в транзакции, которая откатывается. |
| `console.allow_commit` | `false` | Позволить сохранить изменения, отметив флажок. |
| `console.rate_limit` | `30` | Запусков в минуту на пользователя; `0` отключает лимит. |
| `console.audit_channel` | `null` | Канал лога для аудита; `null` — канал по умолчанию. |
| `console.max_output` | `200000` | Сколько символов вывода и результата возвращать. |

Для записанных запросов нужно хранилище кеша, общее для ваших PHP-процессов (file, Redis, база);
хранилище `array` забывает всё, когда запрос заканчивается.
