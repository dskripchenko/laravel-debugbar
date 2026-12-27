/* Design workbench: stands in for the panel's HTTP API with fixtures. Not shipped (export-ignore). */
(function () {
  'use strict';
  var q = new URLSearchParams(location.search);
  var role = q.get('role') || 'admin';      // admin | viewer | noconsole
  var mode = q.get('state') || 'normal';    // normal | empty | error | many | slow
  var theme = q.get('theme');                // light | dark | none (no UI kit tokens at all)
  if (theme === 'light' || theme === 'dark') document.documentElement.setAttribute('data-theme', theme);
  if (theme === 'none') { document.documentElement.removeAttribute('data-theme'); document.querySelectorAll('link[data-kit]').forEach(function (l) { l.remove(); }); }

  var modes = {};
  ['request', 'queries', 'cookies', 'session', 'environment', 'logs', 'console'].forEach(function (k) { modes[k] = { available: true, enabled: true }; });
  modes.logs.enabled = false;
  var info = { modes: modes, can: { manage: role === 'admin', console: role !== 'noconsole', commit: role === 'admin' } };

  function sql(n) {
    var base = [
      ['select * from "users" where "id" = ? limit 1', [42], 0.62, false, 0],
      ['select "spaces".* from "spaces" inner join "space_members" on "spaces"."id" = "space_members"."space_id" where "space_members"."user_id" = ? and "spaces"."archived_at" is null order by "spaces"."name" asc', [42], 3.4, false, 0],
      ['select count(*) as aggregate from "tasks" where "space_id" = ? and "status" in (?, ?, ?)', [7, 'todo', 'doing', 'review'], 118.7, true, 0],
      ['select * from "task_labels" where "task_id" = ?', [1001], 0.41, false, 11],
      ['select * from "settings" where "key" = ? limit 1', ['workflow.default'], 0.3, false, 2],
      ['insert into "audit_log" ("actor_id", "action", "payload", "created_at") values (?, ?, ?, ?)', [42, 'task.viewed', '{"id":1001}', '2026-12-27 10:13:00'], 1.2, false, 0]
    ];
    var out = [];
    for (var i = 0; i < n; i++) { var b = base[i % base.length]; out.push({ sql: b[0], bindings: b[1], time_ms: b[2], slow: b[3], duplicates: b[4], connection: 'pgsql', caller: 'app/Domain/Tasks/TaskRepository.php:' + (40 + i) }); }
    return out;
  }
  function record(id, status, method, uri) {
    var n = mode === 'many' ? 180 : mode === 'empty' ? 0 : 6;
    var items = sql(n);
    var time = items.reduce(function (a, i) { return a + i.time_ms; }, 0);
    var dur = mode === 'slow' ? 2840.5 : 184.2;
    return {
      summary: { id: id, method: method, uri: uri, status: status, duration_ms: dur, memory_peak_mb: 38, queries: n, queries_ms: Math.round(time * 100) / 100 },
      sections: {
        request: { method: method, uri: uri, ip: '10.0.0.7', status: status, content_type: 'application/json', duration_ms: dur, handling_ms: dur - 41.5, boot_ms: 41.5, memory_peak_mb: 38,
          route: { name: 'tasks.show', action: 'App\\Http\\Controllers\\TaskController@show', middleware: ['web', 'auth', 'throttle:120,1', 'can:view,task'] },
          request_headers: { host: 'tracker.example.test', accept: 'application/json', 'user-agent': 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36', cookie: '[redacted]', authorization: '[redacted]' },
          response_headers: { 'content-type': 'application/json', 'cache-control': 'no-cache, private', 'x-request-id': id },
          query: { expand: 'comments,links', page: '2' }, input: { title: 'New task', password: '[redacted]' } },
        queries: { count: n, truncated: n > 150, time_ms: Math.round(time * 100) / 100, slow: items.filter(function (i) { return i.slow; }).length, duplicates: items.filter(function (i) { return i.duplicates; }).length, items: items.slice(0, 150) },
        cookies: { request: [{ name: 'XSRF-TOKEN', value: '[redacted]', size: 312, flags: [], expires: null }, { name: 'session', value: '[redacted]', size: 281, flags: ['HttpOnly'], expires: null }], response: [{ name: 'session', value: '[redacted]', size: 281, flags: ['HttpOnly', 'Secure', 'SameSite=Lax'], expires: '2026-12-27 12:13' }] },
        session: { started: true, driver: 'redis', id: '4f1c9a7d8e2b', data: { _token: '[redacted]', locale: 'ru', 'login_web_59ba36addc2b2f94': 42, flash: { old: [], new: [] } } },
        environment: { php: '8.6.1', sapi: 'fpm-fcgi', os: 'Linux', laravel: '13.49.0', environment: 'production', debug: false, url: 'https://tracker.example.test', locale: 'ru', timezone: 'UTC', memory_limit: '512M', opcache: true, extensions: 52,
          drivers: { database: 'pgsql', cache: 'redis', session: 'redis', queue: 'redis', mail: 'smtp' }, packages: { 'laravel/framework': '13.49.0', 'dskripchenko/laravel-debugbar': '1.0.2', 'dskripchenko/laravel-oidc': '2.4.0', 'predis/predis': '3.1.0' } },
        logs: { items: [{ level: 'warning', message: 'Slow query detected', context: { ms: 118.7 } }, { level: 'error', message: 'Webhook delivery failed', context: { url: 'https://hooks.example.test/x', status: 502 } }, { level: 'info', message: 'Task viewed', context: { id: 1001 } }] }
      }
    };
  }
  var list = [['r1', 200, 'GET', '/api/tasks/1001', 184.2], ['r2', 200, 'POST', '/api/tasks/1001/comments', 96.4], ['r3', 422, 'POST', '/api/tasks', 31.0], ['r4', 500, 'GET', '/api/reports/velocity?space=7&from=2026-10-01&to=2026-12-27', 912.8], ['r5', 304, 'GET', '/api/me', 12.7]];

  function json(body, status) { return new Response(JSON.stringify(body), { status: status || 200, headers: { 'Content-Type': 'application/json' } }); }
  var real = window.fetch.bind(window);
  window.fetch = function (url, opts) {
    var u = String(url), m = ((opts && opts.method) || 'GET').toUpperCase();
    if (u.indexOf('/_debugbar') !== 0) return real(url, opts);
    var path = u.slice('/_debugbar'.length);
    return new Promise(function (res) { setTimeout(function () { res(answer(path, m, opts)); }, mode === 'slow' ? 700 : 60); });
  };
  function answer(path, m, opts) {
    if (mode === 'error' && path === '/state') return json({ message: 'Settings storage is not reachable.' }, 503);
    if (path === '/state') return json(info);
    if (path === '/requests' && m === 'GET') return json({ items: mode === 'empty' ? [] : list.map(function (r) { return record(r[0], r[1], r[2], r[3]).summary; }) });
    if (path === '/requests' && m === 'DELETE') return json({});
    var one = /^\/requests\/(.+)$/.exec(path);
    if (one) { var r = list.filter(function (x) { return x[0] === one[1]; })[0] || list[0]; return json(record(r[0], r[1], r[2], r[3])); }
    if (path === '/modes') { var b = JSON.parse(opts.body).modes; Object.keys(b).forEach(function (k) { modes[k].enabled = b[k]; }); return json({ modes: modes }); }
    if (path === '/console') {
      var code = JSON.parse(opts.body).code;
      if (/boom/.test(code)) return json({ duration_ms: 4.1, rolled_back: true, output: '', result: null, error: { class: 'RuntimeException', message: 'boom', trace: ['#0 app/Console/Probe.php(12)', '#1 vendor/laravel/framework/src/Illuminate/Foundation/Console/TinkerCommand.php(60)'] } });
      return json({ duration_ms: 12.6, rolled_back: true, output: 'checking users...\n', result: '=> 128', error: null });
    }
    return json({ message: 'Not found' }, 404);
  }
})();
