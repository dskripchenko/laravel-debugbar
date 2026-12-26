/* Laravel Debugbar widget: self-contained, no dependencies. */
(function () {
  'use strict';
  var script = document.currentScript || document.querySelector('script[data-debugbar]');
  if (!script || window.__debugbarLoaded) return;
  window.__debugbarLoaded = true;

  var cfg = {};
  try { cfg = JSON.parse(script.getAttribute('data-debugbar') || '{}'); } catch (e) { return; }
  var base = cfg.base, csrf = cfg.csrf;
  var state = { open: false, tab: 'request', current: null, list: [], info: null, selected: cfg.id };
  var seen = {};
  seen[cfg.id] = true;

  function el(tag, attrs, children) {
    var n = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      if (k === 'text') n.textContent = attrs[k];
      else if (k === 'class') n.className = attrs[k];
      else if (k.slice(0, 2) === 'on') n.addEventListener(k.slice(2), attrs[k]);
      else n.setAttribute(k, attrs[k]);
    });
    (children || []).forEach(function (c) { if (c != null) n.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return n;
  }

  function api(method, path, body) {
    var headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf };
    if (body) headers['Content-Type'] = 'application/json';
    return origFetch(base + path, { method: method, headers: headers, credentials: 'same-origin', body: body ? JSON.stringify(body) : undefined })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.message || ('HTTP ' + r.status)); return j; }); });
  }

  // Requests made by the page's own scripts carry an id header; pick them up.
  var origFetch = window.fetch.bind(window);
  window.fetch = function () {
    return origFetch.apply(null, arguments).then(function (res) {
      try { note(res.headers.get('X-Debugbar-Id')); } catch (e) {}
      return res;
    });
  };
  var origSend = XMLHttpRequest.prototype.send;
  XMLHttpRequest.prototype.send = function () {
    this.addEventListener('loadend', function () {
      try { note(this.getResponseHeader('X-Debugbar-Id')); } catch (e) {}
    });
    return origSend.apply(this, arguments);
  };
  function note(id) {
    if (!id || seen[id]) return;
    seen[id] = true;
    state.pending = (state.pending || 0) + 1;
    renderBar();
    if (state.open) refreshList();
  }

  var host = el('div', { id: 'debugbar-root' });
  host.style.cssText = 'position:fixed;left:0;right:0;bottom:0;z-index:2147483000;font:12px/1.4 ui-monospace,Menlo,Consolas,monospace;color:#e5e7eb;';
  var root = host.attachShadow ? host.attachShadow({ mode: 'open' }) : host;
  var css = el('style', { text: [
    '*{box-sizing:border-box}',
    '.bar{display:flex;gap:14px;align-items:center;background:#111827;border-top:1px solid #374151;padding:4px 10px;cursor:pointer}',
    '.bar b{color:#fff}.ok{color:#34d399}.warn{color:#fbbf24}.err{color:#f87171}.dim{color:#9ca3af}',
    '.badge{background:#2563eb;color:#fff;border-radius:8px;padding:0 6px}',
    '.panel{background:#0b1220;border-top:1px solid #374151;display:none;height:45vh;min-height:180px;flex-direction:column}',
    '.panel.open{display:flex}',
    '.tabs{display:flex;gap:2px;background:#111827;padding:0 6px;align-items:center}',
    '.tab{padding:5px 10px;cursor:pointer;color:#9ca3af;border-bottom:2px solid transparent}',
    '.tab.on{color:#fff;border-color:#2563eb}',
    '.sp{flex:1}.body{flex:1;overflow:auto;padding:8px 12px}',
    'table{border-collapse:collapse;width:100%;color:inherit;font:inherit}h4{margin:10px 0 4px}',
    'td,th{color:inherit}',
    'td,th{text-align:left;vertical-align:top;padding:3px 8px;border-bottom:1px solid #1f2937;word-break:break-word}',
    'th{color:#9ca3af;font-weight:600}',
    'pre{margin:0;white-space:pre-wrap;word-break:break-word}',
    'button{background:#374151;color:#fff;border:0;border-radius:4px;padding:3px 10px;cursor:pointer;font:inherit}',
    'button.primary{background:#2563eb}button:disabled{opacity:.5;cursor:default}',
    'textarea{width:100%;height:110px;background:#111827;color:#e5e7eb;border:1px solid #374151;border-radius:4px;padding:6px;font:inherit}',
    'select{background:#111827;color:#e5e7eb;border:1px solid #374151;max-width:340px}',
    '.row{display:flex;gap:8px;align-items:center;margin:6px 0;flex-wrap:wrap}',
    '.sql{color:#93c5fd}.out{background:#111827;padding:6px;border-radius:4px;margin-top:6px}',
    '@media(max-width:640px){.bar{gap:8px;flex-wrap:wrap}.panel{height:60vh}}'
  ].join('') });
  var bar = el('div', { class: 'bar', onclick: toggle });
  var panel = el('div', { class: 'panel' });
  root.appendChild(css); root.appendChild(panel); root.appendChild(bar);

  function cls(status) { return status >= 500 ? 'err' : status >= 400 ? 'warn' : 'ok'; }
  function num(v, unit) { return v == null ? '-' : v + (unit || ''); }

  function renderBar() {
    var s = state.current && state.current.summary;
    bar.innerHTML = '';
    bar.appendChild(el('b', { text: 'Debug' }));
    if (s) {
      bar.appendChild(el('span', { class: cls(s.status), text: s.status + ' ' + s.method }));
      bar.appendChild(el('span', { text: num(s.duration_ms, ' ms') }));
      bar.appendChild(el('span', { text: num(s.memory_peak_mb, ' MB') }));
      if (s.queries != null) bar.appendChild(el('span', { text: s.queries + ' SQL / ' + num(s.queries_ms, ' ms') }));
    }
    if (state.pending) bar.appendChild(el('span', { class: 'badge', text: '+' + state.pending + ' req' }));
    bar.appendChild(el('span', { class: 'dim', text: state.open ? '▼' : '▲' }));
  }

  function toggle() {
    state.open = !state.open;
    panel.className = 'panel' + (state.open ? ' open' : '');
    if (state.open) { state.pending = 0; load(); }
    renderBar();
  }

  function load() {
    Promise.all([api('GET', '/state'), api('GET', '/requests'), api('GET', '/requests/' + state.selected)]).then(function (r) {
      state.info = r[0]; state.list = r[1].items; state.current = r[2];
      if (!state.info.modes[state.tab] && !{ modes: 1, console: 1 }[state.tab]) state.tab = 'request';
      renderBar(); renderPanel();
    }).catch(function (e) { panel.innerHTML = ''; panel.appendChild(el('div', { class: 'body err', text: e.message })); });
  }
  function refreshList() {
    api('GET', '/requests').then(function (r) {
      state.list = r.items;
      // The console and the switches keep local input; do not rebuild them under the user's hands.
      if (state.tab !== 'console' && state.tab !== 'modes') renderPanel();
    });
  }
  function select(id) {
    state.selected = id;
    api('GET', '/requests/' + id).then(function (r) { state.current = r; renderBar(); renderPanel(); });
  }

  function table(rows, head) {
    var t = el('table');
    if (head) t.appendChild(el('tr', {}, head.map(function (h) { return el('th', { text: h }); })));
    rows.forEach(function (r) { t.appendChild(el('tr', {}, r.map(function (c) { return el('td', {}, [c instanceof Node ? c : String(c == null ? '' : c)]); }))); });
    return t;
  }
  function kv(obj) { return table(Object.keys(obj || {}).map(function (k) { var v = obj[k]; return [k, typeof v === 'object' && v !== null ? JSON.stringify(v) : v]; })); }

  var views = {
    request: function (d) {
      var s = d.sections.request; if (!s) return el('div', { class: 'dim', text: 'Mode is off' });
      var main = { Status: s.status, Method: s.method, URI: s.uri, IP: s.ip, Route: s.route && (s.route.name || s.route.action), Action: s.route && s.route.action,
        'Total time': s.duration_ms + ' ms', 'Boot time': s.boot_ms + ' ms', 'Handling time': s.handling_ms + ' ms', 'Peak memory': s.memory_peak_mb + ' MB', 'Content-Type': s.content_type };
      return el('div', {}, [kv(main), el('h4', { text: 'Middleware' }), el('pre', { text: ((s.route && s.route.middleware) || []).join('\n') }),
        el('h4', { text: 'Query string' }), kv(s.query), el('h4', { text: 'Input' }), kv(s.input),
        el('h4', { text: 'Request headers' }), kv(s.request_headers), el('h4', { text: 'Response headers' }), kv(s.response_headers)]);
    },
    queries: function (d) {
      var q = d.sections.queries; if (!q) return el('div', { class: 'dim', text: 'Mode is off' });
      var head = el('div', { class: 'row', text: q.count + ' queries, ' + q.time_ms + ' ms, slow: ' + q.slow + ', duplicates: ' + q.duplicates + (q.truncated ? ' (list truncated)' : '') });
      return el('div', {}, [head, table(q.items.map(function (i) {
        return [i.time_ms + ' ms' + (i.slow ? ' !' : ''), el('pre', { class: 'sql', text: i.sql + (i.bindings.length ? '\n' + JSON.stringify(i.bindings) : '') + (i.duplicates ? '\n(duplicate x' + (i.duplicates + 1) + ')' : '') }), i.connection, i.caller];
      }), ['Time', 'SQL', 'Conn', 'Caller'])]);
    },
    cookies: function (d) {
      var c = d.sections.cookies; if (!c) return el('div', { class: 'dim', text: 'Mode is off' });
      var m = function (r) { return [r.name, r.value, r.size + ' B', (r.flags || []).join(' ') + (r.expires ? ' ' + r.expires : '')]; };
      return el('div', {}, [el('h4', { text: 'Sent by the browser' }), table(c.request.map(m), ['Name', 'Value', 'Size', '']), el('h4', { text: 'Set by the response' }), table(c.response.map(m), ['Name', 'Value', 'Size', 'Flags'])]);
    },
    session: function (d) {
      var s = d.sections.session; if (!s) return el('div', { class: 'dim', text: 'Mode is off' });
      return s.started ? el('div', {}, [kv({ Driver: s.driver, ID: s.id }), el('h4', { text: 'Data' }), kv(s.data)]) : el('div', { class: 'dim', text: 'No session in this request' });
    },
    environment: function (d) {
      var e = d.sections.environment; if (!e) return el('div', { class: 'dim', text: 'Mode is off' });
      var main = { PHP: e.php, SAPI: e.sapi, OS: e.os, Laravel: e.laravel, Environment: e.environment, Debug: String(e.debug), URL: e.url, Locale: e.locale, Timezone: e.timezone, 'Memory limit': e.memory_limit, OPcache: String(e.opcache), Extensions: e.extensions };
      return el('div', {}, [kv(main), el('h4', { text: 'Drivers' }), kv(e.drivers), el('h4', { text: 'Packages (' + Object.keys(e.packages).length + ')' }), kv(e.packages)]);
    },
    logs: function (d) {
      var l = d.sections.logs; if (!l) return el('div', { class: 'dim', text: 'Mode is off' });
      return table(l.items.map(function (i) { return [i.level, i.message, JSON.stringify(i.context)]; }), ['Level', 'Message', 'Context']);
    },
    modes: function () {
      var m = state.info.modes, can = state.info.can.manage, boxes = {};
      var rows = Object.keys(m).filter(function (k) { return m[k].available; }).map(function (k) {
        var cb = el('input', { type: 'checkbox' }); cb.checked = m[k].enabled; cb.disabled = !can; boxes[k] = cb; return [k, cb];
      });
      var msg = el('span', { class: 'dim' });
      var save = el('button', { class: 'primary', text: 'Save', onclick: function () {
        var body = {}; Object.keys(boxes).forEach(function (k) { body[k] = boxes[k].checked; });
        api('PUT', '/modes', { modes: body }).then(function (r) { state.info.modes = r.modes; msg.textContent = 'Saved. Applies from the next request.'; }).catch(function (e) { msg.textContent = e.message; });
      } });
      save.disabled = !can;
      return el('div', {}, [table(rows), el('div', { class: 'row' }, [save, msg]), can ? null : el('div', { class: 'dim', text: 'You may view the modes but not change them.' })]);
    },
    console: function () {
      var ta = el('textarea', { placeholder: "User::count()   // like tinker. Ctrl+Enter to run", spellcheck: 'false' });
      var out = el('div');
      var commit = el('input', { type: 'checkbox' });
      var run = el('button', { class: 'primary', text: 'Run', onclick: go });
      function go() {
        run.disabled = true; out.innerHTML = '';
        api('POST', '/console', { code: ta.value, commit: commit.checked }).then(function (r) {
          out.appendChild(el('div', { class: 'dim', text: r.duration_ms + ' ms' + (r.rolled_back ? ', database changes rolled back' : '') }));
          if (r.output) out.appendChild(el('pre', { class: 'out', text: r.output }));
          if (r.result != null) out.appendChild(el('pre', { class: 'out ok', text: r.result }));
          if (r.error) out.appendChild(el('pre', { class: 'out err', text: r.error.class + ': ' + r.error.message + '\n' + r.error.trace.join('\n') }));
        }).catch(function (e) { out.appendChild(el('pre', { class: 'out err', text: e.message })); }).then(function () { run.disabled = false; });
      }
      ta.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') go(); });
      var row = [run];
      if (state.info.can.commit) row.push(el('label', {}, [commit, ' keep database changes']));
      return el('div', {}, [ta, el('div', { class: 'row' }, row), out]);
    }
  };

  function renderPanel() {
    if (!state.open || !state.info || !state.current) return;
    panel.innerHTML = '';
    var names = ['request', 'queries', 'cookies', 'session', 'environment', 'logs'].filter(function (k) { return state.info.modes[k] && state.info.modes[k].enabled; });
    if (state.info.can.console && state.info.modes.console.enabled) names.push('console');
    names.push('modes');
    var tabs = el('div', { class: 'tabs' });
    names.forEach(function (n) {
      tabs.appendChild(el('div', { class: 'tab' + (state.tab === n ? ' on' : ''), text: n, onclick: function () { state.tab = n; renderPanel(); } }));
    });
    var sel = el('select', { onchange: function () { select(this.value); } });
    state.list.forEach(function (r) {
      var o = el('option', { value: r.id, text: r.status + ' ' + r.method + ' ' + r.uri + ' (' + num(r.duration_ms, 'ms') + ')' });
      if (r.id === state.selected) o.selected = true; sel.appendChild(o);
    });
    tabs.appendChild(el('div', { class: 'sp' }));
    tabs.appendChild(sel);
    tabs.appendChild(el('button', { text: 'Clear', onclick: function () { api('DELETE', '/requests').then(function () { state.list = []; renderPanel(); }); } }));
    tabs.appendChild(el('button', { text: '✕', onclick: toggle }));
    var body = el('div', { class: 'body' });
    var view = views[state.tab] || views.request;
    body.appendChild(state.tab === 'modes' || state.tab === 'console' ? view() : view(state.current));
    panel.appendChild(tabs); panel.appendChild(body);
  }

  document.body.appendChild(host);
  api('GET', '/requests/' + cfg.id).then(function (r) { state.current = r; renderBar(); }).catch(function () { renderBar(); });
})();
