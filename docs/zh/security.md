---
title: 安全
locale: zh
status: stable
translated_from: ../en/security.md
---

# 安全

调试面板会展示访客绝不能看到的内容，它的控制台还会执行代码。在非本机环境启用之前，请先阅读本页。

## 默认值

- `DEBUGBAR_ENABLED` 为 `false`。
- 在你授予之前，任何人都没有任何权限。
- `console` 模式不可用。

## 权限

三种权限：`view`（面板及其数据）、`console`（执行代码）、`manage`（切换模式）。对每一种，第一个适用的规则说了算：

1. 通过 `Debugbar::authorizeUsing()` 设置的回调；
2. 若你定义了 Gate 能力 `debugbar.<权限>`，则用它；
3. 若用户有 `hasAccess` 方法，则用 `$user->hasAccess(config('debugbar.permissions.<权限>'))`。

都不适用时，结果为否。会尝试 `debugbar.guards` 中的每个 guard（默认全部），第一个通过的用户即为执行者。

控制台需要 `console` 权限，仅有 `view` 不够。`manage` 同样单独存在，使得有权查看的人不能扩大收集范围。

## 屏蔽

键名包含 `debugbar.redact` 中某个片段的值，在任何层级都会被替换为 `********`：请求头、查询字符串和输入、
会话数据、日志上下文。只要 SQL 提到这类键（例如 `password` 列），该查询的绑定参数就会被屏蔽。
除非 `cookies.reveal_values` 为 true，Cookie 值都被屏蔽，即便如此，名称敏感的 Cookie 仍会被屏蔽。
会话 ID 永远不会显示。

屏蔽是安全网，不是保证：键名不匹配或藏在字符串里的秘密会被显示。请补充你自己的片段。

## 控制台

控制台以应用的权限执行任意 PHP。请把 `console` 权限当作服务器的 shell 访问权限。

以下保护措施同时生效：

- 该模式必须在配置中可用**并且**已开启；
- 应用环境为 `production` 时拒绝，除非设置了 `console.allow_in_production`；
- 用户需要 `console`；
- 若 `console.allowed_ips` 不为空，客户端 IP 必须在其中（在代理之后请配置 Laravel 的受信任代理，否则看到的是代理的 IP）；
- 每位用户每分钟最多 `console.rate_limit` 次；
- `console.timeout` 秒超时；
- 每次运行都包在会被回滚的数据库事务中。只有当 `console.allow_commit` 为 true **且**勾选了复选框时，用户才能保留更改；
- 每次运行都会以 `warning` 级别记录用户 ID、IP、代码和结果，写入 `console.audit_channel`。请把该通道指向控制台用户无法修改的地方。

回滚不能覆盖的内容：会隐式提交的 DDL（MySQL）、已写入的文件、已发送的邮件、派发到非数据库队列的任务、HTTP 调用，
以及缓存和 Redis 的写入。

致命错误（内存耗尽、`die`）会结束请求，且没有 JSON 响应。

## 生产环境

坦率的建议是不要装在那里。如果必须，保持 `modes.console.available` 为 false，把 `view` 只授予一小撮人，
并记住：只要 `DEBUGBAR_ENABLED` 为 true，被分析的组中的每个请求都要为收集付出代价，即使访客什么也看不到。

## 报告漏洞

请私下联系作者（地址见 `composer.json`），不要公开提交 issue。
