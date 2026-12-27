---
title: 使用
locale: zh
status: stable
translated_from: ../en/usage.md
---

# 使用

## 栏与面板

栏显示请求的状态和方法、总耗时、内存峰值，以及 SQL 数量及其总耗时。蓝色徽标统计自你上次打开面板以来发出的
AJAX 请求数。点击栏打开面板，再次点击（或 ✕）关闭。

面板为每个模式提供一个标签页。右上角的选择器在已记录的请求之间切换（最新的在前）；*Clear* 会清除全部记录。

| 标签页 | 显示内容 |
|---|---|
| request | 状态、方法、URI、路由与 action、中间件、总耗时/启动耗时/处理耗时、内存峰值、查询字符串、输入、请求头和响应头 |
| queries | 每条 SQL 及其绑定参数、耗时、连接，以及发起它的文件:行号；慢查询标有 `!`，重复查询显示重复次数 |
| cookies | 浏览器发送的 Cookie 和响应设置的 Cookie，含大小和标志；值被屏蔽 |
| session | 会话驱动与数据 |
| environment | PHP、Laravel、环境、驱动、内存限制、OPcache，以及所有已安装的包及版本 |
| logs | 请求运行期间写入的日志行 |
| console | 执行代码（见下） |
| modes | 开关各个模式 |

已记录的请求存放在缓存中（`debugbar.storage`）：保留最新的 `keep` 条，每条保存 `ttl` 秒。

## 控制台

输入 PHP，按 **Run** 或 Ctrl/Cmd+Enter：

```php
User::count()
```

```php
$user = User::first(); $user->posts()->count();
```

表达式返回它的值，显示方式与 `dump` 相同。多条语句返回最后一个表达式；用 `return` 可以明确指定。
`echo` 和 `dump` 的输出显示在结果上方。异常会以类名、消息和简短的调用栈报告，而不会让页面崩溃。
返回结果还会告诉你数据库更改是否已回滚。

变量不会在多次运行之间保留：每次运行都从干净状态开始。

## 切换模式

打开 **modes** 标签页（或管理后台的设置页面“Панель отладки”），勾选需要的模式。更改从下一个请求起生效。
配置未允许的模式不会列出。

配置示例：

```php
'modes' => [
    'queries' => ['available' => true,  'default' => true],
    'console' => ['available' => false, 'default' => false],
],
```

`available` 是上限；在有人保存其他状态之前，`default` 生效。实际状态为
`DEBUGBAR_ENABLED && available && (已保存 ?? default)`。

## 外观与键盘

面板的颜色、圆角和字体取自所在页面的 UI 系统 CSS 变量（`--uid-*`），因此会跟随应用的浅色与深色主题及强调色。页面没有这些变量时，使用自带的浅色配色；系统要求深色时使用深色配色。

- 拖动面板上边缘（或在其上使用方向键）可调整大小，高度会被记住。双击边缘或点击角落按钮可占满屏幕。`Esc` 关闭面板。
- 标签页显示计数；圆点标记慢查询、重复查询和已记录的错误。过滤框可缩小当前标签页的行，查询可按最慢优先排序。
- 在面板中输入的按键（控制台、过滤框）不会传给页面，因此输入时不会触发应用自己的快捷键。
- 切换标签页时，控制台中已输入的内容及其最近一次输出会保留。
## 自定义检查

```php
app(Debugbar::class)->authorizeUsing(function ($user, string $ability, Request $request): bool {
    return match ($ability) {
        'view' => $user->hasRole('developer'),
        'console' => $user->hasRole('lead') && $request->ip() === '10.0.0.5',
        'manage' => $user->hasRole('lead'),
    };
});
```

## 端点

全部位于 `debugbar.path`（`/_debugbar`）之下，并使用 `debugbar.route_middleware` 中间件组。

| 方法与路径 | 需要 | 作用 |
|---|---|---|
| GET `assets/debugbar.js` | 总开关 | 提供小部件 |
| GET `state` | view | 模式及用户可执行的操作 |
| GET `requests` | view | 已记录的请求 |
| GET `requests/{id}` | view | 单个请求的数据 |
| DELETE `requests` | view | 清除全部 |
| PUT `modes` | manage | 保存模式 |
| POST `console` | console | 执行代码 |
