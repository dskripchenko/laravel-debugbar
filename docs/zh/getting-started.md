---
title: 快速开始
locale: zh
status: stable
translated_from: ../en/getting-started.md
---

# 快速开始

`dskripchenko/laravel-debugbar` 是适用于任何 Laravel 应用的调试面板。它不需要管理后台；
如果安装了 `dskripchenko/laravel-admin`，它还会增加角色权限和一个设置页面。

## 安装

```bash
composer require --dev dskripchenko/laravel-debugbar
php artisan vendor:publish --tag=debugbar-config
```

要求：PHP 8.2+，Laravel 11、12 或 13。

## 启用

在你明确启用之前，什么都不会运行。在 `.env` 中：

```
DEBUGBAR_ENABLED=true
```

这是总开关。关闭时，该包不会注册路由、不做任何分析，也不会向页面注入任何内容。

## 决定谁可以查看

默认情况下**任何人**都不可以。选择一种方式授予权限：

```php
// app/Providers/AppServiceProvider.php
use Illuminate\Support\Facades\Gate;

Gate::define('debugbar.view', fn ($user) => $user->isDeveloper());
Gate::define('debugbar.console', fn ($user) => $user->isLead());
Gate::define('debugbar.manage', fn ($user) => $user->isLead());
```

或者用一个回调处理全部三种权限：

```php
use Dskripchenko\LaravelDebugbar\Debugbar;

app(Debugbar::class)->authorizeUsing(
    fn ($user, string $ability, $request) => $user->is_admin,
);
```

或者，在使用管理后台时，给角色授予权限 `admin.system.debugbar.view` 和 `admin.system.debugbar.console`。

检查的顺序见[安全](security.md)。

## 初次查看

以拥有 `view` 权限的用户登录，打开任意 HTML 页面，看页面底部：一条细栏，显示状态、耗时、内存和 SQL 查询数量。
点击它即可展开面板。

JSON 等非 HTML 响应不会得到小部件，而是得到 `X-Debugbar-Id` 响应头。如果页面之后用 `fetch` 或
`XMLHttpRequest` 调用它们，它们会出现在面板的请求列表中。

## 与 laravel-admin 配合

把该包与管理后台装在一起，插件会通过包自动发现完成注册。它会添加：

- 权限 `admin.system.debugbar.view`、`admin.system.debugbar.console`、
  `admin.settings.debugbar.view`、`admin.settings.debugbar.update`；
- 设置页面“Панель отладки”，为配置允许的每个模式提供一个开关。

管理后台的 SPA 以 HTML 页面形式提供，所以小部件在其中也会出现，管理后台自己的 API 调用也会列在请求列表里。

## 故障排查

- **没有栏。** `DEBUGBAR_ENABLED` 为关闭，响应中没有 `</body>`，或用户没有 `view`。
  用 `curl -I` 查看是否有 `X-Debugbar-Id`：有该响应头说明页面已被分析，只是缺少小部件。
- **`/_debugbar/state` 返回 403。** 用户登录在检查看不到的 guard 上；把 `debugbar.guards` 设为正确的名称。
- **modes 标签页只读。** 用户没有 `manage`，或 `admin_settings` 表不存在。
- **缺少 console 标签页。** 该模式已关闭或不可用，应用运行在 production，客户端 IP 不在列表中，或用户没有 `console`。
