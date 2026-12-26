---
title: laravel-debugbar
locale: zh
status: stable
translated_from: ../../README.md
---

# dskripchenko/laravel-debugbar

> 🌐 [English](../../README.md) · [Русский](../ru/README.md) · [Deutsch](../de/README.md) · **中文**

[![tests](https://img.shields.io/github/actions/workflow/status/dskripchenko/laravel-debugbar/ci.yml?branch=main&logo=github&label=tests)](https://github.com/dskripchenko/laravel-debugbar/actions/workflows/ci.yml)
[![packagist](https://img.shields.io/packagist/v/dskripchenko/laravel-debugbar?logo=packagist&logoColor=white&label=packagist)](https://packagist.org/packages/dskripchenko/laravel-debugbar)
[![downloads](https://img.shields.io/packagist/dt/dskripchenko/laravel-debugbar?label=downloads)](https://packagist.org/packages/dskripchenko/laravel-debugbar)
[![license](https://img.shields.io/packagist/l/dskripchenko/laravel-debugbar?label=license)](https://github.com/dskripchenko/laravel-debugbar/blob/main/LICENSE)
[![PHP](https://img.shields.io/packagist/dependency-v/dskripchenko/laravel-debugbar/php?logo=php&logoColor=white&label=PHP&color=777bb4)](https://packagist.org/packages/dskripchenko/laravel-debugbar)
[![Laravel](https://img.shields.io/badge/Laravel-11%20%7C%2012%20%7C%2013-ff2d20?logo=laravel&logoColor=white)](https://laravel.com)

面向 Laravel 的、按角色控制的调试面板。它显示 SQL 查询、请求指标（状态、耗时、内存、路由、请求头）、
Cookie、会话、运行环境与包版本、该请求的日志行，以及一个像 `tinker` 一样执行代码的受保护控制台。

面板以绝对定位的悬浮小部件形式出现在页面中，因此在应用的任何地方都能使用，而不只是管理后台。
所有模式都由配置控制；如果安装了 [`dskripchenko/laravel-admin`](https://github.com/dskripchenko/laravel-admin)，
这些模式还会获得设置页面和角色权限。

## 安装

```bash
composer require --dev dskripchenko/laravel-debugbar
php artisan vendor:publish --tag=debugbar-config
```

默认全部关闭。在 `.env` 中设置 `DEBUGBAR_ENABLED=true`，并决定谁可以查看。

## 文档

- [快速开始](getting-started.md)
- [使用](usage.md)
- [配置](configuration.md)
- [安全](security.md)

## 许可证

[MIT](../../LICENSE) © Denis Skripchenko
