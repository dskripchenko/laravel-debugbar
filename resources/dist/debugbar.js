/* Laravel Debugbar widget: self-contained, no dependencies.
 * Looks like the application it sits in: colours, radii and fonts come from the UI system's CSS variables
 * (--uid-*) through the shadow root, with a light and a dark fallback for pages that do not load them. */
(function () {
  'use strict';
  var script = document.currentScript || document.querySelector('script[data-debugbar]');
  if (!script || window.__debugbarLoaded) return;
  window.__debugbarLoaded = true;

  var cfg = {};
  try { cfg = JSON.parse(script.getAttribute('data-debugbar') || '{}'); } catch (e) { return; }
  var base = cfg.base, csrf = cfg.csrf;
  var state = { open: false, tab: 'request', current: null, list: [], info: null, selected: cfg.id, loading: false, error: null,
    filter: '', sort: 'run', max: false, height: 0, console: null };
  var seen = {};
  seen[cfg.id] = true;

  var store = {
    get: function (k) { try { return window.localStorage.getItem('debugbar.' + k); } catch (e) { return null; } },
    set: function (k, v) { try { window.localStorage.setItem('debugbar.' + k, v); } catch (e) { /* not remembered */ } }
  };
  state.height = parseInt(store.get('height'), 10) || 0;
  state.sort = store.get('sort') === 'slow' ? 'slow' : 'run';

  var SVG = 'http://www.w3.org/2000/svg';
  var ICONS = {
    bug: 'M8 2l1.9 1.9M16 2l-1.9 1.9M9 7.1V6a3 3 0 016 0v1.1M12 20a6 6 0 01-6-6v-3a4 4 0 014-4h4a4 4 0 014 4v3a6 6 0 01-6 6zM12 20v-9M6.5 13H2M17.5 13H22M6 18l-3 2M18 18l3 2M6 8L3 6M18 8l3-2',
    up: 'M6 15l6-6 6 6',
    down: 'M6 9l6 6 6-6',
    x: 'M6 6l12 12M18 6L6 18',
    max: 'M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5',
    min: 'M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5',
    copy: 'M9 9h10v11H9zM5 15V4h10',
    trash: 'M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3',
    search: 'M11 4a7 7 0 105 12l4 4M11 4a7 7 0 010 14',
    check: 'M5 12.5l4.5 4.5L19 7.5',
    play: 'M7 4l13 8-13 8z',
    refresh: 'M20 12a8 8 0 10-2.5 5.8M20 5v7h-7'
  };
  function icon(name) {
    var s = document.createElementNS(SVG, 'svg');
    s.setAttribute('viewBox', '0 0 24 24'); s.setAttribute('width', '14'); s.setAttribute('height', '14');
    s.setAttribute('fill', 'none'); s.setAttribute('stroke', 'currentColor'); s.setAttribute('stroke-width', '2');
    s.setAttribute('stroke-linecap', 'round'); s.setAttribute('stroke-linejoin', 'round'); s.setAttribute('aria-hidden', 'true');
    var p = document.createElementNS(SVG, 'path'); p.setAttribute('d', ICONS[name]); s.appendChild(p);
    return s;
  }

  function el(tag, attrs, children) {
    var n = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      if (k === 'text') n.textContent = attrs[k];
      else if (k === 'class') n.className = attrs[k];
      else if (k.slice(0, 2) === 'on') n.addEventListener(k.slice(2), attrs[k]);
      else n.setAttribute(k, attrs[k]);
    });
    (children || []).forEach(function (c) { if (c != null && c !== false) n.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return n;
  }
  function chip(text, kind, title) { var c = el('span', { class: 'chip ' + (kind || 'neutral'), text: text }); if (title) c.title = title; return c; }
  function iconButton(name, label, onclick) { return el('button', { type: 'button', class: 'ibtn', 'aria-label': label, title: label, onclick: onclick }, [icon(name)]); }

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
  var root = host.attachShadow ? host.attachShadow({ mode: 'open' }) : host;
  var LIGHT = '--d-bg:var(--uid-surface-raised,#fff);--d-bg2:var(--uid-surface-base,#fafafa);--d-fg:var(--uid-text-primary,#18181b);--d-mute:var(--uid-text-secondary,#71717a);--d-line:var(--uid-border-subtle,#e4e4e7);--d-line2:var(--uid-border-default,#d4d4d8);'
    + '--d-acc:var(--uid-accent,#14b8a6);--d-acc-sub:var(--uid-accent-subtle,#f0fdfa);--d-acc-txt:var(--uid-accent-text,#0f766e);--d-solid:var(--uid-accent-solid,#0f766e);--d-solid-h:var(--uid-accent-solid-hover,#115e59);--d-on:var(--uid-text-on-accent,#fff);'
    + '--d-ok-sub:var(--uid-success-subtle,#ecfdf5);--d-ok:var(--uid-success-text,#04704f);--d-warn-sub:var(--uid-warning-subtle,#fffbeb);--d-warn:var(--uid-warning-text,#985304);'
    + '--d-err-sub:var(--uid-danger-subtle,#fff1f2);--d-err:var(--uid-danger-text,#bf193d);--d-info-sub:var(--uid-info-subtle,#eff6ff);--d-info:var(--uid-info-text,#1d4ed8);'
    + '--d-shadow:var(--uid-shadow-lg,0 8px 24px rgb(0 0 0/.12));';
  var DARK = '--d-bg:var(--uid-surface-raised,#2c2c2e);--d-bg2:var(--uid-surface-base,#1c1c1e);--d-fg:var(--uid-text-primary,#f4f4f5);--d-mute:var(--uid-text-secondary,#a1a1aa);--d-line:var(--uid-border-subtle,#3f3f46);--d-line2:var(--uid-border-default,#52525b);'
    + '--d-acc:var(--uid-accent,#2dd4bf);--d-acc-sub:var(--uid-accent-subtle,#134e4a);--d-acc-txt:var(--uid-accent-text,#5eead4);--d-solid:var(--uid-accent-solid,#2dd4bf);--d-solid-h:var(--uid-accent-solid-hover,#5eead4);--d-on:var(--uid-text-on-accent,#18181b);'
    + '--d-ok-sub:var(--uid-success-subtle,#022c22);--d-ok:var(--uid-success-text,#34d399);--d-warn-sub:var(--uid-warning-subtle,#451a03);--d-warn:var(--uid-warning-text,#fbbf24);'
    + '--d-err-sub:var(--uid-danger-subtle,#4c0519);--d-err:var(--uid-danger-text,#fb7185);--d-info-sub:var(--uid-info-subtle,#172554);--d-info:var(--uid-info-text,#60a5fa);'
    + '--d-shadow:var(--uid-shadow-lg,0 8px 24px rgb(0 0 0/.6));';
  var css = el('style', { text: [
    ':host{all:initial;position:fixed;left:0;right:0;bottom:0;z-index:2147483000;display:block;' + LIGHT
      + '--d-sans:var(--uid-font-family-sans,system-ui,-apple-system,"Segoe UI",sans-serif);--d-mono:var(--uid-font-family-mono,ui-monospace,SFMono-Regular,Menlo,Consolas,monospace);'
      + '--d-r:var(--uid-radius-md,6px);font:13px/1.45 var(--d-sans);color:var(--d-fg);-webkit-font-smoothing:antialiased}',
    '@media(prefers-color-scheme:dark){:host{' + DARK + '}}',
    ':host-context([data-theme=light]){' + LIGHT + '}',
    ':host-context([data-theme=dark]){' + DARK + '}',
    '*{box-sizing:border-box}',
    'button,input,select,textarea{font:inherit;color:inherit}',
    ':focus-visible{outline:2px solid var(--d-acc);outline-offset:1px}',
    'button{cursor:pointer}button:disabled{opacity:.5;cursor:default}',
    '.mono,pre,code,.v,textarea{font-family:var(--d-mono);font-size:12px}',
    /* bar */
    '.bar{display:flex;align-items:center;gap:12px;width:100%;height:34px;padding:0 12px;background:var(--d-bg);border:0;border-top:1px solid var(--d-line);box-shadow:var(--d-shadow);text-align:left;color:var(--d-fg)}',
    '.bar:hover{background:var(--d-bg2)}',
    '.brand{display:inline-flex;align-items:center;gap:6px;font-weight:600;color:var(--d-acc-txt)}',
    '.uri{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--d-mute);font:12px var(--d-mono)}',
    '.sp{flex:1}.metric{display:inline-flex;align-items:center;gap:4px;white-space:nowrap;font:12px var(--d-mono);color:var(--d-fg)}',
    '.metric.warn{color:var(--d-warn)}.metric.err{color:var(--d-err)}.metric small{color:var(--d-mute);font:inherit}',
    '.caret{display:inline-flex;color:var(--d-mute)}',
    /* chips */
    '.chip{display:inline-flex;align-items:center;gap:4px;height:20px;padding:0 8px;border-radius:var(--uid-radius-full,9999px);font:600 11px/1 var(--d-sans);white-space:nowrap;background:var(--d-bg2);color:var(--d-mute);border:1px solid var(--d-line)}',
    '.chip.ok{background:var(--d-ok-sub);color:var(--d-ok);border-color:transparent}.chip.warn{background:var(--d-warn-sub);color:var(--d-warn);border-color:transparent}',
    '.chip.err{background:var(--d-err-sub);color:var(--d-err);border-color:transparent}.chip.info{background:var(--d-info-sub);color:var(--d-info);border-color:transparent}',
    '.chip.accent{background:var(--d-acc-sub);color:var(--d-acc-txt);border-color:transparent}.chip.mono{font:11px var(--d-mono)}',
    /* panel */
    '.panel{position:relative;display:none;flex-direction:column;background:var(--d-bg);border-top:1px solid var(--d-line2);box-shadow:var(--d-shadow)}',
    '.panel.open{display:flex;animation:in .12s ease-out}@keyframes in{from{opacity:0;transform:translateY(6px)}}',
    '@media(prefers-reduced-motion:reduce){.panel.open{animation:none}}',
    '.grip{position:absolute;left:0;right:0;top:-4px;height:8px;cursor:ns-resize;z-index:2;background:transparent}',
    '.grip:hover,.grip:focus-visible,.grip.drag{background:linear-gradient(var(--d-acc),var(--d-acc)) center/100% 2px no-repeat}',
    '.head{display:flex;align-items:center;gap:8px;padding:0 8px 0 4px;border-bottom:1px solid var(--d-line);background:var(--d-bg)}',
    '.tabs{display:flex;gap:2px;flex:1;min-width:0;overflow-x:auto;scrollbar-width:none}.tabs::-webkit-scrollbar{display:none}',
    '.tab{display:inline-flex;align-items:center;gap:6px;height:36px;padding:0 10px;background:none;border:0;border-bottom:2px solid transparent;color:var(--d-mute);font-weight:500;text-transform:capitalize;white-space:nowrap}',
    '.tab:hover{color:var(--d-fg)}.tab[aria-selected=true]{color:var(--d-fg);border-bottom-color:var(--d-acc)}',
    '.tab .n{font:600 11px/1 var(--d-sans);color:var(--d-mute);background:var(--d-bg2);border:1px solid var(--d-line);border-radius:9999px;padding:2px 6px}',
    '.tab .dot{width:6px;height:6px;border-radius:50%;background:var(--d-warn)}.tab .dot.err{background:var(--d-err)}',
    '.ibtn{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;background:none;border:0;border-radius:var(--d-r);color:var(--d-mute)}',
    '.ibtn:hover{background:var(--d-bg2);color:var(--d-fg)}',
    '.btn{display:inline-flex;align-items:center;gap:6px;height:28px;padding:0 12px;background:var(--d-bg);border:1px solid var(--d-line2);border-radius:var(--d-r);font-weight:500}',
    '.btn:hover:not(:disabled){background:var(--d-bg2)}',
    '.btn.primary{background:var(--d-solid);border-color:transparent;color:var(--d-on)}.btn.primary:hover:not(:disabled){background:var(--d-solid-h)}',
    '[hidden]{display:none!important}',
    'select{height:28px;max-width:min(46vw,420px);padding:0 28px 0 10px;background:var(--d-bg) url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%2371717a\' stroke-width=\'2.5\' stroke-linecap=\'round\'%3E%3Cpath d=\'M6 9l6 6 6-6\'/%3E%3C/svg%3E") right 8px center/12px no-repeat;border:1px solid var(--d-line2);border-radius:var(--d-r);appearance:none;-webkit-appearance:none;text-overflow:ellipsis;font:12px var(--d-mono)}',
    '.sub{display:flex;align-items:center;gap:8px;flex-wrap:wrap;padding:8px 12px;border-bottom:1px solid var(--d-line);background:var(--d-bg2)}.sub:empty{display:none}',
    '.search{position:relative;display:inline-flex;align-items:center}.search svg{position:absolute;left:8px;color:var(--d-mute);pointer-events:none}',
    '.search input{width:220px;max-width:100%;height:28px;padding:0 8px 0 28px;background:var(--d-bg);border:1px solid var(--d-line2);border-radius:var(--d-r)}',
    '.seg{display:inline-flex;border:1px solid var(--d-line2);border-radius:var(--d-r);overflow:hidden}',
    '.seg button{height:26px;padding:0 10px;background:var(--d-bg);border:0;color:var(--d-mute);font-weight:500}.seg button+button{border-left:1px solid var(--d-line2)}',
    '.seg button[aria-pressed=true]{background:var(--d-acc-sub);color:var(--d-acc-txt)}',
    '.body{flex:1;min-height:0;overflow:auto;padding:12px 16px 16px}',
    /* sections and key-value */
    '.sec{margin:0 0 16px}.sec>h4,.sec>summary{display:flex;align-items:center;gap:8px;margin:0 0 6px;font:600 11px/1.2 var(--d-sans);letter-spacing:.06em;text-transform:uppercase;color:var(--d-mute);cursor:default;list-style:none}',
    'details.sec>summary{cursor:pointer}details.sec>summary::-webkit-details-marker{display:none}details.sec>summary::before{content:"";width:6px;height:6px;border-right:2px solid currentColor;border-bottom:2px solid currentColor;transform:rotate(-45deg);transition:transform .1s}details.sec[open]>summary::before{transform:rotate(45deg)}',
    '.kv{display:grid;grid-template-columns:minmax(120px,200px) 1fr;border:1px solid var(--d-line);border-radius:var(--d-r);overflow:hidden}',
    '.kv>div{padding:5px 10px;border-bottom:1px solid var(--d-line);word-break:break-word;min-width:0}.kv>div:nth-last-child(-n+2){border-bottom:0}',
    '.kv .k{color:var(--d-mute);background:var(--d-bg2)}.kv .v{white-space:pre-wrap}',
    '.cols{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:0 16px}',
    '.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:8px;margin-bottom:12px}',
    '.stat{padding:8px 12px;border:1px solid var(--d-line);border-radius:var(--d-r);background:var(--d-bg)}',
    '.stat .l{font:600 11px/1.2 var(--d-sans);letter-spacing:.06em;text-transform:uppercase;color:var(--d-mute)}',
    '.stat .n{margin-top:2px;font:600 16px/1.3 var(--d-sans)}.stat .n small{font:400 12px var(--d-sans);color:var(--d-mute)}',
    '.stat.warn .n{color:var(--d-warn)}.stat.err .n{color:var(--d-err)}',
    '.tl{display:flex;height:8px;border-radius:9999px;overflow:hidden;background:var(--d-bg2);margin:-4px 0 14px}.tl span{display:block;height:100%}',
    '.tl .boot{background:var(--d-info)}.tl .run{background:var(--d-acc)}',
    '.legend{display:flex;gap:14px;margin:-8px 0 14px;color:var(--d-mute);font-size:12px}.legend i{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:5px}',
    '.pills{display:flex;flex-wrap:wrap;gap:6px}',
    /* queries */
    '.q{display:grid;grid-template-columns:84px 1fr auto;gap:12px;padding:10px 0;border-bottom:1px solid var(--d-line)}.q:last-child{border-bottom:0}',
    '.q .t{font:12px var(--d-mono);text-align:right;white-space:nowrap}.q .t.slow{color:var(--d-warn);font-weight:600}',
    '.q .bar2{display:block;height:3px;border-radius:2px;margin:5px 0 0 auto;background:var(--d-acc);opacity:.55}.q .bar2.slow{background:var(--d-warn);opacity:1}',
    '.q pre{margin:0;white-space:pre-wrap;word-break:break-word;line-height:1.55}',
    '.q .meta{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-top:6px;color:var(--d-mute);font-size:12px}',
    '.kw{color:var(--d-info);font-weight:600}.str{color:var(--d-ok)}.num{color:var(--d-warn)}.ph{color:var(--d-acc-txt);font-weight:700}.idn{color:var(--d-fg)}',
    '.q .ibtn{opacity:0}.q:hover .ibtn,.q .ibtn:focus-visible{opacity:1}',
    /* logs, cookies */
    '.row{display:grid;grid-template-columns:auto 1fr;gap:10px;padding:8px 0;border-bottom:1px solid var(--d-line);align-items:start}.row:last-child{border-bottom:0}',
    '.row .ctx{margin-top:2px;color:var(--d-mute);font:12px var(--d-mono);word-break:break-word}',
    '.tbl{width:100%;border-collapse:collapse}.tbl th{padding:6px 10px;text-align:left;font:600 11px var(--d-sans);letter-spacing:.06em;text-transform:uppercase;color:var(--d-mute);border-bottom:1px solid var(--d-line)}',
    '.tbl td{padding:6px 10px;vertical-align:middle;border-bottom:1px solid var(--d-line);word-break:break-word}.tbl td.v{font:12px var(--d-mono)}.tbl td.dim{color:var(--d-mute)}',
    '.tbl.fixed{table-layout:fixed;min-width:640px}.tbl .brk{word-break:break-all}',
    '.tbl tr.grp th{padding:14px 10px 6px;border-bottom:0;background:none}.tbl tr.grp th .chip{margin-left:8px;vertical-align:middle}.tbl tbody:first-of-type tr.grp th{padding-top:8px}',
    '.scrollx{overflow-x:auto}',
    /* modes */
    '.mode{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--d-line)}.mode .tx{flex:1}.mode .tx b{display:block;text-transform:capitalize}.mode .tx span{color:var(--d-mute);font-size:12px}',
    '.sw{position:relative;width:36px;height:20px;padding:0;background:var(--d-line2);border:0;border-radius:9999px;transition:background .12s}.sw::after{content:"";position:absolute;top:2px;left:2px;width:16px;height:16px;border-radius:50%;background:var(--d-bg);box-shadow:0 1px 2px rgb(0 0 0/.3);transition:transform .12s}',
    '.sw[aria-checked=true]{background:var(--d-solid)}.sw[aria-checked=true]::after{transform:translateX(16px)}.sw:disabled{opacity:.5}',
    '.actions{display:flex;align-items:center;gap:10px;margin-top:12px;flex-wrap:wrap}.note{color:var(--d-mute);font-size:12px}',
    /* console */
    'textarea{display:block;width:100%;min-height:120px;padding:10px 12px;background:var(--d-bg2);border:1px solid var(--d-line2);border-radius:var(--d-r);resize:vertical;line-height:1.55}',
    'textarea:focus-visible{outline:0;border-color:var(--d-acc);box-shadow:0 0 0 3px var(--d-acc-sub)}',
    'kbd{font:11px var(--d-mono);padding:1px 5px;border:1px solid var(--d-line2);border-bottom-width:2px;border-radius:4px;background:var(--d-bg2);color:var(--d-mute)}',
    '.out{margin:8px 0 0;padding:10px 12px;border:1px solid var(--d-line);border-left-width:3px;border-radius:var(--d-r);background:var(--d-bg2);white-space:pre-wrap;word-break:break-word}',
    '.out.res{border-left-color:var(--d-acc);color:var(--d-ok)}.out.err{border-left-color:var(--d-err);background:var(--d-err-sub);color:var(--d-err)}',
    '.keep{display:inline-flex;align-items:center;gap:8px;cursor:pointer;user-select:none}',
    /* states */
    '.empty{display:flex;flex-direction:column;align-items:flex-start;gap:8px;padding:24px 4px;color:var(--d-mute)}.empty b{color:var(--d-fg);font-size:14px}',
    '.skel{display:grid;gap:10px}.skel i{display:block;height:14px;border-radius:4px;background:linear-gradient(90deg,var(--d-bg2),var(--d-line),var(--d-bg2));background-size:200% 100%;animation:sh 1.2s infinite linear}@keyframes sh{to{background-position:-200% 0}}',
    '@media(prefers-reduced-motion:reduce){.skel i{animation:none}}',
    '.live{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}',
    '@media(max-width:720px){.uri,.hide-s{display:none}.bar{gap:8px}.search input{width:150px}.kv{grid-template-columns:1fr}.kv .k{border-bottom:0;padding-bottom:0}',
    '.head{flex-wrap:wrap;padding:0 8px 6px 4px}.tabs{flex:1 1 100%}select{flex:1;max-width:none}',
    '.q{grid-template-columns:1fr auto;gap:6px 8px}.q>div:first-child{grid-column:1/-1;display:flex;align-items:center;gap:8px}.q .t{text-align:left;min-width:64px}.q .bar2{flex:none;margin:0}}',
    '@media print{:host{display:none}}'
  ].join('') });
  var bar = el('button', { type: 'button', class: 'bar', 'aria-expanded': 'false', 'aria-label': 'Debug panel', onclick: toggle });
  var panel = el('div', { class: 'panel', role: 'region', 'aria-label': 'Debug panel' });
  var live = el('div', { class: 'live', 'aria-live': 'polite' });
  root.appendChild(css); root.appendChild(panel); root.appendChild(bar); root.appendChild(live);

  // The page's own shortcuts must not see what is typed here (the shadow root hides the field from them).
  ['keydown', 'keyup', 'keypress'].forEach(function (type) {
    host.addEventListener(type, function (e) {
      if (type === 'keydown' && e.key === 'Escape' && state.open) { toggle(); bar.focus(); }
      e.stopPropagation();
    });
  });

  function announce(text) { live.textContent = ''; setTimeout(function () { live.textContent = text; }, 30); }
  function cls(status) { return status >= 500 ? 'err' : status >= 400 ? 'warn' : status >= 300 ? 'info' : 'ok'; }
  function num(v, unit) { return v == null ? '-' : v + (unit || ''); }
  function ms(v) { return v == null ? '-' : (v >= 1000 ? (v / 1000).toFixed(2) + ' s' : (Math.round(v * 100) / 100) + ' ms'); }
  function pretty(v) { return v !== null && typeof v === 'object' ? JSON.stringify(v) : v == null ? '' : String(v); }

  function renderBar() {
    var s = state.current && state.current.summary;
    bar.innerHTML = '';
    bar.setAttribute('aria-expanded', state.open ? 'true' : 'false');
    bar.appendChild(el('span', { class: 'brand' }, [icon('bug'), 'Debug']));
    if (s) {
      bar.appendChild(chip(s.status + ' ' + s.method, cls(s.status), 'Response status and method'));
      bar.appendChild(el('span', { class: 'uri', text: s.uri || '' }));
      bar.appendChild(el('span', { class: 'metric' + (s.duration_ms >= 3000 ? ' err' : s.duration_ms >= 1000 ? ' warn' : ''), title: 'Total time', text: ms(s.duration_ms) }));
      bar.appendChild(el('span', { class: 'metric hide-s', title: 'Peak memory', text: num(s.memory_peak_mb, ' MB') }));
      if (s.queries != null) {
        var q = state.current.sections && state.current.sections.queries;
        var bad = q && (q.slow || q.duplicates);
        bar.appendChild(el('span', { class: 'metric hide-s' + (q && q.slow ? ' warn' : ''), title: 'Queries and their time' }, [s.queries + ' SQL', el('small', { text: ms(s.queries_ms) }), bad ? chip(q.slow ? q.slow + ' slow' : q.duplicates + ' dup', 'warn') : null]));
      }
    } else {
      bar.appendChild(el('span', { class: 'uri' }));
    }
    if (state.pending) bar.appendChild(chip('+' + state.pending + ' new', 'accent'));
    bar.appendChild(el('span', { class: 'caret' }, [icon(state.open ? 'down' : 'up')]));
  }

  function applyHeight() {
    var max = window.innerHeight - 34 - 16;
    var h = state.max ? max : Math.min(Math.max(state.height || Math.round(window.innerHeight * 0.45), 200), max);
    panel.style.height = h + 'px';
  }
  window.addEventListener('resize', function () { if (state.open) applyHeight(); });

  function toggle() {
    state.open = !state.open;
    panel.className = 'panel' + (state.open ? ' open' : '');
    if (state.open) { state.pending = 0; applyHeight(); load(); }
    renderBar();
  }

  function load() {
    state.loading = true; state.error = null; renderPanel();
    Promise.all([api('GET', '/state'), api('GET', '/requests'), api('GET', '/requests/' + state.selected)]).then(function (r) {
      state.info = r[0]; state.list = r[1].items; state.current = r[2]; state.loading = false;
      if (!state.info.modes[state.tab] && !{ modes: 1, console: 1 }[state.tab]) state.tab = 'request';
      renderBar(); renderPanel();
    }).catch(function (e) { state.loading = false; state.error = e.message; renderPanel(); });
  }
  function refreshList() {
    api('GET', '/requests').then(function (r) {
      state.list = r.items;
      // The console and the switches keep local input; do not rebuild them under the user's hands.
      if (state.tab !== 'console' && state.tab !== 'modes') renderPanel();
      else renderPicker();
    });
  }
  function select(id) {
    state.selected = id;
    api('GET', '/requests/' + id).then(function (r) { state.current = r; renderBar(); renderPanel(); });
  }

  function copy(text, button) {
    function done() { announce('Copied'); var old = button.firstChild; button.replaceChild(icon('check'), old); setTimeout(function () { button.replaceChild(old, button.firstChild); }, 1200); }
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).then(done, function () {}); return; }
    var ta = el('textarea'); ta.value = text; root.appendChild(ta); ta.select();
    try { document.execCommand('copy'); done(); } catch (e) { /* nothing to do */ }
    root.removeChild(ta);
  }

  function matches(text) { return state.filter === '' || String(text).toLowerCase().indexOf(state.filter.toLowerCase()) !== -1; }
  function none(text) { return el('div', { class: 'empty' }, [el('span', { text: text || 'Nothing matches the filter.' })]); }
  function off() {
    var can = state.info && state.info.can.manage;
    return el('div', { class: 'empty' }, [el('b', { text: 'This section is switched off' }), el('span', { text: 'Nothing was collected for it in this request.' }),
      can ? el('button', { type: 'button', class: 'btn', text: 'Open modes', onclick: function () { state.tab = 'modes'; renderPanel(); } }) : null]);
  }

  function kv(obj) {
    var keys = Object.keys(obj || {}).filter(function (k) { return matches(k + ' ' + pretty(obj[k])); });
    if (!keys.length) return Object.keys(obj || {}).length ? none() : el('div', { class: 'note', text: 'Empty' });
    var g = el('div', { class: 'kv' });
    keys.forEach(function (k) {
      var v = pretty(obj[k]);
      g.appendChild(el('div', { class: 'k', text: k }));
      g.appendChild(el('div', { class: 'v', text: v === '' ? '-' : v }));
    });
    return g;
  }
  function section(title, node, count, open) {
    if (open === undefined) return el('section', { class: 'sec' }, [el('h4', { text: title }, count != null ? [chip(String(count), 'neutral')] : []), node]);
    var d = el('details', { class: 'sec' }, [el('summary', { text: title }, count != null ? [chip(String(count), 'neutral')] : []), node]);
    if (open) d.open = true;
    return d;
  }
  function pills(list) { return el('div', { class: 'pills' }, list.map(function (t) { return chip(t, 'neutral mono'); })); }

  var KW = /^(select|from|where|and|or|not|in|is|null|insert|into|values|update|set|delete|join|inner|left|right|outer|on|order|by|group|having|limit|offset|as|asc|desc|count|distinct|exists|between|like|ilike|union|all|returning|case|when|then|else|end|with|using|cross|natural|true|false)$/i;
  function highlight(sql) {
    var pre = el('pre');
    String(sql).split(/("[^"]*"|'[^']*'|\?|\b\d+(?:\.\d+)?\b|\b[A-Za-z_][A-Za-z_0-9]*\b)/).forEach(function (t) {
      if (t === '') return;
      var c = t.charAt(0) === '"' ? 'idn' : t.charAt(0) === "'" ? 'str' : t === '?' ? 'ph' : /^\d/.test(t) ? 'num' : KW.test(t) ? 'kw' : '';
      pre.appendChild(c ? el('span', { class: c, text: t }) : document.createTextNode(t));
    });
    return pre;
  }

  var views = {
    request: function (d) {
      var s = d.sections.request; if (!s) return off();
      var total = s.duration_ms || 0, boot = s.boot_ms || 0, run = s.handling_ms || 0;
      var stats = el('div', { class: 'stats' }, [
        el('div', { class: 'stat' }, [el('div', { class: 'l', text: 'Status' }), el('div', { class: 'n' }, [chip(String(s.status), cls(s.status))])]),
        el('div', { class: 'stat ' + (total >= 3000 ? 'err' : total >= 1000 ? 'warn' : '') }, [el('div', { class: 'l', text: 'Total time' }), el('div', { class: 'n', text: ms(total) })]),
        el('div', { class: 'stat' }, [el('div', { class: 'l', text: 'Boot' }), el('div', { class: 'n', text: ms(boot) })]),
        el('div', { class: 'stat' }, [el('div', { class: 'l', text: 'Handling' }), el('div', { class: 'n', text: ms(run) })]),
        el('div', { class: 'stat' }, [el('div', { class: 'l', text: 'Peak memory' }), el('div', { class: 'n', text: num(s.memory_peak_mb, ' MB') })])
      ]);
      var parts = total > 0 ? [el('div', { class: 'tl', role: 'img', 'aria-label': 'Boot ' + ms(boot) + ', handling ' + ms(run) }, [
        el('span', { class: 'boot', style: 'width:' + (boot / total * 100) + '%' }), el('span', { class: 'run', style: 'width:' + (run / total * 100) + '%' })]),
        el('div', { class: 'legend' }, [el('span', {}, [el('i', { style: 'background:var(--d-info)' }), 'Boot']), el('span', {}, [el('i', { style: 'background:var(--d-acc)' }), 'Handling'])])] : [];
      var route = s.route || {};
      var main = { Method: s.method, URI: s.uri, IP: s.ip, Route: route.name, Action: route.action, 'Content-Type': s.content_type };
      var out = [stats].concat(parts, [section('Request', kv(main))]);
      if ((route.middleware || []).length) out.push(section('Middleware', pills(route.middleware), route.middleware.length));
      out.push(section('Query string', kv(s.query), Object.keys(s.query || {}).length, true));
      out.push(section('Input', kv(s.input), Object.keys(s.input || {}).length, true));
      out.push(section('Request headers', kv(s.request_headers), Object.keys(s.request_headers || {}).length, false));
      out.push(section('Response headers', kv(s.response_headers), Object.keys(s.response_headers || {}).length, false));
      return el('div', {}, out);
    },
    queries: function (d) {
      var q = d.sections.queries; if (!q) return off();
      var items = q.items.map(function (i, n) { i.n = n; return i; }).filter(function (i) { return matches(i.sql + ' ' + JSON.stringify(i.bindings) + ' ' + (i.caller || '')); });
      if (state.sort === 'slow') items.sort(function (a, b) { return b.time_ms - a.time_ms; });
      var top = items.reduce(function (m, i) { return Math.max(m, i.time_ms); }, 0.01);
      var wrap = el('div');
      if (!items.length) { wrap.appendChild(none(q.items.length ? undefined : 'No queries in this request.')); return wrap; }
      items.forEach(function (i) {
        var sqlText = i.sql + (i.bindings.length ? '\n-- ' + JSON.stringify(i.bindings) : '');
        var meta = el('div', { class: 'meta' });
        i.bindings.forEach(function (b, n) { meta.appendChild(chip(n + 1 + ': ' + JSON.stringify(b), 'neutral mono')); });
        if (i.duplicates) meta.appendChild(chip('repeated x' + (i.duplicates + 1), 'warn', 'The same statement ran more than once'));
        if (i.caller) meta.appendChild(el('span', { class: 'mono', text: i.caller }));
        meta.appendChild(el('span', { text: i.connection }));
        wrap.appendChild(el('div', { class: 'q' }, [
          el('div', {}, [el('div', { class: 't' + (i.slow ? ' slow' : ''), text: ms(i.time_ms) }), el('span', { class: 'bar2' + (i.slow ? ' slow' : ''), style: 'width:' + Math.max(4, i.time_ms / top * 100) + '%' })]),
          el('div', {}, [highlight(i.sql), meta]),
          iconButton('copy', 'Copy the statement', function () { copy(sqlText, this); })
        ]));
      });
      return wrap;
    },
    cookies: function (d) {
      var c = d.sections.cookies; if (!c) return off();
      // One table for both directions, so the columns line up and the head is written once.
      var groups = [['Sent by the browser', c.request, false], ['Set by the response', c.response, true]].map(function (g) {
        return [g[0], g[1].filter(function (r) { return matches(r.name + ' ' + r.value); }), g[1].length, g[2]];
      });
      if (!groups[0][1].length && !groups[1][1].length) return c.request.length + c.response.length ? none() : el('div', { class: 'empty' }, [el('b', { text: 'No cookies in this request' })]);
      var cols = el('colgroup', {}, ['22%', 'auto', '72px', '150px', '24%'].map(function (w) { return el('col', { style: 'width:' + w }); }));
      var head = el('thead', {}, [el('tr', {}, ['Name', 'Value', 'Size', 'Expires', 'Flags'].map(function (h) { return el('th', { text: h }); }))]);
      var bodies = groups.filter(function (g) { return g[1].length; }).map(function (g) {
        var rows = [el('tr', { class: 'grp' }, [el('th', { colspan: '5' }, [g[0], chip(String(g[2]), 'neutral')])])];
        g[1].forEach(function (r) {
          // A browser sends only name and value; flags and expiry belong to what the response sets.
          var expires = !g[3] ? '' : r.expires || 'session';
          var flags = el('div', { class: 'pills' }, (r.flags || []).map(function (f) { return chip(f, 'neutral'); }));
          rows.push(el('tr', {}, [el('td', { class: 'v', text: r.name }), el('td', { class: 'v brk', text: r.value }), el('td', { class: 'v', text: r.size + ' B' }), el('td', { class: 'v dim', text: expires }), el('td', {}, [flags])]));
        });
        return el('tbody', {}, rows);
      });
      return el('div', { class: 'scrollx' }, [el('table', { class: 'tbl fixed' }, [cols, head].concat(bodies))]);
    },
    session: function (d) {
      var s = d.sections.session; if (!s) return off();
      return s.started ? el('div', {}, [section('Session', kv({ Driver: s.driver, ID: s.id })), section('Data', kv(s.data), Object.keys(s.data || {}).length)])
        : el('div', { class: 'empty' }, [el('b', { text: 'No session in this request' })]);
    },
    environment: function (d) {
      var e = d.sections.environment; if (!e) return off();
      var main = { PHP: e.php, SAPI: e.sapi, OS: e.os, Laravel: e.laravel, Environment: e.environment, Debug: String(e.debug), URL: e.url, Locale: e.locale, Timezone: e.timezone, 'Memory limit': e.memory_limit, OPcache: String(e.opcache), Extensions: e.extensions };
      var keys = Object.keys(e.packages || {});
      return el('div', {}, [section('Runtime', kv(main)), section('Drivers', kv(e.drivers)), section('Packages', kv(e.packages), keys.length)]);
    },
    logs: function (d) {
      var l = d.sections.logs; if (!l) return off();
      var items = l.items.filter(function (i) { return matches(i.level + ' ' + i.message + ' ' + JSON.stringify(i.context)); });
      if (!items.length) return none(l.items.length ? undefined : 'Nothing was logged in this request.');
      var kinds = { emergency: 'err', alert: 'err', critical: 'err', error: 'err', warning: 'warn', notice: 'info', info: 'info', debug: 'neutral' };
      var wrap = el('div');
      items.forEach(function (i) {
        var ctx = JSON.stringify(i.context);
        wrap.appendChild(el('div', { class: 'row' }, [chip(i.level, kinds[i.level] || 'neutral'), el('div', {}, [el('div', { text: i.message }), ctx && ctx !== '{}' && ctx !== '[]' ? el('div', { class: 'ctx', text: ctx }) : null])]));
      });
      return wrap;
    },
    modes: function () {
      var m = state.info.modes, can = state.info.can.manage, boxes = {};
      var about = { request: 'Route, timings and headers', queries: 'SQL with timings, slow and repeated marks', cookies: 'Cookies sent and set', session: 'Session driver and data',
        environment: 'PHP, framework and packages', logs: 'Log lines of the request', console: 'A tinker-like console for administrators' };
      var wrap = el('div');
      Object.keys(m).filter(function (k) { return m[k].available; }).forEach(function (k) {
        var sw = el('button', { type: 'button', class: 'sw', role: 'switch', 'aria-checked': m[k].enabled ? 'true' : 'false', 'aria-label': k, onclick: function () { sw.setAttribute('aria-checked', sw.getAttribute('aria-checked') === 'true' ? 'false' : 'true'); } });
        sw.disabled = !can; boxes[k] = sw;
        wrap.appendChild(el('div', { class: 'mode' }, [el('div', { class: 'tx' }, [el('b', { text: k }), el('span', { text: about[k] || '' })]), sw]));
      });
      var msg = el('span', { class: 'note', 'aria-live': 'polite' });
      var save = el('button', { type: 'button', class: 'btn primary', text: 'Save', onclick: function () {
        var body = {}; Object.keys(boxes).forEach(function (k) { body[k] = boxes[k].getAttribute('aria-checked') === 'true'; });
        api('PUT', '/modes', { modes: body }).then(function (r) { state.info.modes = r.modes; msg.textContent = 'Saved. Applies from the next request.'; }).catch(function (e) { msg.textContent = e.message; });
      } });
      save.disabled = !can;
      wrap.appendChild(el('div', { class: 'actions' }, [save, msg]));
      if (!can) wrap.appendChild(el('div', { class: 'note', text: 'You may view the modes but not change them.' }));
      return wrap;
    },
    console: function () {
      // Built once: what was typed and the last output survive a change of tab.
      if (state.console) return state.console;
      var ta = el('textarea', { placeholder: 'User::count()   // like tinker', spellcheck: 'false', 'aria-label': 'Code to run' });
      var out = el('div', { 'aria-live': 'polite' });
      var commit = el('input', { type: 'checkbox', id: 'db-commit' });
      var run = el('button', { type: 'button', class: 'btn primary', onclick: go }, [icon('play'), 'Run']);
      function go() {
        run.disabled = true; out.innerHTML = '';
        api('POST', '/console', { code: ta.value, commit: commit.checked }).then(function (r) {
          var meta = el('div', { class: 'pills', style: 'margin-top:12px' }, [chip(ms(r.duration_ms), 'neutral'), r.rolled_back ? chip('Database changes rolled back', 'ok') : chip('Database changes kept', 'warn')]);
          out.appendChild(meta);
          if (r.output) out.appendChild(el('pre', { class: 'out', text: r.output }));
          if (r.result != null) out.appendChild(el('pre', { class: 'out res', text: r.result }));
          if (r.error) out.appendChild(el('pre', { class: 'out err', text: r.error.class + ': ' + r.error.message + '\n' + r.error.trace.join('\n') }));
        }).catch(function (e) { out.appendChild(el('pre', { class: 'out err', text: e.message })); }).then(function () { run.disabled = false; });
      }
      ta.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') go(); });
      var row = [run, el('span', { class: 'note' }, [el('kbd', { text: /Mac/.test(navigator.platform) ? '⌘ Enter' : 'Ctrl Enter' }), ' to run'])];
      if (state.info.can.commit) row.push(el('label', { class: 'keep' }, [commit, 'Keep database changes']));
      state.console = el('div', {}, [ta, el('div', { class: 'actions' }, row), out]);
      return state.console;
    }
  };

  // What the strip under the tabs holds, per tab.
  var filtered = { request: 1, queries: 1, cookies: 1, session: 1, environment: 1, logs: 1 };
  function renderSub() {
    sub.innerHTML = '';
    if (!state.current || state.error || state.loading) return;
    if (filtered[state.tab]) {
      var input = el('input', { type: 'search', placeholder: 'Filter', 'aria-label': 'Filter', value: state.filter, oninput: function () { state.filter = this.value; renderBody(); } });
      sub.appendChild(el('label', { class: 'search' }, [icon('search'), input]));
    }
    if (state.tab === 'queries' && state.current.sections.queries) {
      var q = state.current.sections.queries;
      sub.appendChild(chip(q.count + ' queries', 'neutral'));
      sub.appendChild(chip(ms(q.time_ms), 'neutral'));
      if (q.slow) sub.appendChild(chip(q.slow + ' slow', 'warn'));
      if (q.duplicates) sub.appendChild(chip(q.duplicates + ' repeated', 'warn'));
      if (q.truncated) sub.appendChild(chip('list truncated', 'info'));
      sub.appendChild(el('span', { class: 'sp' }));
      var run = el('button', { type: 'button', 'aria-pressed': state.sort === 'run' ? 'true' : 'false', text: 'In order', onclick: function () { setSort('run'); } });
      var slow = el('button', { type: 'button', 'aria-pressed': state.sort === 'slow' ? 'true' : 'false', text: 'Slowest first', onclick: function () { setSort('slow'); } });
      sub.appendChild(el('div', { class: 'seg' }, [run, slow]));
    }
  }
  function setSort(s) { state.sort = s; store.set('sort', s); renderSub(); renderBody(); }

  function renderBody() {
    body.innerHTML = '';
    if (state.loading) { body.appendChild(el('div', { class: 'skel' }, [el('i', { style: 'width:40%' }), el('i', { style: 'width:90%' }), el('i', { style: 'width:75%' }), el('i', { style: 'width:85%' })])); return; }
    if (state.error) {
      body.appendChild(el('div', { class: 'empty' }, [el('b', { text: 'The panel could not load' }), el('span', { text: state.error }), el('button', { type: 'button', class: 'btn', onclick: load }, [icon('refresh'), 'Try again'])]));
      return;
    }
    if (!state.current) return;
    var view = views[state.tab] || views.request;
    body.appendChild(state.tab === 'modes' || state.tab === 'console' ? view() : view(state.current));
  }

  function badge(name) {
    var s = state.current && state.current.sections || {};
    if (name === 'queries' && s.queries) return [el('span', { class: 'n', text: String(s.queries.count) }), s.queries.slow || s.queries.duplicates ? el('span', { class: 'dot', title: 'Slow or repeated queries' }) : null];
    if (name === 'logs' && s.logs) {
      var bad = s.logs.items.some(function (i) { return { emergency: 1, alert: 1, critical: 1, error: 1 }[i.level]; });
      return [el('span', { class: 'n', text: String(s.logs.items.length) }), bad ? el('span', { class: 'dot err', title: 'Errors were logged' }) : null];
    }
    if (name === 'cookies' && s.cookies) return [el('span', { class: 'n', text: String(s.cookies.request.length + s.cookies.response.length) })];
    return [];
  }

  var tabsEl, picker, sub, body, grip;
  function renderPicker() {
    picker.innerHTML = '';
    state.list.forEach(function (r) {
      var o = el('option', { value: r.id, text: r.status + ' ' + r.method + ' ' + r.uri + ' (' + ms(r.duration_ms) + ')' });
      if (r.id === state.selected) o.selected = true; picker.appendChild(o);
    });
    picker.hidden = !state.list.length;
  }

  function renderPanel() {
    if (!state.open) return;
    panel.innerHTML = '';
    grip = el('div', { class: 'grip', role: 'separator', 'aria-orientation': 'horizontal', 'aria-label': 'Resize the panel', tabindex: '0' });
    wireGrip(grip);
    tabsEl = el('div', { class: 'tabs', role: 'tablist' });
    picker = el('select', { 'aria-label': 'Request', onchange: function () { select(this.value); } });
    sub = el('div', { class: 'sub' });
    body = el('div', { class: 'body', role: 'tabpanel' });
    var head = el('div', { class: 'head' }, [tabsEl]);
    if (state.info && state.current) {
      var names = ['request', 'queries', 'cookies', 'session', 'environment', 'logs'].filter(function (k) { return state.info.modes[k] && state.info.modes[k].enabled; });
      if (state.info.can.console && state.info.modes.console.enabled) names.push('console');
      names.push('modes');
      names.forEach(function (n) {
        tabsEl.appendChild(el('button', { type: 'button', class: 'tab', role: 'tab', 'aria-selected': state.tab === n ? 'true' : 'false', onclick: function () { state.tab = n; state.filter = ''; renderPanel(); } }, [n].concat(badge(n))));
      });
      renderPicker();
      head.appendChild(picker);
      head.appendChild(iconButton('trash', 'Clear the list of requests', function () { api('DELETE', '/requests').then(function () { state.list = []; renderPanel(); }); }));
    }
    head.appendChild(iconButton(state.max ? 'min' : 'max', state.max ? 'Restore the size' : 'Fill the screen', function () { state.max = !state.max; applyHeight(); renderPanel(); }));
    head.appendChild(iconButton('x', 'Close the panel', function () { toggle(); bar.focus(); }));
    panel.appendChild(grip); panel.appendChild(head); panel.appendChild(sub); panel.appendChild(body);
    renderSub(); renderBody();
    // On a narrow screen the strip scrolls: keep the open tab in view.
    var on = tabsEl.querySelector('[aria-selected=true]');
    if (on) tabsEl.scrollLeft = Math.max(0, on.offsetLeft - 24);
  }

  function wireGrip(g) {
    function set(h) { state.max = false; state.height = Math.round(h); store.set('height', String(state.height)); applyHeight(); }
    g.addEventListener('pointerdown', function (e) {
      e.preventDefault(); g.setPointerCapture(e.pointerId); g.classList.add('drag');
      function move(ev) { set(window.innerHeight - ev.clientY - 34); }
      function up() { g.classList.remove('drag'); g.removeEventListener('pointermove', move); g.removeEventListener('pointerup', up); }
      g.addEventListener('pointermove', move); g.addEventListener('pointerup', up);
    });
    g.addEventListener('keydown', function (e) {
      var h = panel.getBoundingClientRect().height;
      if (e.key === 'ArrowUp') { e.preventDefault(); set(h + 24); } else if (e.key === 'ArrowDown') { e.preventDefault(); set(h - 24); }
    });
    g.addEventListener('dblclick', function () { state.max = !state.max; applyHeight(); renderPanel(); });
  }

  document.body.appendChild(host);
  api('GET', '/requests/' + cfg.id).then(function (r) { state.current = r; renderBar(); }).catch(function () { renderBar(); });
})();
