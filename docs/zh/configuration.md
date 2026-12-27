---
title: 配置
locale: zh
status: stable
translated_from: ../en/configuration.md
---

# 配置

用 `php artisan vendor:publish --tag=debugbar-config` 发布。文件为 `config/debugbar.php`。

| 键 | 默认值 | 含义 |
|---|---|---|
| `enabled` | `env('DEBUGBAR_ENABLED', false)` | 总开关。关闭表示没有路由、不分析、不注入。 |
| `path` | `_debugbar` | 面板端点的 URL 前缀。其下的请求不会被分析。 |
| `route_middleware` | `['web']` | 端点的中间件。它们需要会话来处理 CSRF 和用户。 |
| `middleware_groups` | `['web', 'api']` | 收集器附加到的中间件组。 |
| `modes.<名称>.available` | 全部 `true`，`console` 为 `false` | 上限。不可用的模式无法开启。 |
| `modes.<名称>.default` | 全部 `true`，`console` 为 `false` | 在保存其他状态之前的状态。 |
| `modes_ttl` | `60` | 已保存的模式在缓存中保留的秒数，使请求不必读取数据表。`0` 表示每次都读取。保存或重置模式会立即清除缓存。 |
| `guards` | `null` | 查找用户的 guard；`null` 表示 `auth.guards` 中的全部。 |
| `permissions.view` / `console` / `manage` | `admin.system.debugbar.view` / `admin.system.debugbar.console` / `admin.settings.debugbar.update` | 用于 `hasAccess()` 的权限字符串。 |
| `queries.slow_ms` | `100` | 达到或超过该耗时的查询会被标记。 |
| `queries.limit` | `500` | 每个请求保留的查询数（计数会继续）。 |
| `queries.bindings` | `true` | 显示绑定参数。 |
| `queries.backtrace` | `true` | 查找每条查询的文件:行号（每条查询略增开销）。 |
| `logs.limit` | `200` | 每个请求保留的日志行数。 |
| `redact` | password, token, secret, authorization, cookie, key... | 键名片段（不区分大小写），其对应的值会被屏蔽。 |
| `cookies.reveal_values` | `false` | 显示 Cookie 值。敏感名称仍会被屏蔽。 |
| `storage.store` | `null` | 存放已记录请求的缓存存储；`null` 为默认存储。 |
| `storage.prefix` | `debugbar` | 缓存键前缀。 |
| `storage.ttl` | `3600` | 记录存活的秒数。 |
| `storage.keep` | `50` | 保留的记录数。 |
| `console.allow_in_production` | `false` | 应用环境为 `production` 时是否允许控制台。 |
| `console.allowed_ips` | `[]` | 允许使用控制台的客户端 IP；为空表示不限制。 |
| `console.timeout` | `15` | 秒（`set_time_limit`）。 |
| `console.rollback` | `true` | 在会被回滚的事务中执行。 |
| `console.allow_commit` | `false` | 允许用户勾选复选框以保留更改。 |
| `console.rate_limit` | `30` | 每位用户每分钟运行次数；`0` 关闭限制。 |
| `console.audit_channel` | `null` | 审计记录的日志通道；`null` 为默认通道。 |
| `console.max_output` | `200000` | 返回的输出与结果的字符数。 |

已记录的请求需要一个在 PHP 进程之间共享的缓存存储（file、Redis、数据库）；`array` 存储会在请求结束时丢弃一切。
