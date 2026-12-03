/* Custom Leather Apron — store admin (talks to api/index.php) */
(function () {
  'use strict';

  /* ================= helpers ================= */
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var money = function (n) { return n == null || isNaN(n) ? '—' : '$' + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var money0 = function (n) { return '$' + Math.round(n || 0).toLocaleString('en-US'); };
  var D = function (s) { return new Date(s); };
  var fmtDate = function (s, time) { var d = D(s); return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) + (time ? ', ' + d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' }) : ''); };
  var ago = function (s) { var x = (Date.now() - D(s)) / 1000; if (x < 60) return 'just now'; if (x < 3600) return Math.floor(x / 60) + ' min ago'; if (x < 86400) return Math.floor(x / 3600) + ' h ago'; if (x < 86400 * 7) return Math.floor(x / 86400) + ' d ago'; return fmtDate(s); };
  var DAY = 864e5;
  var initials = function (s) { return String(s || '?').split(/[\s@.]+/).filter(Boolean).slice(0, 2).map(function (w) { return w[0].toUpperCase(); }).join(''); };
  var I = {
    home: '<path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
    orders: '<path d="M6 2l-2 4v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V6l-2-4zM4 6h16M16 10a4 4 0 0 1-8 0"/>',
    users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.4-5.5 6.5-5.5s5.7 2 6.5 5.5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14.8c2 .7 3.2 2.5 3.5 5.2"/>',
    inbox: '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5h13L22 12v6a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-6z"/>',
    mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
    tag: '<path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8zM7 7h.01"/>',
    cog: '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
    search: '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
    down: '<path d="M12 4v12M6 10l6 6 6-6M4 20h16"/>',
    print: '<path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2"/><rect x="6" y="14" width="12" height="7"/>',
    trash: '<path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/>',
    left: '<path d="M15 18l-6-6 6-6"/>', right: '<path d="M9 18l6-6-6-6"/>',
    x: '<path d="M6 6l12 12M18 6L6 18"/>', plus: '<path d="M12 5v14M5 12h14"/>',
    truck: '<path d="M3 6h11v10H3zM14 9h4l3 3v4h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    hammer: '<path d="M14 6l4 4M3 21l9-9M12.5 5.5l6 6 2.5-2.5-6-6z"/>',
    send: '<path d="M22 2L11 13M22 2l-7 20-4-9-9-4z"/>', dots: '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
    ext: '<path d="M14 4h6v6M20 4l-9 9M19 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/>'
  };
  var icon = function (n, sz) { return '<svg viewBox="0 0 24 24"' + (sz ? ' style="width:' + sz + 'px;height:' + sz + 'px"' : '') + '>' + I[n] + '</svg>'; };

  var ORDER_STATUS = [['new', 'New'], ['awaiting_payment', 'Awaiting payment'], ['paid', 'Paid'], ['in_production', 'In production'], ['shipped', 'Shipped'], ['delivered', 'Delivered'], ['cancelled', 'Cancelled'], ['refunded', 'Refunded']];
  var MSG_STATUS = [['new', 'New'], ['replied', 'Replied'], ['closed', 'Closed']];
  var PAID = ['paid', 'in_production', 'shipped', 'delivered'];
  var DEAD = ['cancelled', 'refunded'];
  var STEPS = [['new', 'Received'], ['awaiting_payment', 'Awaiting payment'], ['paid', 'Paid'], ['in_production', 'In production'], ['shipped', 'Shipped'], ['delivered', 'Delivered']];
  var COLOR = { new: '#B45309', awaiting_payment: '#CA8A04', paid: '#1D4ED8', in_production: '#6D28D9', shipped: '#0F766E', delivered: '#15803D', cancelled: '#A8A29E', refunded: '#B91C1C' };
  var lbl = function (list, k) { var f = list.filter(function (x) { return x[0] === k; })[0]; return f ? f[1] : k; };
  var badge = function (k, list) { return '<span class="badge s-' + esc(k) + '">' + esc(lbl(list || ORDER_STATUS, k)) + '</span>'; };
  var payBadge = function (o) {
    if (o.status === 'refunded') return '<span class="badge pay-refunded">Refunded</span>';
    if (o.status === 'cancelled') return '<span class="badge pay-void">Voided</span>';
    return PAID.indexOf(o.status) !== -1 ? '<span class="badge pay-paid">Paid</span>' : '<span class="badge pay-unpaid">Unpaid</span>';
  };
  var custName = function (o) { return (o.first_name + ' ' + o.last_name).trim(); };
  var itemCount = function (o) { return (o.items || []).reduce(function (s, i) { return s + i.qty; }, 0); };
  var addrLines = function (o) { return [custName(o), o.company, o.address1, o.address2, [o.city, [o.state, o.zip].filter(Boolean).join(' ')].filter(Boolean).join(', '), o.country].filter(Boolean); };

  /* ================= API ================= */
  var CSRF = '';
  function api(route, data) {
    var opt = { method: data === undefined ? 'GET' : 'POST', credentials: 'same-origin', headers: { 'X-CSRF': CSRF } };
    if (data !== undefined) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(data); }
    return fetch('api/?r=' + route, opt).then(function (r) {
      return r.json().catch(function () { throw new Error('The server returned an unexpected response.'); }).then(function (j) {
        if (r.status === 401 && route !== 'admin/login' && route !== 'admin/session') showAuth('login');
        if (!j.ok) { var e = new Error(j.error || 'Request failed'); e.status = r.status; throw e; }
        return j;
      });
    });
  }

  /* ================= state ================= */
  var S = { orders: [], events: [], messages: [], subscribers: [], admins: [], settings: {}, me: null, customers: [], byOrder: {} };
  var UI = { range: 30, ordersTab: 'all', ordersQ: '', ordersPage: 1, ordersSort: 'new', ordersRange: 'all', sel: {}, custQ: '', custSort: 'recent', msgTab: 'all', msgQ: '', subQ: '' };
  try { var saved = JSON.parse(localStorage.getItem('cla_admin_ui') || '{}'); if (saved.range) UI.range = saved.range; } catch (e) { /* storage unavailable */ }
  function saveUI() { try { localStorage.setItem('cla_admin_ui', JSON.stringify({ range: UI.range })); } catch (e) { /* storage unavailable */ } }

  function load(silent) {
    return api('admin/data').then(function (d) {
      S.orders = d.orders; S.events = d.events; S.messages = d.messages; S.subscribers = d.subscribers; S.admins = d.admins; S.settings = d.settings; S.me = d.me;
      S.byOrder = {}; S.events.forEach(function (e) { (S.byOrder[e.order_id] = S.byOrder[e.order_id] || []).push(e); });
      buildCustomers(); renderNav(); renderUser();
      if (!silent) route();
    });
  }
  function buildCustomers() {
    var map = {};
    function get(email, name) {
      var k = String(email).toLowerCase();
      if (!map[k]) map[k] = { email: email, name: name || '', orders: [], messages: [], spent: 0, first: null, last: null, city: '', country: '', phone: '', sub: false };
      if (name && !map[k].name) map[k].name = name;
      return map[k];
    }
    S.orders.slice().reverse().forEach(function (o) {
      var c = get(o.email, custName(o)); c.name = custName(o); c.orders.push(o);
      if (DEAD.indexOf(o.status) === -1) c.spent += o.total;
      c.first = c.first || o.created_at; c.last = o.created_at; c.city = o.city; c.country = o.country; c.phone = o.phone || c.phone;
    });
    S.messages.forEach(function (m) { var c = get(m.email, m.name); c.messages.push(m); if (!c.last || m.created_at > c.last) c.last = m.created_at; if (!c.first || m.created_at < c.first) c.first = m.created_at; if (!c.phone && m.phone) c.phone = m.phone; });
    S.subscribers.forEach(function (s) { var k = s.email.toLowerCase(); if (map[k]) map[k].sub = true; });
    S.customers = Object.keys(map).map(function (k) { var c = map[k]; c.orders.reverse(); return c; });
  }
  function findCustomer(email) { return S.customers.filter(function (x) { return x.email.toLowerCase() === String(email).toLowerCase(); })[0]; }

  /* ================= toasts & modals ================= */
  function toast(t, err) {
    var el = document.createElement('div'); el.className = 'toast' + (err ? ' err' : ''); el.textContent = t;
    $('#toasts').appendChild(el); setTimeout(function () { el.remove(); }, err ? 4500 : 2400);
  }
  function modal(o) {
    var root = $('#modal-root');
    root.innerHTML = '<div class="modal-bg"><div class="modal' + (o.wide ? ' wide' : '') + '" role="dialog" aria-modal="true" aria-labelledby="m-title">' +
      '<div class="modal-h"><h2 id="m-title">' + esc(o.title) + '</h2><button type="button" class="icon-btn" data-close aria-label="Close">' + icon('x') + '</button></div>' +
      '<div class="modal-b">' + o.body + '</div><div class="modal-f">' + (o.foot || '') + '</div></div></div>';
    var bg = $('.modal-bg', root);
    var onKey = function (e) { if (e.key === 'Escape') close(); };
    var close = function () { root.innerHTML = ''; document.removeEventListener('keydown', onKey); };
    document.addEventListener('keydown', onKey);
    bg.addEventListener('mousedown', function (e) { if (e.target === bg) close(); });
    $$('[data-close]', root).forEach(function (b) { b.addEventListener('click', close); });
    var f = $('input:not([type=hidden]),textarea,select', $('.modal-b', root)); if (f) setTimeout(function () { f.focus(); }, 30);
    if (o.onOpen) o.onOpen($('.modal', root), close);
    return close;
  }
  function confirmBox(title, html, okLabel, fn) {
    modal({ title: title, body: '<p style="margin:0">' + html + '</p>', foot: '<button class="btn" data-close>Cancel</button><button class="btn danger-solid" id="m-ok">' + esc(okLabel) + '</button>',
      onOpen: function (m, close) { $('#m-ok', m).addEventListener('click', function () { this.disabled = true; fn().then(close, function (e) { toast(e.message, true); close(); }); }); } });
  }
  function busy(btn, p) { btn.disabled = true; return p.then(function (r) { btn.disabled = false; return r; }, function (e) { btn.disabled = false; throw e; }); }

  /* ================= auth ================= */
  function showAuth(which) {
    $('#boot').classList.add('hidden'); $('#app').classList.add('hidden'); $('#auth').classList.remove('hidden');
    $('#login-form').classList.toggle('hidden', which !== 'login');
    $('#setup-form').classList.toggle('hidden', which !== 'setup');
    $('#auth-offline').classList.toggle('hidden', which !== 'offline');
    var f = which === 'login' ? $('#lg-email') : which === 'setup' ? $('#su-key') : null; if (f) f.focus();
  }
  function authErr(form, msg) { var e = $('.form-err', form); e.textContent = msg; e.classList.toggle('hidden', !msg); }
  $('#login-form').addEventListener('submit', function (e) {
    e.preventDefault(); var f = this, b = $('button', f); authErr(f, '');
    busy(b, api('admin/login', { email: $('#lg-email').value.trim(), password: $('#lg-pass').value })).then(function (r) { CSRF = r.csrf; $('#lg-pass').value = ''; start(); }, function (x) { authErr(f, x.message); });
  });
  $('#setup-form').addEventListener('submit', function (e) {
    e.preventDefault(); var f = this, b = $('button', f); authErr(f, '');
    busy(b, api('admin/setup', { setup_key: $('#su-key').value.trim(), name: $('#su-name').value.trim(), email: $('#su-email').value.trim(), password: $('#su-pass').value }))
      .then(function (r) { CSRF = r.csrf; $('#su-pass').value = ''; start(); toast('Welcome! Your admin account is ready.'); }, function (x) { authErr(f, x.message); });
  });
  $('#logout').addEventListener('click', function () { api('admin/logout', {}).then(function () { history.replaceState(null, '', location.pathname); showAuth('login'); }); });

  function start() {
    $('#boot').classList.remove('hidden');
    load(true).then(function () {
      $('#auth').classList.add('hidden'); $('#boot').classList.add('hidden'); $('#app').classList.remove('hidden');
      route();
    }, function (e) { if (e.status !== 401) { toast(e.message, true); showAuth('login'); } });
  }

  /* ================= shell ================= */
  var NAV = [['dashboard', 'Dashboard', 'home'], ['orders', 'Orders', 'orders'], ['customers', 'Customers', 'users'], ['messages', 'Messages', 'inbox'], ['subscribers', 'Subscribers', 'mail'], ['products', 'Products', 'tag'], ['settings', 'Settings', 'cog']];
  function renderNav() {
    var cur = location.hash.slice(1).split(/[/?]/)[0] || 'dashboard';
    var counts = { orders: S.orders.filter(function (o) { return o.status === 'new'; }).length, messages: S.messages.filter(function (m) { return m.status === 'new'; }).length };
    $('#side-nav').innerHTML = NAV.map(function (n, i) {
      return (i === 5 ? '<div class="sec">Store</div>' : '') + '<a href="#' + n[0] + '" class="' + (cur === n[0] ? 'on' : '') + '">' + icon(n[2]) + n[1] + (counts[n[0]] ? '<span class="count">' + counts[n[0]] + '</span>' : '') + '</a>';
    }).join('');
    var nNew = counts.orders + counts.messages;
    document.title = (nNew ? '(' + nNew + ') ' : '') + 'Store Admin | Custom Leather Apron';
  }
  function renderUser() {
    var m = S.me || {}; $('#avatar').textContent = initials(m.name || m.email); $('#user-name').textContent = m.name || m.email; $('#user-email').textContent = m.email;
  }
  $('#user-btn').addEventListener('click', function (e) { e.stopPropagation(); var mm = $('#user-menu'); mm.classList.toggle('hidden'); this.setAttribute('aria-expanded', String(!mm.classList.contains('hidden'))); });
  document.addEventListener('click', function (e) {
    if (!e.target.closest('#user-menu')) $('#user-menu').classList.add('hidden');
    if (!e.target.closest('.gsearch')) $('#gresults').classList.add('hidden');
    var dm = e.target.closest('[data-menu]');
    $$('.menu[data-pop]').forEach(function (m) { if (!dm || m !== dm.nextElementSibling) m.classList.add('hidden'); });
    if (dm) { e.preventDefault(); dm.nextElementSibling.classList.toggle('hidden'); }
    else if (e.target.closest('.menu[data-pop] button')) e.target.closest('.menu').classList.add('hidden');
  });
  $('#menu-btn').addEventListener('click', function () { $('#side').classList.add('open'); $('#side-scrim').classList.add('on'); });
  $('#side-scrim').addEventListener('click', closeSide);
  function closeSide() { $('#side').classList.remove('open'); $('#side-scrim').classList.remove('on'); }
  $('#refresh').addEventListener('click', function () { var b = this; busy(b, load()).then(function () { toast('Up to date'); }, function (e) { toast(e.message, true); }); });

  // global search
  var gIdx = -1;
  $('#gsearch').addEventListener('input', function () {
    var q = this.value.trim().toLowerCase(), box = $('#gresults'); gIdx = -1;
    if (q.length < 2) { box.classList.add('hidden'); return; }
    var o = S.orders.filter(function (x) { return [x.order_no, x.email, custName(x), x.city, x.tracking].join(' ').toLowerCase().indexOf(q) !== -1; }).slice(0, 6);
    var c = S.customers.filter(function (x) { return (x.name + ' ' + x.email).toLowerCase().indexOf(q) !== -1; }).slice(0, 5);
    var m = S.messages.filter(function (x) { return [x.name, x.email, x.topic, x.message].join(' ').toLowerCase().indexOf(q) !== -1; }).slice(0, 4);
    var h = '';
    if (o.length) h += '<div class="g-sec">Orders</div>' + o.map(function (x) { return '<a href="#orders/' + x.id + '"><span><b>' + esc(x.order_no) + '</b> · ' + esc(custName(x)) + '</span><span class="muted">' + money(x.total) + '</span></a>'; }).join('');
    if (c.length) h += '<div class="g-sec">Customers</div>' + c.map(function (x) { return '<a href="#customers/' + encodeURIComponent(x.email) + '"><span><b>' + esc(x.name || x.email) + '</b></span><span class="muted">' + esc(x.email) + '</span></a>'; }).join('');
    if (m.length) h += '<div class="g-sec">Messages</div>' + m.map(function (x) { return '<a href="#messages/' + x.id + '"><span><b>' + esc(x.name) + '</b> · ' + esc(x.topic || 'Message') + '</span><span class="muted">' + ago(x.created_at) + '</span></a>'; }).join('');
    box.innerHTML = h || '<div class="g-none">No results for “' + esc(this.value) + '”</div>';
    box.classList.remove('hidden');
  });
  $('#gsearch').addEventListener('keydown', function (e) {
    var links = $$('#gresults a');
    if (e.key === 'Escape') { $('#gresults').classList.add('hidden'); this.blur(); return; }
    if (!links.length) return;
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); gIdx = (gIdx + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length; links.forEach(function (l, i) { l.classList.toggle('sel', i === gIdx); }); }
    if (e.key === 'Enter') { e.preventDefault(); (links[gIdx] || links[0]).click(); }
  });
  $('#gresults').addEventListener('click', function (e) { if (e.target.closest('a')) { $('#gsearch').value = ''; this.classList.add('hidden'); } });
  document.addEventListener('keydown', function (e) {
    if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName) && !$('#app').classList.contains('hidden')) { e.preventDefault(); $('#gsearch').focus(); }
  });

  /* ================= router ================= */
  window.addEventListener('hashchange', route);
  function route() {
    if ($('#app').classList.contains('hidden')) return;
    var h = location.hash.slice(1).split('?')[0], parts = h.split('/'), v = parts[0] || 'dashboard', arg = parts.slice(1).join('/');
    closeSide(); renderNav(); $('#modal-root').innerHTML = '';
    var fn = { dashboard: vDashboard, orders: arg ? vOrder : vOrders, customers: arg ? vCustomer : vCustomers, messages: vMessages, subscribers: vSubscribers, products: vProducts, settings: vSettings }[v] || vDashboard;
    fn(decodeURIComponent(arg || ''));
    $('#view').focus({ preventScroll: true });
    if (v !== 'messages' || !arg) window.scrollTo(0, 0);
  }
  function view(html) { $('#view').innerHTML = html; }
  function ph(title, sub, actions, back) {
    return (back ? '<a class="back" href="' + back[0] + '">' + icon('left', 15) + esc(back[1]) + '</a>' : '') +
      '<div class="ph"><div><div class="ph-title"><h1>' + title + '</h1></div>' + (sub ? '<p>' + sub + '</p>' : '') + '</div><div class="ph-actions">' + (actions || '') + '</div></div>';
  }
  function emptyState(ic, t, s) { return '<div class="empty">' + icon(ic) + '<b>' + t + '</b>' + (s || '') + '</div>'; }
  function csv(rows, cols, name) {
    var q = function (v) { v = v == null ? '' : typeof v === 'object' ? JSON.stringify(v) : String(v); return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
    var out = [cols.map(function (c) { return c[1]; }).join(',')].concat(rows.map(function (r) { return cols.map(function (c) { return q(typeof c[0] === 'function' ? c[0](r) : r[c[0]]); }).join(','); })).join('\n');
    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['﻿' + out], { type: 'text/csv' })); a.download = name + '-' + new Date().toISOString().slice(0, 10) + '.csv'; a.click();
  }
  function liveSearch(id, key, rerender) {
    var qi = $(id); if (!qi) return;
    qi.addEventListener('input', function () { UI[key] = qi.value; var p = qi.selectionStart; rerender(); var n = $(id); n.focus(); n.setSelectionRange(p, p); });
  }
  var ORDER_COLS = [['order_no', 'Order'], ['created_at', 'Date'], ['status', 'Status'], ['first_name', 'First name'], ['last_name', 'Last name'], ['email', 'Email'], ['phone', 'Phone'], ['company', 'Company'],
    ['address1', 'Address 1'], ['address2', 'Address 2'], ['city', 'City'], ['state', 'State'], ['zip', 'ZIP'], ['country', 'Country'],
    [function (o) { return (o.items || []).map(function (i) { return i.qty + ' x ' + i.name + (i.color ? ' (' + i.color + ')' : '') + (i.engraving ? ' [' + i.engraving + ']' : ''); }).join('; '); }, 'Items'],
    ['subtotal', 'Subtotal'], ['shipping', 'Shipping'], ['total', 'Total'], ['carrier', 'Carrier'], ['tracking', 'Tracking'], ['notes', 'Customer notes'], ['admin_notes', 'Internal notes']];
  var CUST_COLS = [['name', 'Name'], ['email', 'Email'], ['phone', 'Phone'], ['city', 'City'], ['country', 'Country'], [function (c) { return c.orders.length; }, 'Orders'], [function (c) { return c.spent.toFixed(2); }, 'Spent'], ['first', 'First seen'], ['last', 'Last activity'], [function (c) { return c.sub ? 'yes' : 'no'; }, 'Subscriber']];

  /* ================= dashboard ================= */
  function inRange(list, from, to) { return list.filter(function (x) { var t = D(x.created_at).getTime(); return t >= from && t < to; }); }
  function sumT(list) { return list.reduce(function (s, o) { return s + o.total; }, 0); }
  function deltaHtml(cur, prev) {
    if (UI.range === 'all') return '';
    if (!prev && !cur) return '<span class="delta flat">—</span>';
    if (!prev) return '<span class="delta up">New</span>';
    var r = Math.round((cur - prev) / prev * 100);
    return '<span class="delta ' + (r > 0 ? 'up' : r < 0 ? 'down' : 'flat') + '">' + (r > 0 ? '↑' : r < 0 ? '↓' : '') + Math.abs(r) + '%</span>';
  }
  function vDashboard() {
    var now = Date.now(), oldest = S.orders.length ? D(S.orders[S.orders.length - 1].created_at).getTime() : now;
    var days = UI.range === 'all' ? Math.max(30, Math.ceil((now - oldest) / DAY) + 1) : UI.range;
    var from = now - days * DAY, pfrom = from - days * DAY;
    var live = S.orders.filter(function (o) { return DEAD.indexOf(o.status) === -1; });
    var cur = inRange(live, from, now + 1), prev = inRange(live, pfrom, from);
    var paidCur = cur.filter(function (o) { return PAID.indexOf(o.status) !== -1; }), paidPrev = prev.filter(function (o) { return PAID.indexOf(o.status) !== -1; });
    var firsts = {}; S.orders.slice().reverse().forEach(function (o) { var k = o.email.toLowerCase(); if (!firsts[k]) firsts[k] = D(o.created_at).getTime(); });
    var newC = Object.keys(firsts).filter(function (k) { return firsts[k] >= from; }).length, newP = Object.keys(firsts).filter(function (k) { return firsts[k] >= pfrom && firsts[k] < from; }).length;
    var aov = cur.length ? sumT(cur) / cur.length : 0, aovP = prev.length ? sumT(prev) / prev.length : 0;
    var rangeLbl = UI.range === 'all' ? 'all time' : UI.range === 365 ? 'last 12 months' : 'last ' + UI.range + ' days';
    var cmp = UI.range === 'all' ? '' : 'vs previous period';

    var nNew = S.orders.filter(function (o) { return o.status === 'new'; }).length;
    var stale = S.orders.filter(function (o) { return o.status === 'awaiting_payment' && now - D(o.updated_at || o.created_at) > 3 * DAY; }).length;
    var toShip = S.orders.filter(function (o) { return o.status === 'paid' || o.status === 'in_production'; }).length;
    var quote = S.orders.filter(function (o) { return o.shipping == null && DEAD.indexOf(o.status) === -1 && PAID.indexOf(o.status) === -1; }).length;
    var unread = S.messages.filter(function (m) { return m.status === 'new'; }).length;
    var attn = [['orders?tab=new', 'New orders to confirm', nNew, 'orders', 'var(--warn-l)', 'var(--warn)'],
      ['orders?tab=quote', 'Shipping cost to quote', quote, 'truck', '#FEF9C3', '#854D0E'],
      ['orders?tab=awaiting_payment', 'Awaiting payment over 3 days', stale, 'clock', 'var(--bad-l)', 'var(--bad)'],
      ['orders?tab=toship', 'Paid, to make and ship', toShip, 'hammer', 'var(--violet-l)', 'var(--violet)'],
      ['messages', 'Unread messages', unread, 'inbox', 'var(--info-l)', 'var(--info)']];

    var counts = {}; S.orders.forEach(function (o) { counts[o.status] = (counts[o.status] || 0) + 1; });
    var maxC = Math.max.apply(null, ORDER_STATUS.map(function (s) { return counts[s[0]] || 0; }).concat([1]));
    var tp = {}; cur.forEach(function (o) { (o.items || []).forEach(function (i) { var k = i.name; tp[k] = tp[k] || { name: k, qty: 0, rev: 0, photo: i.photo }; tp[k].qty += i.qty; tp[k].rev += i.qty * i.price; }); });
    var top = Object.keys(tp).map(function (k) { return tp[k]; }).sort(function (a, b) { return b.rev - a.rev; }).slice(0, 5);
    var feed = S.events.slice().sort(function (a, b) { return a.created_at < b.created_at ? 1 : a.created_at > b.created_at ? -1 : b.id - a.id; }).slice(0, 8);
    var orderById = {}; S.orders.forEach(function (o) { orderById[o.id] = o; });
    var first = (S.me.name || '').split(' ')[0];

    view(ph('Dashboard', (first ? 'Hi ' + esc(first) + ', here’s' : 'Here’s') + ' how the store is doing over the ' + rangeLbl + '.',
      '<div class="seg" role="group" aria-label="Date range">' + [[7, '7 days'], [30, '30 days'], [90, '90 days'], [365, '12 months'], ['all', 'All time']].map(function (r) { return '<button type="button" data-range="' + r[0] + '" class="' + (String(UI.range) === String(r[0]) ? 'on' : '') + '">' + r[1] + '</button>'; }).join('') + '</div>') +
      '<div class="kpis">' +
        kpi('Paid sales', money(sumT(paidCur)), deltaHtml(sumT(paidCur), sumT(paidPrev)) + cmp, 'Orders marked paid, in production, shipped or delivered') +
        kpi('Orders', cur.length, deltaHtml(cur.length, prev.length) + cmp, 'Excludes cancelled and refunded orders') +
        kpi('Average order', cur.length ? money(aov) : '—', deltaHtml(aov, aovP) + cmp) +
        kpi('New customers', newC, deltaHtml(newC, newP) + cmp, 'People whose first order was in this period') +
      '</div>' +
      '<div class="row2"><div class="card"><div class="card-h"><h2>Order value</h2><span class="muted">' + money(sumT(cur)) + ' from ' + cur.length + ' order' + (cur.length === 1 ? '' : 's') + '</span></div>' + chart(cur, days, now) + '</div>' +
      '<div class="card"><div class="card-h"><h2>Needs attention</h2></div><div class="attn">' + attn.map(function (a) {
        return '<a href="#' + a[0] + '"><span class="dot" style="background:' + a[4] + ';color:' + a[5] + '">' + icon(a[3]) + '</span><span>' + a[1] + '</span><b class="num' + (a[2] ? '' : ' zero') + '">' + a[2] + '</b></a>';
      }).join('') + '</div></div></div>' +
      '<div class="row2"><div class="card"><div class="card-h"><h2>Recent orders</h2><a href="#orders" class="btn sm">View all</a></div>' +
        (S.orders.length ? orderTable(S.orders.slice(0, 6), false, true) : emptyState('orders', 'No orders yet', 'Orders placed on the website will show up here.')) + '</div>' +
      '<div class="col"><div class="card"><div class="card-h"><h2>Orders by status</h2><span class="muted">All time</span></div><div class="card-b bars">' +
        (S.orders.length ? ORDER_STATUS.map(function (s) { var n = counts[s[0]] || 0; return '<div class="b-row"><span>' + s[1] + '</span><span class="track"><i style="width:' + (n / maxC * 100) + '%;background:' + COLOR[s[0]] + '"></i></span><b class="num">' + n + '</b></div>'; }).join('') : '<p class="muted" style="margin:0">No orders yet.</p>') +
      '</div></div>' +
      '<div class="card"><div class="card-h"><h2>Top products</h2><span class="muted">' + esc(rangeLbl) + '</span></div><div class="mini-list">' +
        (top.length ? top.map(function (p) { return '<div>' + (p.photo ? '<img class="thumb" src="' + esc(p.photo) + '" alt="">' : '') + '<span><b>' + esc(p.name) + '</b><br><small class="muted">' + p.qty + ' sold</small></span><span class="r strong num">' + money(p.rev) + '</span></div>'; }).join('') : '<div class="muted">No sales in this period.</div>') +
      '</div></div></div></div>' +
      '<div class="card"><div class="card-h"><h2>Recent activity</h2></div>' + (feed.length ? '<ul class="feed">' + feed.map(function (e) {
        var o = orderById[e.order_id];
        return '<li class="k-' + esc(e.type) + '">' + (o ? '<a href="#orders/' + o.id + '"><b>' + esc(o.order_no) + '</b></a> · ' : '') + esc(e.message) + (e.actor ? ' <span class="muted">by ' + esc(e.actor) + '</span>' : '') + '<div class="when">' + ago(e.created_at) + '</div></li>';
      }).join('') + '</ul>' : '<div class="card-b muted">Nothing yet.</div>') + '</div>');
    $$('[data-range]').forEach(function (b) { b.addEventListener('click', function () { var r = b.getAttribute('data-range'); UI.range = r === 'all' ? 'all' : +r; saveUI(); vDashboard(); }); });
    bindRows(); bindChart();
  }
  function kpi(l, v, s, title) { return '<div class="card kpi"' + (title ? ' title="' + esc(title) + '"' : '') + '><div class="k-l">' + l + '</div><div class="k-v num">' + v + '</div><div class="k-s">' + (s || '&nbsp;') + '</div></div>'; }
  function chart(list, days, now) {
    var bucket = days > 120 ? 30 : days > 45 ? 7 : 1, n = Math.ceil(days / bucket), b = [];
    var end = new Date(now); end.setHours(23, 59, 59, 999);
    for (var i = n - 1; i >= 0; i--) { var to = end.getTime() - i * bucket * DAY; b.push({ fr: to - bucket * DAY, to: to, v: 0, c: 0 }); }
    list.forEach(function (o) { var t = D(o.created_at).getTime(); for (var j = 0; j < b.length; j++) if (t > b[j].fr && t <= b[j].to) { b[j].v += o.total; b[j].c++; break; } });
    var max = Math.max.apply(null, b.map(function (x) { return x.v; }).concat([1]));
    var step = Math.pow(10, Math.floor(Math.log10(max))); if (max / step < 3) step /= 2;
    var top = Math.ceil(max / step) * step || 100;
    var W = 720, H = 220, L = 50, B = 24, T = 8, cw = (W - L) / b.length, ch = H - B - T, g = '', lines = 4;
    for (var k = 0; k <= lines; k++) { var y = T + ch - ch * k / lines; g += '<line class="gl" x1="' + L + '" x2="' + W + '" y1="' + y + '" y2="' + y + '"/><text class="yl" x="' + (L - 8) + '" y="' + (y + 4) + '" text-anchor="end">' + money0(top * k / lines) + '</text>'; }
    var lab = function (x) { var d = new Date(x.to); return bucket === 30 ? d.toLocaleDateString('en-US', { month: 'short' }) : d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }); };
    var every = Math.ceil(b.length / 7);
    var bars = b.map(function (x, i) {
      var h = x.v / top * ch, bx = L + i * cw + cw * 0.18, bw = cw * 0.64, hh = Math.max(h, x.v ? 2 : 1);
      var head = bucket === 1 ? new Date(x.to).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' }) : bucket === 7 ? 'Week ending ' + lab(x) : new Date(x.to).toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
      return '<g data-tip="' + esc(head + ' · ' + money(x.v) + ' · ' + x.c + ' order' + (x.c === 1 ? '' : 's')) + '" data-x="' + ((bx + bw / 2) / W) + '" data-y="' + ((T + ch - hh) / H) + '"><rect class="hit" x="' + (L + i * cw) + '" y="' + T + '" width="' + cw + '" height="' + ch + '"/>' +
        '<rect class="bar' + (x.v ? ' has' : '') + '" x="' + bx + '" y="' + (T + ch - hh) + '" width="' + bw + '" height="' + hh + '" rx="2"/></g>' +
        ((b.length - 1 - i) % every === 0 ? '<text class="xl" x="' + (i === b.length - 1 ? W : L + i * cw + cw / 2) + '" y="' + (H - 6) + '" text-anchor="' + (i === b.length - 1 ? 'end' : 'middle') + '">' + lab(x) + '</text>' : '');
    }).join('');
    return '<div class="chart-wrap"><svg class="chart" viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Order value over time">' + g + bars + '</svg><div class="tip" id="tip"></div></div>';
  }
  function bindChart() {
    var tip = $('#tip'), svg = $('.chart'); if (!svg) return;
    $$('g[data-tip]', svg).forEach(function (g) {
      g.addEventListener('mouseenter', function () { var r = svg.getBoundingClientRect(), p = svg.parentElement.getBoundingClientRect(); tip.textContent = g.getAttribute('data-tip'); var half = tip.offsetWidth / 2 + 4; tip.style.left = Math.min(Math.max(r.left - p.left + r.width * g.getAttribute('data-x'), half), p.width - half) + 'px'; tip.style.top = (r.top - p.top + r.height * g.getAttribute('data-y')) + 'px'; tip.classList.add('on'); });
      g.addEventListener('mouseleave', function () { tip.classList.remove('on'); });
    });
  }

  /* ================= orders list ================= */
  function orderTable(list, selectable, compact) {
    return '<div class="tw"><table class="t' + (compact ? ' compact-sm' : '') + '"><thead><tr>' + (selectable ? '<th class="chk"><input type="checkbox" id="chk-all" aria-label="Select all on this page"></th>' : '') +
      '<th>Order</th><th>Date</th><th>Customer</th>' + (compact ? '' : '<th class="hide-sm">Items</th><th>Payment</th>') + '<th>Status</th><th class="r">Total</th></tr></thead><tbody>' +
      list.map(function (o) {
        var n = itemCount(o);
        return '<tr class="link' + (selectable && UI.sel[o.id] ? ' sel' : '') + '" data-href="#orders/' + o.id + '">' + (selectable ? '<td class="chk"><input type="checkbox" data-sel="' + o.id + '"' + (UI.sel[o.id] ? ' checked' : '') + ' aria-label="Select ' + esc(o.order_no) + '"></td>' : '') +
          '<td class="strong nowrap">' + (o.status === 'new' ? '<span class="new-dot" title="New"></span>' : '') + esc(o.order_no) + '</td>' +
          '<td class="nowrap">' + fmtDate(o.created_at) + '<span class="sub">' + ago(o.created_at) + '</span></td>' +
          '<td>' + esc(custName(o)) + '<span class="sub">' + esc(o.city + (o.country && o.country !== 'United States' ? ', ' + o.country : '')) + '</span></td>' +
          (compact ? '' : '<td class="hide-sm">' + n + ' item' + (n === 1 ? '' : 's') + ((o.items || []).some(function (i) { return i.engraving; }) ? '<span class="sub">Engraved</span>' : '') + '</td><td>' + payBadge(o) + '</td>') +
          '<td>' + badge(o.status) + '</td><td class="r strong num nowrap">' + money(o.total) + (o.shipping == null ? '<span class="sub">+ shipping</span>' : '') + '</td></tr>';
      }).join('') + '</tbody></table></div>';
  }
  function bindRows() {
    $$('tr[data-href]').forEach(function (r) { r.addEventListener('click', function (e) { if (e.target.closest('input,a,button')) return; location.hash = r.getAttribute('data-href').slice(1); }); });
  }
  var OTABS = [['all', 'All'], ['new', 'New'], ['quote', 'Needs shipping quote'], ['awaiting_payment', 'Awaiting payment'], ['toship', 'To make & ship'], ['shipped', 'Shipped'], ['delivered', 'Delivered'], ['closed', 'Cancelled / refunded']];
  var OTEST = {
    all: function () { return true; }, new: function (o) { return o.status === 'new'; }, awaiting_payment: function (o) { return o.status === 'awaiting_payment'; },
    quote: function (o) { return o.shipping == null && DEAD.indexOf(o.status) === -1 && PAID.indexOf(o.status) === -1; },
    toship: function (o) { return o.status === 'paid' || o.status === 'in_production'; }, shipped: function (o) { return o.status === 'shipped'; },
    delivered: function (o) { return o.status === 'delivered'; }, closed: function (o) { return DEAD.indexOf(o.status) !== -1; }
  };
  function vOrders() {
    var m = (location.hash.split('?')[1] || '').match(/tab=(\w+)/);
    if (m && OTEST[m[1]]) { UI.ordersTab = m[1]; UI.ordersPage = 1; history.replaceState(null, '', '#orders'); }
    var q = UI.ordersQ.toLowerCase(), now = Date.now();
    var list = S.orders.filter(OTEST[UI.ordersTab] || OTEST.all).filter(function (o) {
      if (UI.ordersRange !== 'all' && now - D(o.created_at) > +UI.ordersRange * DAY) return false;
      return !q || [o.order_no, o.email, custName(o), o.company, o.city, o.country, o.tracking, (o.items || []).map(function (i) { return i.name + ' ' + i.engraving; }).join(' ')].join(' ').toLowerCase().indexOf(q) !== -1;
    });
    var sorts = { new: function (a, b) { return a.created_at < b.created_at ? 1 : -1; }, old: function (a, b) { return a.created_at > b.created_at ? 1 : -1; }, hi: function (a, b) { return b.total - a.total; }, lo: function (a, b) { return a.total - b.total; } };
    list.sort(sorts[UI.ordersSort]);
    var per = 25, pages = Math.max(1, Math.ceil(list.length / per)); UI.ordersPage = Math.min(UI.ordersPage, pages);
    var page = list.slice((UI.ordersPage - 1) * per, UI.ordersPage * per);
    var selIds = Object.keys(UI.sel).filter(function (k) { return UI.sel[k]; });
    view(ph('Orders', S.orders.length + ' order' + (S.orders.length === 1 ? '' : 's') + ' in total', '<button class="btn" id="exp">' + icon('down') + 'Export CSV</button>') +
      '<div class="card"><div class="tabs">' + OTABS.map(function (t) { var c = S.orders.filter(OTEST[t[0]]).length; return '<button type="button" data-tab="' + t[0] + '" class="' + (UI.ordersTab === t[0] ? 'on' : '') + '">' + t[1] + (t[0] === 'all' || c ? '<em>' + c + '</em>' : '') + '</button>'; }).join('') + '</div>' +
      '<div class="toolbar"><div class="search">' + icon('search') + '<input class="input" id="q" type="search" placeholder="Search order #, name, email, city, engraving…" value="' + esc(UI.ordersQ) + '" aria-label="Search orders"></div>' +
        '<select class="input" id="o-range" style="width:auto" aria-label="Date range"><option value="all">Any date</option><option value="7">Last 7 days</option><option value="30">Last 30 days</option><option value="90">Last 90 days</option><option value="365">Last 12 months</option></select>' +
        '<select class="input" id="o-sort" style="width:auto" aria-label="Sort"><option value="new">Newest first</option><option value="old">Oldest first</option><option value="hi">Highest total</option><option value="lo">Lowest total</option></select></div>' +
      (selIds.length ? '<div class="bulk">' + selIds.length + ' selected<select class="input" id="bulk-status" aria-label="New status"><option value="">Change status to…</option>' + ORDER_STATUS.map(function (s) { return '<option value="' + s[0] + '">' + s[1] + '</option>'; }).join('') + '</select><button class="btn sm" id="bulk-apply">Apply</button><button class="btn sm" id="bulk-exp">Export selected</button><button class="btn sm ghost" id="bulk-clear">Clear selection</button></div>' : '') +
      (page.length ? orderTable(page, true) : (S.orders.length ? emptyState('search', 'No orders match', 'Try another search, tab or date range.') : emptyState('orders', 'No orders yet', 'When a customer checks out on the website, the order appears here and you get an email.'))) +
      (list.length > per ? '<div class="pager"><span>' + ((UI.ordersPage - 1) * per + 1) + '–' + Math.min(UI.ordersPage * per, list.length) + ' of ' + list.length + '</span><span class="btns"><button class="btn sm" id="pg-prev"' + (UI.ordersPage === 1 ? ' disabled' : '') + '>' + icon('left', 14) + 'Previous</button><button class="btn sm" id="pg-next"' + (UI.ordersPage === pages ? ' disabled' : '') + '>Next' + icon('right', 14) + '</button></span></div>' : '') +
      '</div>');
    $('#o-range').value = UI.ordersRange; $('#o-sort').value = UI.ordersSort;
    $$('[data-tab]').forEach(function (b) { b.addEventListener('click', function () { UI.ordersTab = b.getAttribute('data-tab'); UI.ordersPage = 1; vOrders(); }); });
    liveSearch('#q', 'ordersQ', function () { UI.ordersPage = 1; vOrders(); });
    $('#o-range').addEventListener('change', function () { UI.ordersRange = this.value; UI.ordersPage = 1; vOrders(); });
    $('#o-sort').addEventListener('change', function () { UI.ordersSort = this.value; vOrders(); });
    if ($('#pg-prev')) { $('#pg-prev').addEventListener('click', function () { UI.ordersPage--; vOrders(); }); $('#pg-next').addEventListener('click', function () { UI.ordersPage++; vOrders(); }); }
    $$('[data-sel]').forEach(function (c) { c.addEventListener('change', function () { UI.sel[c.getAttribute('data-sel')] = c.checked; vOrders(); }); });
    var all = $('#chk-all'); if (all) { all.checked = page.length > 0 && page.every(function (o) { return UI.sel[o.id]; }); all.addEventListener('change', function () { page.forEach(function (o) { UI.sel[o.id] = all.checked; }); vOrders(); }); }
    $('#exp').addEventListener('click', function () { csv(list, ORDER_COLS, 'orders'); });
    if ($('#bulk-apply')) {
      $('#bulk-apply').addEventListener('click', function () {
        var st = $('#bulk-status').value; if (!st) { toast('Choose a status first', true); return; }
        busy(this, api('admin/order/bulk', { ids: selIds.map(Number), status: st })).then(function (r) { toast(r.updated + ' order' + (r.updated === 1 ? '' : 's') + ' updated'); UI.sel = {}; return load(); }, function (e) { toast(e.message, true); });
      });
      $('#bulk-exp').addEventListener('click', function () { csv(S.orders.filter(function (o) { return UI.sel[o.id]; }), ORDER_COLS, 'orders-selected'); });
      $('#bulk-clear').addEventListener('click', function () { UI.sel = {}; vOrders(); });
    }
    bindRows();
  }

  /* ================= order detail ================= */
  function vOrder(id) {
    var o = S.orders.filter(function (x) { return String(x.id) === String(id); })[0];
    if (!o) { view(ph('Order not found', 'It may have been deleted.', '', ['#orders', 'Orders'])); return; }
    var idx = S.orders.indexOf(o), olderO = S.orders[idx + 1], newerO = S.orders[idx - 1];
    var c = findCustomer(o.email) || { orders: [o], spent: o.total };
    var addr = addrLines(o);
    var events = (S.byOrder[o.id] || []).slice().reverse();
    var stepI = STEPS.map(function (s) { return s[0]; }).indexOf(o.status);
    var dead = DEAD.indexOf(o.status) !== -1;
    var stepper = dead ? '<div class="card-b"><span class="muted">This order was ' + lbl(ORDER_STATUS, o.status).toLowerCase() + '. Change the status under Fulfillment to reopen it.</span></div>' :
      '<div class="stepper">' + STEPS.map(function (s, i) { return '<div class="st ' + (i < stepI ? 'done' : i === stepI ? 'cur' : '') + '"><i></i><span>' + s[1] + '</span></div>'; }).join('') + '</div>';
    var nextAction = { new: ['awaiting_payment', 'Confirm & request payment'], awaiting_payment: ['paid', 'Mark as paid'], paid: ['in_production', 'Start production'], in_production: ['shipped', 'Mark as shipped'], shipped: ['delivered', 'Mark as delivered'] }[o.status];

    view('<a class="back" href="#orders">' + icon('left', 15) + 'Orders</a>' +
      '<div class="ph"><div><div class="ph-title"><h1>' + esc(o.order_no) + '</h1>' + payBadge(o) + badge(o.status) + '</div><p>' + fmtDate(o.created_at, true) + ' · Online store</p></div>' +
      '<div class="ph-actions">' +
        '<button class="btn" id="o-email">' + icon('send') + 'Email customer</button>' +
        '<div class="menu-wrap"><button class="btn" data-menu>' + icon('print') + 'Print</button><div class="menu hidden" data-pop><button type="button" id="p-inv">Invoice</button><button type="button" id="p-slip">Packing slip</button></div></div>' +
        '<div class="menu-wrap"><button class="btn" data-menu aria-label="More actions">' + icon('dots') + '</button><div class="menu hidden" data-pop><button type="button" id="o-copy">Copy shipping address</button><button type="button" id="o-csv">Export as CSV</button><hr><button type="button" class="danger" id="o-del">Delete order</button></div></div>' +
        '<button class="btn" id="o-older"' + (olderO ? '' : ' disabled') + ' aria-label="Previous order" title="Previous order">' + icon('left', 15) + '</button><button class="btn" id="o-newer"' + (newerO ? '' : ' disabled') + ' aria-label="Next order" title="Next order">' + icon('right', 15) + '</button>' +
      '</div></div>' +
      '<div class="cols"><div class="col">' +
        '<div class="card"><div class="card-h"><h2>Progress</h2>' + (nextAction ? '<button class="btn primary sm" id="o-next">' + nextAction[1] + '</button>' : '') + '</div>' + stepper + '</div>' +
        '<div class="card"><div class="card-h"><h2>Items</h2><span class="muted">' + itemCount(o) + ' item' + (itemCount(o) === 1 ? '' : 's') + '</span></div>' +
          (o.items || []).map(function (i) {
            return '<div class="line-item">' + (i.photo ? '<img class="thumb lg" src="' + esc(i.photo) + '" alt="">' : '<span class="thumb lg"></span>') + '<div class="li-main"><b>' + esc(i.name) + '</b><small>' + esc(i.color || '') + (i.id && i.id.indexOf('ai-') === 0 ? ' · Designed on site' : '') + '</small>' + (i.engraving ? '<div class="eng">Engraving: “' + esc(i.engraving) + '”</div>' : '') + '</div>' +
              '<div class="li-price"><b class="num">' + money(i.price * i.qty) + '</b><small>' + i.qty + ' × ' + money(i.price) + '</small></div></div>';
          }).join('') +
          '<div class="totals"><div><span class="muted">Subtotal</span><span class="num">' + money(o.subtotal) + '</span></div>' +
          '<div><span class="muted">Shipping</span><span id="ship-cell">' + (o.shipping == null ? '<span class="badge s-awaiting_payment plain">To be quoted</span> ' : '<span class="num">' + (o.shipping === 0 ? 'Free' : money(o.shipping)) + '</span> ') + '<button class="link-btn" id="ship-edit">Edit</button></span></div>' +
          '<div class="grand"><span>Total</span><span class="num">' + money(o.total) + (o.shipping == null ? ' + shipping' : '') + '</span></div></div></div>' +
        '<div class="card"><div class="card-h"><h2>Fulfillment</h2></div><div class="card-b stack">' +
          '<div class="grid2"><label class="field">Status<select id="f-status">' + ORDER_STATUS.map(function (s) { return '<option value="' + s[0] + '"' + (s[0] === o.status ? ' selected' : '') + '>' + s[1] + '</option>'; }).join('') + '</select></label>' +
          '<label class="field">Carrier<input id="f-carrier" list="carriers" value="' + esc(o.carrier || '') + '" placeholder="USPS, UPS, FedEx, DHL…"><datalist id="carriers"><option>USPS</option><option>UPS</option><option>FedEx</option><option>DHL</option></datalist></label></div>' +
          '<label class="field">Tracking number<input id="f-tracking" value="' + esc(o.tracking || '') + '"></label>' +
          (o.paid_at || o.shipped_at ? '<p class="muted" style="margin:0;font-size:13px">' + (o.paid_at ? 'Paid ' + fmtDate(o.paid_at) : '') + (o.paid_at && o.shipped_at ? ' · ' : '') + (o.shipped_at ? 'Shipped ' + fmtDate(o.shipped_at) : '') + '</p>' : '') +
        '</div><div class="card-f"><button class="btn primary" id="f-save">Save</button></div></div>' +
        '<div class="card"><div class="card-h"><h2>Timeline</h2></div>' +
          '<div class="note-form"><input class="input" id="note-in" placeholder="Add a note for your team…" maxlength="2000" aria-label="Note"><button class="btn" id="note-add">Add note</button></div>' +
          (events.length ? '<ul class="feed">' + events.map(function (e) { return '<li class="k-' + esc(e.type) + '">' + esc(e.message) + (e.actor ? ' <span class="muted">· ' + esc(e.actor) + '</span>' : '') + '<div class="when">' + fmtDate(e.created_at, true) + '</div></li>'; }).join('') + '</ul>' : '<div class="card-b muted">No activity yet.</div>') +
        '</div>' +
      '</div><div class="col">' +
        '<div class="card"><div class="card-h"><h2>Customer</h2><a href="#customers/' + encodeURIComponent(o.email) + '" class="link-btn">View profile</a></div><div class="card-b stack">' +
          '<div><b>' + esc(custName(o)) + '</b>' + (o.company ? '<div class="muted">' + esc(o.company) + '</div>' : '') + '<div class="muted" style="font-size:13px">' + c.orders.length + ' order' + (c.orders.length === 1 ? '' : 's') + ' · ' + money(c.spent) + ' spent</div></div>' +
          '<dl class="kv"><dt>Email</dt><dd><a href="mailto:' + esc(o.email) + '">' + esc(o.email) + '</a></dd>' + (o.phone ? '<dt>Phone</dt><dd><a href="tel:' + esc(o.phone) + '">' + esc(o.phone) + '</a></dd>' : '') + '<dt>Newsletter</dt><dd>' + (o.newsletter ? 'Subscribed' : 'No') + '</dd></dl></div></div>' +
        '<div class="card"><div class="card-h"><h2>Shipping address</h2><button class="link-btn" id="o-copy2">Copy</button></div><div class="card-b addr">' + addr.map(esc).join('<br>') + '</div></div>' +
        (o.notes ? '<div class="card"><div class="card-h"><h2>Customer note</h2></div><div class="card-b"><div class="note-box">' + esc(o.notes) + '</div></div></div>' : '') +
        '<div class="card"><div class="card-h"><h2>Internal notes</h2><span class="muted">Only your team sees this</span></div><div class="card-b"><textarea class="input" id="f-notes" rows="4" placeholder="Proof sent, payment link, special requests…" aria-label="Internal notes">' + esc(o.admin_notes || '') + '</textarea></div><div class="card-f"><button class="btn" id="n-save">Save notes</button></div></div>' +
      '</div></div>');

    function save(patch, msg) { return api('admin/order/update', Object.assign({ id: o.id }, patch)).then(function () { toast(msg || 'Saved'); return load(true); }).then(function () { vOrder(o.id); }, function (e) { toast(e.message, true); throw e; }); }
    if (olderO) $('#o-older').addEventListener('click', function () { location.hash = 'orders/' + olderO.id; });
    if (newerO) $('#o-newer').addEventListener('click', function () { location.hash = 'orders/' + newerO.id; });
    if ($('#o-next')) $('#o-next').addEventListener('click', function () {
      var ns = nextAction[0];
      if (ns === 'awaiting_payment' && o.shipping == null) { toast('Set the shipping cost first, then request payment.', true); $('#ship-edit').click(); return; }
      if (ns === 'shipped' && !$('#f-tracking').value.trim()) { toast('Add the carrier and tracking number first.', true); $('#f-tracking').focus(); return; }
      busy(this, save({ status: ns, carrier: $('#f-carrier').value, tracking: $('#f-tracking').value }, 'Marked as ' + lbl(ORDER_STATUS, ns).toLowerCase())).then(function () {
        var fresh = S.orders.filter(function (x) { return x.id === o.id; })[0];
        if (ns === 'awaiting_payment') composeEmail(fresh, 'payment');
        if (ns === 'in_production') composeEmail(fresh, 'production');
        if (ns === 'shipped') composeEmail(fresh, 'shipped');
      }, function () { /* toast already shown */ });
    });
    $('#f-save').addEventListener('click', function () { busy(this, save({ status: $('#f-status').value, carrier: $('#f-carrier').value, tracking: $('#f-tracking').value }, 'Fulfillment saved')).catch(function () { /* shown */ }); });
    $('#n-save').addEventListener('click', function () { busy(this, save({ admin_notes: $('#f-notes').value }, 'Notes saved')).catch(function () { /* shown */ }); });
    $('#note-add').addEventListener('click', function () {
      var t = $('#note-in').value.trim(); if (!t) { $('#note-in').focus(); return; }
      busy(this, api('admin/order/note', { id: o.id, text: t })).then(function () { return load(true); }).then(function () { vOrder(o.id); toast('Note added'); }, function (e) { toast(e.message, true); });
    });
    $('#note-in').addEventListener('keydown', function (e) { if (e.key === 'Enter') $('#note-add').click(); });
    $('#ship-edit').addEventListener('click', function () {
      $('#ship-cell').innerHTML = '<span class="inline-edit"><input class="input" id="ship-in" type="number" min="0" step="0.01" value="' + (o.shipping == null ? '' : o.shipping) + '" placeholder="0.00" aria-label="Shipping cost"><button class="btn sm primary" id="ship-ok">Save</button><button class="btn sm ghost" id="ship-x">Cancel</button></span>';
      $('#ship-in').focus();
      $('#ship-in').addEventListener('keydown', function (e) { if (e.key === 'Enter') $('#ship-ok').click(); });
      $('#ship-ok').addEventListener('click', function () { var v = $('#ship-in').value; busy(this, save({ shipping: v === '' ? null : +v }, 'Shipping updated')).catch(function () { /* shown */ }); });
      $('#ship-x').addEventListener('click', function () { vOrder(o.id); });
    });
    var copy = function () { navigator.clipboard.writeText(addr.join('\n')).then(function () { toast('Address copied'); }, function () { toast('Copy not allowed by the browser', true); }); };
    $('#o-copy').addEventListener('click', copy); $('#o-copy2').addEventListener('click', copy);
    $('#o-csv').addEventListener('click', function () { csv([o], ORDER_COLS, o.order_no); });
    $('#o-email').addEventListener('click', function () { composeEmail(o, o.status === 'new' || o.status === 'awaiting_payment' ? 'payment' : o.status === 'shipped' ? 'shipped' : o.status === 'in_production' || o.status === 'paid' ? 'production' : 'custom'); });
    $('#p-inv').addEventListener('click', function () { printDoc(o, 'invoice'); });
    $('#p-slip').addEventListener('click', function () { printDoc(o, 'slip'); });
    $('#o-del').addEventListener('click', function () {
      confirmBox('Delete order ' + o.order_no + '?', 'This permanently removes the order and its timeline, and it can’t be undone. To keep a record, set the status to Cancelled instead.', 'Delete order',
        function () { return api('admin/order/delete', { id: o.id }).then(function () { toast('Order deleted'); return load(true); }).then(function () { location.hash = 'orders'; }); });
    });
  }

  /* ================= email composer ================= */
  function itemsText(o) { return (o.items || []).map(function (i) { return '- ' + i.qty + ' x ' + i.name + (i.color ? ' (' + i.color + ')' : '') + (i.engraving ? ', engraving "' + i.engraving + '"' : '') + ' — ' + money(i.price * i.qty); }).join('\n'); }
  function templates(o) {
    var store = S.settings.store_name || 'Custom Leather Apron', first = o.first_name;
    var ship = o.shipping == null ? '[SHIPPING COST]' : o.shipping === 0 ? 'Free' : money(o.shipping);
    var total = o.shipping == null ? '[TOTAL]' : money(o.total);
    var engr = (o.items || []).some(function (i) { return i.engraving; });
    return {
      payment: ['Payment link', 'Your order ' + o.order_no + ' — payment link', 'Hi ' + first + ',\n\nThanks for your order ' + o.order_no + '. Here are the details:\n\n' + itemsText(o) + '\n\nSubtotal: ' + money(o.subtotal) + '\nShipping: ' + ship + '\nTotal: ' + total + '\n\n' +
        (engr ? 'Your engraving proof is attached. Please reply to approve it, or tell us what to change.\n\n' : '') + 'You can pay securely here: [PAYMENT LINK]\n\nWe start making your apron as soon as payment is complete.\n\nThank you,\n' + store],
      production: ['In production', 'Your apron is being made — order ' + o.order_no, 'Hi ' + first + ',\n\nWe’ve received your payment for order ' + o.order_no + ' and your apron is now being made.\n\nWe’ll email you the tracking number as soon as it ships.\n\nThank you,\n' + store],
      shipped: ['Shipped', 'Your order ' + o.order_no + ' has shipped', 'Hi ' + first + ',\n\nYour order ' + o.order_no + ' is on its way.\n\n' + (o.carrier ? 'Carrier: ' + o.carrier + '\n' : '') + 'Tracking number: ' + (o.tracking || '[TRACKING NUMBER]') + '\n\nThanks for choosing ' + store + '.\n\n' + store],
      custom: ['Blank', 'About your order ' + o.order_no, 'Hi ' + first + ',\n\n\n\nThank you,\n' + store]
    };
  }
  function composeEmail(o, which, opts) {
    opts = opts || {};
    var T = o ? templates(o) : null;
    if (T && !T[which]) which = 'custom';
    var to = opts.to || o.email;
    modal({ title: opts.title || 'Email ' + (o ? custName(o) : to), wide: true,
      body: (T ? '<div class="tpl" role="group" aria-label="Template">' + Object.keys(T).map(function (k) { return '<button type="button" data-t="' + k + '" class="' + (k === which ? 'on' : '') + '">' + T[k][0] + '</button>'; }).join('') + '</div>' : '') +
        '<label class="field">To<input id="e-to" type="email" value="' + esc(to) + '"></label>' +
        '<label class="field">Subject<input id="e-sub" value="' + esc(T ? T[which][1] : opts.subject || '') + '"></label>' +
        '<label class="field">Message<textarea id="e-body" rows="14">' + esc(T ? T[which][2] : opts.body || '') + '</textarea><small>Sent from ' + esc(S.settings.from_email || '') + ' · replies go to ' + esc(S.settings.reply_to || '') + '. Replace anything in [BRACKETS] before sending.</small></label>',
      foot: '<button type="button" class="btn ghost left" id="e-app">' + icon('ext', 15) + 'Open in my email app</button><button class="btn" data-close>Cancel</button><button class="btn primary" id="e-send">' + icon('send', 15) + 'Send email</button>',
      onOpen: function (m, close) {
        $$('[data-t]', m).forEach(function (b) { b.addEventListener('click', function () { var k = b.getAttribute('data-t'); $$('[data-t]', m).forEach(function (x) { x.classList.toggle('on', x === b); }); $('#e-sub').value = T[k][1]; $('#e-body').value = T[k][2]; }); });
        $('#e-app', m).addEventListener('click', function () { location.href = 'mailto:' + encodeURIComponent($('#e-to').value) + '?subject=' + encodeURIComponent($('#e-sub').value) + '&body=' + encodeURIComponent($('#e-body').value); });
        $('#e-send', m).addEventListener('click', function () {
          var body = $('#e-body').value;
          if (/\[(PAYMENT LINK|TRACKING NUMBER|SHIPPING COST|TOTAL)\]/.test(body + $('#e-sub').value)) { toast('Replace the [PLACEHOLDERS] in the email first.', true); return; }
          busy(this, api('admin/email', { to: $('#e-to').value.trim(), subject: $('#e-sub').value.trim(), body: body, order_id: o ? o.id : null, message_id: opts.message_id || null }))
            .then(function () { close(); toast('Email sent'); return load(true); }).then(function () { if (opts.after) opts.after(); else if (o) vOrder(o.id); }, function (e) { toast(e.message, true); });
        });
      } });
  }

  /* ================= print ================= */
  function printDoc(o, kind) {
    var store = S.settings.store_name || 'Custom Leather Apron', inv = kind === 'invoice', addr = addrLines(o);
    var base = location.origin + location.pathname.replace(/[^/]*$/, '');
    var rows = (o.items || []).map(function (i) { return '<tr><td>' + esc(i.name) + '<div class="s">' + esc(i.color || '') + (i.engraving ? ' · Engraving: “' + esc(i.engraving) + '”' : '') + '</div></td><td class="c">' + i.qty + '</td>' + (inv ? '<td class="r">' + money(i.price) + '</td><td class="r">' + money(i.price * i.qty) + '</td>' : '<td class="c">&#9744;</td>') + '</tr>'; }).join('');
    var html = '<!doctype html><html><head><meta charset="utf-8"><title>' + (inv ? 'Invoice ' : 'Packing slip ') + esc(o.order_no) + '</title><style>' +
      'body{font:13px/1.5 Inter,Arial,sans-serif;color:#111;margin:40px}h1{font-size:22px;margin:0 0 4px}.top{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #111;padding-bottom:16px;margin-bottom:22px}' +
      '.logo{height:56px}.meta{text-align:right}.cols{display:flex;gap:40px;margin-bottom:24px}.cols div{flex:1}h3{font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:#666;margin:0 0 6px}' +
      'table{width:100%;border-collapse:collapse}th{text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:#666;border-bottom:1px solid #111;padding:8px 6px}td{padding:10px 6px;border-bottom:1px solid #ddd;vertical-align:top}.s{color:#666;font-size:12px}.r{text-align:right}.c{text-align:center}' +
      '.tot{margin-left:auto;width:280px;margin-top:14px}.tot div{display:flex;justify-content:space-between;padding:4px 6px}.tot .g{font-weight:700;font-size:15px;border-top:2px solid #111;margin-top:4px;padding-top:8px}.foot{margin-top:40px;color:#666;font-size:12px;border-top:1px solid #ddd;padding-top:12px}' +
      '@media print{body{margin:14mm}}</style></head><body>' +
      '<div class="top"><img class="logo" src="' + base + 'assets/img/logo-dark.webp" alt="' + esc(store) + '"><div class="meta"><h1>' + (inv ? 'Invoice' : 'Packing slip') + '</h1>Order ' + esc(o.order_no) + '<br>' + fmtDate(o.created_at) + (inv ? '<br>' + (PAID.indexOf(o.status) !== -1 ? 'Paid' : 'Payment due') : '') + '</div></div>' +
      '<div class="cols"><div><h3>' + (inv ? 'Bill to' : 'Ship to') + '</h3>' + addr.map(esc).join('<br>') + '<br>' + esc(o.email) + (o.phone ? '<br>' + esc(o.phone) : '') + '</div><div><h3>From</h3>' + esc(store) + '<br>2638 28th St W<br>Rosamond, CA 93560<br>United States<br>' + esc(S.settings.reply_to || '') + '</div></div>' +
      '<table><thead><tr><th>Item</th><th class="c">Qty</th>' + (inv ? '<th class="r">Price</th><th class="r">Amount</th>' : '<th class="c">Packed</th>') + '</tr></thead><tbody>' + rows + '</tbody></table>' +
      (inv ? '<div class="tot"><div><span>Subtotal</span><span>' + money(o.subtotal) + '</span></div><div><span>Shipping</span><span>' + (o.shipping == null ? 'To be quoted' : o.shipping === 0 ? 'Free' : money(o.shipping)) + '</span></div><div class="g"><span>Total</span><span>' + money(o.total) + '</span></div></div>' : '') +
      (o.notes && !inv ? '<p><b>Customer note:</b> ' + esc(o.notes) + '</p>' : '') +
      '<div class="foot">Thank you for your order. Questions? Email ' + esc(S.settings.reply_to || 'sales@customleatherapron.com') + ' or call (424) 531-3585.</div>' +
      '<script>window.onload=function(){setTimeout(function(){window.print()},300)}<\/script></body></html>';
    var w = window.open('', '_blank'); if (!w) { toast('Allow pop-ups for this site to print', true); return; }
    w.document.open(); w.document.write(html); w.document.close();
  }

  /* ================= customers ================= */
  function vCustomers() {
    var q = UI.custQ.toLowerCase();
    var list = S.customers.filter(function (c) { return !q || [c.name, c.email, c.city, c.country, c.phone].join(' ').toLowerCase().indexOf(q) !== -1; });
    var sorts = { recent: function (a, b) { return (a.last || '') < (b.last || '') ? 1 : -1; }, spent: function (a, b) { return b.spent - a.spent; }, orders: function (a, b) { return b.orders.length - a.orders.length; }, name: function (a, b) { return (a.name || a.email).localeCompare(b.name || b.email); } };
    list.sort(sorts[UI.custSort]);
    var buyers = S.customers.filter(function (c) { return c.orders.length; });
    var repeat = buyers.filter(function (c) { return c.orders.length > 1; }).length;
    view(ph('Customers', buyers.length + ' with orders · ' + (S.customers.length - buyers.length) + ' from messages only' + (buyers.length ? ' · ' + Math.round(repeat / buyers.length * 100) + '% ordered more than once' : ''), '<button class="btn" id="exp">' + icon('down') + 'Export CSV</button>') +
      '<div class="card"><div class="toolbar"><div class="search">' + icon('search') + '<input class="input" id="q" type="search" placeholder="Search name, email, city…" value="' + esc(UI.custQ) + '" aria-label="Search customers"></div><span class="spacer"></span>' +
      '<select class="input" id="c-sort" style="width:auto" aria-label="Sort"><option value="recent">Most recent</option><option value="spent">Most spent</option><option value="orders">Most orders</option><option value="name">Name A–Z</option></select></div>' +
      (list.length ? '<div class="tw"><table class="t"><thead><tr><th>Customer</th><th class="hide-sm">Location</th><th class="r">Orders</th><th class="r">Spent</th><th class="hide-sm">Last activity</th></tr></thead><tbody>' + list.map(function (c) {
        return '<tr class="link" data-href="#customers/' + encodeURIComponent(c.email) + '"><td><div style="display:flex;align-items:center;gap:10px"><span class="avatar" style="background:#EDE3DA;color:#5B3A22">' + esc(initials(c.name || c.email)) + '</span><span><b>' + esc(c.name || '—') + '</b><span class="sub">' + esc(c.email) + '</span></span></div></td>' +
          '<td class="hide-sm">' + esc([c.city, c.country].filter(Boolean).join(', ') || '—') + '</td><td class="r num">' + c.orders.length + '</td><td class="r num strong">' + money(c.spent) + '</td><td class="hide-sm">' + (c.last ? ago(c.last) : '—') + (c.sub ? '<span class="sub">Subscriber</span>' : '') + '</td></tr>';
      }).join('') + '</tbody></table></div>' : emptyState('users', S.customers.length ? 'No customers match' : 'No customers yet', S.customers.length ? '' : 'Customers appear here after their first order or message.')) + '</div>');
    $('#c-sort').value = UI.custSort;
    $('#c-sort').addEventListener('change', function () { UI.custSort = this.value; vCustomers(); });
    liveSearch('#q', 'custQ', vCustomers);
    $('#exp').addEventListener('click', function () { csv(list, CUST_COLS, 'customers'); });
    bindRows();
  }
  function vCustomer(email) {
    var c = findCustomer(email);
    if (!c) { view(ph('Customer not found', '', '', ['#customers', 'Customers'])); return; }
    var last = c.orders[0], addr = last ? addrLines(last) : [];
    var live = c.orders.filter(function (o) { return DEAD.indexOf(o.status) === -1; }).length;
    view('<a class="back" href="#customers">' + icon('left', 15) + 'Customers</a>' + ph(esc(c.name || c.email), c.first ? 'First seen ' + fmtDate(c.first) : '', '<button class="btn primary" id="c-email">' + icon('send') + 'Email customer</button>') +
      '<div class="kpis">' + kpi('Total spent', money(c.spent), 'Excludes cancelled and refunded') + kpi('Orders', c.orders.length, c.orders.length ? 'Last ' + ago(c.orders[0].created_at) : 'No orders yet') +
        kpi('Average order', live ? money(c.spent / live) : '—') + kpi('Messages', c.messages.length, c.sub ? 'Newsletter subscriber' : 'Not subscribed') + '</div>' +
      '<div class="cols"><div class="col"><div class="card"><div class="card-h"><h2>Orders</h2></div>' + (c.orders.length ? orderTable(c.orders, false) : '<div class="card-b muted">No orders yet.</div>') + '</div>' +
        '<div class="card"><div class="card-h"><h2>Messages</h2></div><div class="mini-list">' + (c.messages.length ? c.messages.map(function (m) { return '<a href="#messages/' + m.id + '"><span><b>' + esc(m.topic || 'Message') + '</b><br><small class="muted">' + esc((m.message || '').slice(0, 90)) + '</small></span><span class="r">' + badge(m.status, MSG_STATUS) + '<br><small class="muted">' + ago(m.created_at) + '</small></span></a>'; }).join('') : '<div class="muted">No messages.</div>') + '</div></div></div>' +
      '<div class="col"><div class="card"><div class="card-h"><h2>Contact</h2></div><div class="card-b"><dl class="kv"><dt>Email</dt><dd><a href="mailto:' + esc(c.email) + '">' + esc(c.email) + '</a></dd>' + (c.phone ? '<dt>Phone</dt><dd><a href="tel:' + esc(c.phone) + '">' + esc(c.phone) + '</a></dd>' : '') + '<dt>Newsletter</dt><dd>' + (c.sub ? 'Subscribed' : 'No') + '</dd></dl></div></div>' +
        (addr.length ? '<div class="card"><div class="card-h"><h2>Latest shipping address</h2></div><div class="card-b addr">' + addr.map(esc).join('<br>') + '</div></div>' : '') + '</div></div>');
    $('#c-email').addEventListener('click', function () { composeEmail(null, null, { to: c.email, title: 'Email ' + (c.name || c.email), subject: '', body: 'Hi ' + ((c.name || '').split(' ')[0] || 'there') + ',\n\n\n\nThank you,\n' + (S.settings.store_name || 'Custom Leather Apron'), after: function () { vCustomer(email); } }); });
    bindRows();
  }

  /* ================= messages ================= */
  function vMessages(id) {
    var q = UI.msgQ.toLowerCase();
    var counts = { all: S.messages.length }; S.messages.forEach(function (m) { counts[m.status] = (counts[m.status] || 0) + 1; });
    var list = S.messages.filter(function (m) { return (UI.msgTab === 'all' || m.status === UI.msgTab) && (!q || [m.name, m.email, m.topic, m.business, m.message].join(' ').toLowerCase().indexOf(q) !== -1); });
    var m = id ? S.messages.filter(function (x) { return String(x.id) === String(id); })[0] : null;
    view(ph('Messages', counts.new ? counts.new + ' unread' : 'All caught up', '') +
      '<div class="card inbox' + (m ? ' reading' : '') + '"><div class="inbox-list"><div class="tabs">' + [['all', 'All']].concat(MSG_STATUS).map(function (s) { return '<button type="button" data-mt="' + s[0] + '" class="' + (UI.msgTab === s[0] ? 'on' : '') + '">' + s[1] + '<em>' + (counts[s[0]] || 0) + '</em></button>'; }).join('') + '</div>' +
      '<div class="toolbar"><div class="search" style="max-width:none">' + icon('search') + '<input class="input" id="q" type="search" placeholder="Search messages…" value="' + esc(UI.msgQ) + '" aria-label="Search messages"></div></div>' +
      '<div class="inbox-items">' + (list.length ? list.map(function (x) {
        return '<a class="ib' + (x.status === 'new' ? ' unread' : '') + (m && x.id === m.id ? ' on' : '') + '" href="#messages/' + x.id + '"><div class="ib-top"><b>' + esc(x.name) + '</b><span class="muted nowrap">' + ago(x.created_at) + '</span></div><div class="ib-sub">' + esc(x.topic || 'General question') + '</div><div class="ib-prev">' + esc((x.message || '').slice(0, 120)) + '</div></a>';
      }).join('') : emptyState('inbox', S.messages.length ? 'No messages here' : 'No messages yet', S.messages.length ? '' : 'Contact form messages appear here.')) + '</div></div>' +
      '<div class="reader">' + (m ? reader(m) : '<div class="empty" style="margin:auto">' + icon('inbox') + '<b>Select a message</b>Pick a message on the left to read and reply.</div>') + '</div></div>');
    $$('[data-mt]').forEach(function (b) { b.addEventListener('click', function () { UI.msgTab = b.getAttribute('data-mt'); vMessages(id); }); });
    liveSearch('#q', 'msgQ', function () { vMessages(id); });
    if (m) bindReader(m);
  }
  function reader(m) {
    var c = findCustomer(m.email);
    var first = (m.name || '').split(' ')[0] || 'there';
    return '<div class="reader-h"><div style="min-width:0"><a class="back" href="#messages" style="margin-bottom:6px">' + icon('left', 15) + 'Inbox</a><h2>' + esc(m.topic || 'General question') + '</h2>' +
      '<div class="muted" style="margin-top:4px"><b style="color:var(--ink)">' + esc(m.name) + '</b> &lt;<a href="mailto:' + esc(m.email) + '">' + esc(m.email) + '</a>&gt;' + (m.phone ? ' · <a href="tel:' + esc(m.phone) + '">' + esc(m.phone) + '</a>' : '') + ' · ' + fmtDate(m.created_at, true) + '</div>' +
      '<div class="facts">' + (m.business ? '<span>Business: ' + esc(m.business) + '</span>' : '') + (m.quantity ? '<span>Quantity: ' + esc(m.quantity) + '</span>' : '') + (m.order_no ? '<span>Order: ' + esc(m.order_no) + '</span>' : '') + (m.attachment_name ? '<span>Logo file: ' + esc(m.attachment_name) + ' (customer will email it)</span>' : '') + (c && c.orders.length ? '<span><a href="#customers/' + encodeURIComponent(m.email) + '">' + c.orders.length + ' order' + (c.orders.length === 1 ? '' : 's') + ' · ' + money(c.spent) + '</a></span>' : '') + '</div></div>' +
      '<div class="ph-actions" style="align-items:flex-start">' + badge(m.status, MSG_STATUS) + '<select class="input" id="m-status" style="width:auto;height:32px" aria-label="Status">' + MSG_STATUS.map(function (s) { return '<option value="' + s[0] + '"' + (s[0] === m.status ? ' selected' : '') + '>Mark ' + s[1].toLowerCase() + '</option>'; }).join('') + '</select><button class="btn sm danger" id="m-del" aria-label="Delete message" title="Delete">' + icon('trash', 15) + '</button></div></div>' +
      '<div class="reader-b"><div class="msg-body">' + esc(m.message) + '</div>' +
      (m.replies && m.replies.length ? '<div class="thread">' + m.replies.map(function (r) { return '<div class="tm"><div class="meta">Reply by ' + esc(r.by) + ' · ' + fmtDate(r.at, true) + '</div><div class="msg-body" style="font-size:13.5px">' + esc(r.body) + '</div></div>'; }).join('') + '</div>' : '') +
      '<label class="field" style="margin-top:22px">Internal notes<textarea class="input" id="m-notes" rows="2" placeholder="Only your team sees this">' + esc(m.admin_notes || '') + '</textarea></label><button class="btn sm" id="m-nsave" style="margin-top:8px">Save notes</button></div>' +
      '<div class="reply"><label class="field">Reply to ' + esc(m.name) + '<input class="input" id="r-sub" value="' + esc('Re: ' + (m.topic || 'your message')) + '"></label>' +
      '<textarea class="input" id="r-body" rows="6" aria-label="Reply">' + esc('Hi ' + first + ',\n\nThanks for getting in touch.\n\n\n\n' + (S.settings.store_name || 'Custom Leather Apron')) + '</textarea>' +
      '<div style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap"><button type="button" class="btn ghost" id="r-app">' + icon('ext', 15) + 'Open in email app</button><button class="btn primary" id="r-send">' + icon('send', 15) + 'Send reply</button></div></div>';
  }
  function bindReader(m) {
    var upd = function (patch, msg) { return api('admin/message/update', Object.assign({ id: m.id }, patch)).then(function () { toast(msg); return load(true); }).then(function () { vMessages(m.id); }, function (e) { toast(e.message, true); }); };
    $('#m-status').addEventListener('change', function () { upd({ status: this.value }, 'Marked ' + lbl(MSG_STATUS, this.value).toLowerCase()); });
    $('#m-nsave').addEventListener('click', function () { busy(this, upd({ admin_notes: $('#m-notes').value }, 'Notes saved')); });
    $('#m-del').addEventListener('click', function () { confirmBox('Delete this message?', 'The message from ' + esc(m.name) + ' will be permanently deleted.', 'Delete', function () { return api('admin/message/delete', { id: m.id }).then(function () { toast('Message deleted'); return load(true); }).then(function () { location.hash = 'messages'; }); }); });
    $('#r-app').addEventListener('click', function () { location.href = 'mailto:' + encodeURIComponent(m.email) + '?subject=' + encodeURIComponent($('#r-sub').value) + '&body=' + encodeURIComponent($('#r-body').value + '\n\n> ' + (m.message || '').split('\n').join('\n> ')); if (m.status === 'new') upd({ status: 'replied' }, 'Marked replied'); });
    $('#r-send').addEventListener('click', function () {
      var body = $('#r-body').value.trim() + '\n\n> ' + (m.message || '').split('\n').join('\n> ');
      busy(this, api('admin/email', { to: m.email, subject: $('#r-sub').value.trim(), body: body, message_id: m.id })).then(function () { toast('Reply sent'); return load(true); }).then(function () { vMessages(m.id); }, function (e) { toast(e.message, true); });
    });
  }

  /* ================= subscribers ================= */
  function vSubscribers() {
    var q = UI.subQ.toLowerCase(), list = S.subscribers.filter(function (s) { return !q || s.email.toLowerCase().indexOf(q) !== -1; });
    var month = S.subscribers.filter(function (s) { return Date.now() - D(s.created_at) < 30 * DAY; }).length;
    view(ph('Subscribers', S.subscribers.length + ' total · ' + month + ' in the last 30 days', '<button class="btn" id="s-add">' + icon('plus') + 'Add subscriber</button><button class="btn" id="exp">' + icon('down') + 'Export CSV</button>') +
      '<div class="card"><div class="toolbar"><div class="search">' + icon('search') + '<input class="input" id="q" type="search" placeholder="Search email…" value="' + esc(UI.subQ) + '" aria-label="Search subscribers"></div></div>' +
      (list.length ? '<div class="tw"><table class="t"><thead><tr><th>Email</th><th>Source</th><th>Subscribed</th><th></th></tr></thead><tbody>' + list.map(function (s) {
        var c = findCustomer(s.email); if (c && !c.orders.length) c = null;
        return '<tr><td class="strong">' + (c ? '<a href="#customers/' + encodeURIComponent(s.email) + '">' + esc(s.email) + '</a><span class="sub">Customer · ' + money(c.spent) + '</span>' : esc(s.email)) + '</td><td>' + esc(s.source || '—') + '</td><td>' + fmtDate(s.created_at) + '</td><td class="r"><button class="btn sm ghost" data-unsub="' + s.id + '" data-email="' + esc(s.email) + '">Remove</button></td></tr>';
      }).join('') + '</tbody></table></div>' : emptyState('mail', S.subscribers.length ? 'No matches' : 'No subscribers yet', S.subscribers.length ? '' : 'Newsletter sign-ups from the footer and checkout appear here.')) + '</div>');
    liveSearch('#q', 'subQ', vSubscribers);
    $('#exp').addEventListener('click', function () { csv(list, [['email', 'Email'], ['source', 'Source'], ['created_at', 'Subscribed']], 'subscribers'); });
    $('#s-add').addEventListener('click', function () {
      modal({ title: 'Add subscriber', body: '<label class="field">Email<input id="ns-email" type="email"></label><p class="muted" style="margin:0;font-size:13px">Only add people who have asked to hear from you.</p>', foot: '<button class="btn" data-close>Cancel</button><button class="btn primary" id="ns-ok">Add</button>',
        onOpen: function (m, close) { $('#ns-ok', m).addEventListener('click', function () { busy(this, api('admin/subscriber/add', { email: $('#ns-email').value.trim() })).then(function () { close(); toast('Subscriber added'); return load(true); }).then(vSubscribers, function (e) { toast(e.message, true); }); }); } });
    });
    $$('[data-unsub]').forEach(function (b) { b.addEventListener('click', function () { confirmBox('Remove subscriber?', esc(b.getAttribute('data-email')) + ' will be removed from your newsletter list.', 'Remove', function () { return api('admin/subscriber/delete', { id: +b.getAttribute('data-unsub') }).then(function () { toast('Removed'); return load(true); }).then(vSubscribers); }); }); });
  }

  /* ================= products ================= */
  function vProducts() {
    var P = (window.CLA && window.CLA.products) || [], C = (window.CLA && window.CLA.colors) || {};
    var stats = {}; S.orders.filter(function (o) { return DEAD.indexOf(o.status) === -1; }).forEach(function (o) { (o.items || []).forEach(function (i) { var k = i.id && i.id.indexOf('ai-') === 0 ? 'ai' : i.id; stats[k] = stats[k] || { u: 0, r: 0 }; stats[k].u += i.qty; stats[k].r += i.qty * i.price; }); });
    view(ph('Products', P.length + ' products in your catalogue', '<a class="btn" href="shop.html" target="_blank" rel="noopener">' + icon('ext') + 'View shop</a>') +
      '<div class="card" style="margin-bottom:18px"><div class="card-b" style="display:flex;gap:12px;align-items:flex-start">' + icon('tag') + '<div><b>Prices are checked on the server.</b> <span class="muted">Every order is re-priced from this list when it’s placed, so nobody can change a total in their browser. To change a price, photo or description, ask Claude to update the catalogue.</span></div></div></div>' +
      '<div class="card"><div class="tw"><table class="t"><thead><tr><th>Product</th><th class="hide-sm">Category</th><th class="hide-sm">Colours</th><th class="r">Price</th><th class="r">Units sold</th><th class="r">Revenue</th><th></th></tr></thead><tbody>' +
      P.map(function (p) {
        var s = stats[p.id] || { u: 0, r: 0 }, img = p.photo || (p.photos && p.photos[p.color]) || '';
        return '<tr><td><div style="display:flex;align-items:center;gap:12px">' + (img ? '<img class="thumb" src="' + esc(img) + '" alt="">' : '') + '<span><b>' + esc(p.name) + '</b><span class="sub">' + esc(p.id) + '</span></span></div></td><td class="hide-sm">' + esc(p.cat) + '</td>' +
          '<td class="hide-sm"><span style="display:flex;gap:4px">' + (p.colors || [p.color]).map(function (k) { return C[k] ? '<i title="' + esc(C[k].name) + '" style="width:14px;height:14px;border-radius:50%;background:' + C[k].hex + ';box-shadow:0 0 0 1px rgba(0,0,0,.15);display:inline-block"></i>' : ''; }).join('') + '</span></td>' +
          '<td class="r strong">' + (p.price == null ? '<span class="badge s-awaiting_payment plain">Quote only</span>' : money(p.price)) + '</td><td class="r num">' + s.u + '</td><td class="r num">' + money(s.r) + '</td><td class="r"><a class="btn sm" href="product.html?id=' + esc(p.id) + '" target="_blank" rel="noopener">View</a></td></tr>';
      }).join('') +
      (stats.ai ? '<tr><td><b>Designed on site</b><span class="sub">Custom crossback from the design page</span></td><td class="hide-sm">custom</td><td class="hide-sm"></td><td class="r strong">' + money(119) + '</td><td class="r num">' + stats.ai.u + '</td><td class="r num">' + money(stats.ai.r) + '</td><td></td></tr>' : '') +
      '</tbody></table></div><div class="card-f" style="justify-content:flex-start"><span class="muted" style="font-size:13px">Engraving adds $15 per apron. Shipping is free over $99, $10 in the US below that, and quoted for other countries.</span></div></div>');
  }

  /* ================= settings ================= */
  var SET_TABS = [['site', 'Website & SEO'], ['ads', 'Ads & Merchant'], ['store', 'Storefront'], ['contact', 'Contact details'], ['social', 'Social media'], ['pay', 'Payments'], ['email', 'Email'], ['ai', 'AI Studio'], ['alerts', 'Alerts & reviews'], ['account', 'Your account'], ['team', 'Team'], ['data', 'Data & backup']];
  // field helpers: each returns HTML with data-k="<setting key>" so saving can collect them generically
  function fText(k, label, help, o) {
    o = o || {}; var v = S.settings[k] == null ? '' : S.settings[k];
    return '<label class="field">' + label + (o.area ? '<textarea data-k="' + k + '" rows="' + (o.rows || 3) + '"' + (o.ph ? ' placeholder="' + esc(o.ph) + '"' : '') + '>' + esc(v) + '</textarea>'
      : '<input data-k="' + k + '" type="' + (o.type || 'text') + '" value="' + esc(v) + '"' + (o.ph ? ' placeholder="' + esc(o.ph) + '"' : '') + ' autocomplete="off" spellcheck="false">') + (help ? '<small>' + help + '</small>' : '') + '</label>';
  }
  function fSecret(k, label, help) {
    var saved = S.settings._secrets && S.settings._secrets[k];
    return '<label class="field"><span class="lbl-row">' + label + (saved ? '<span class="badge s-paid plain">Saved</span>' : '<span class="badge plain">Not set</span>') + '</span>' +
      '<input data-k="' + k + '" type="password" autocomplete="new-password" spellcheck="false" placeholder="' + (saved ? 'Saved — type a new one to replace it' : 'Paste it here') + '">' + (help ? '<small>' + help + '</small>' : '') + '</label>';
  }
  function fCheck(k, label, help) { return '<label class="check"><input type="checkbox" data-k="' + k + '"' + (S.settings[k] === '1' ? ' checked' : '') + '><span>' + label + (help ? '<small>' + help + '</small>' : '') + '</span></label>'; }
  function fMode(k, label) { var v = S.settings[k] || 'live'; return '<label class="field">' + label + '<select data-k="' + k + '"><option value="live"' + (v === 'live' ? ' selected' : '') + '>Live (real payments)</option><option value="sandbox"' + (v === 'sandbox' ? ' selected' : '') + '>Sandbox (testing)</option></select></label>'; }
  function imgSrc(v) { return v ? (/^https?:/.test(v) ? v : v) : ''; }
  function fImage(k, label, help, val) {
    var v = val != null ? val : (S.settings[k] || '');
    return '<div class="field img-field" data-img="' + esc(k) + '"><span>' + label + '</span><div class="img-row"><div class="img-prev">' + (v ? '<img src="' + esc(imgSrc(v)) + '" alt="">' : '<span>No image</span>') + '</div>' +
      '<div class="img-act"><input type="hidden" data-k="' + esc(k) + '" value="' + esc(v) + '"><input type="file" accept="image/jpeg,image/png,image/webp,image/gif" hidden>' +
      '<button type="button" class="btn sm" data-pick>Choose image</button> <button type="button" class="btn sm ghost" data-clear' + (v ? '' : ' disabled') + '>Clear</button>' + (help ? '<small>' + help + '</small>' : '') + '</div></div></div>';
  }
  function card(title, inner, foot, intro) { return '<div class="card"><div class="card-h"><h2>' + title + '</h2></div><div class="card-b stack">' + (intro ? '<p class="muted" style="margin:0;font-size:13.5px">' + intro + '</p>' : '') + inner + '</div>' + (foot ? '<div class="card-f">' + foot + '</div>' : '') + '</div>'; }
  function copyRow(label, val) { return '<div class="field"><span>' + label + '</span><div class="copy-row"><input class="input" readonly value="' + esc(val) + '"><button type="button" class="btn sm" data-copy="' + esc(val) + '">Copy</button></div></div>'; }
  var SAVE = '<button class="btn primary" data-save>Save settings</button>';
  function siteBase() { return (S.settings.site_url || location.origin).replace(/\/$/, ''); }

  function setBody(sec) {
    var st = S.settings, base = siteBase();
    if (sec === 'site') return card('Website', fText('site_url', 'Website address', 'Used in Google, social sharing, the sitemap and the Merchant feed. Example: https://customleatherapron.us', { type: 'url' }) +
        fText('blocked_countries', 'Block countries', 'Two-letter codes separated by commas, e.g. <code>CN, RU</code>. Visitors from these countries see a “not available” page. This dashboard is never blocked. People using a VPN can get around it.', { ph: 'CN, RU' }) +
        fImage('social_image', 'Social sharing image', 'Shown when your site is shared on Facebook, WhatsApp, X, etc. Best size 1200 × 630.'), SAVE) +
      card('Search engines & analytics', '<div class="grid2">' + fText('gsc_code', 'Google Search Console code', 'Only the code from the HTML tag (content="…"), not the whole tag.') + fText('bing_code', 'Bing Webmaster code', 'The content value of the msvalidate.01 tag.') + '</div>' +
        '<div class="grid2">' + fText('ga4_id', 'Google Analytics 4 ID', 'Looks like G-XXXXXXXXXX.', { ph: 'G-' }) + fText('gtm_id', 'Google Tag Manager ID', 'Looks like GTM-XXXXXXX. Optional.', { ph: 'GTM-' }) + '</div>' +
        '<p class="muted" style="margin:0;font-size:13px">Facebook, Instagram, Pinterest and other social links are under <a href="#settings/social">Social media</a>.</p>' +
        '<p class="muted" style="margin:0;font-size:13px">Your sitemap is at <a href="' + esc(base) + '/sitemap.xml" target="_blank" rel="noopener">' + esc(base) + '/sitemap.xml</a>. Submit it in Search Console and Bing Webmaster Tools.</p>', SAVE);

    if (sec === 'ads') {
      var feed = base + '/feeds/google-merchant.xml';
      var chk = [[/^https:/.test(base), 'Website uses HTTPS'], [!!st.site_url, 'Website address is set'], [!!(st.contact_email && st.contact_phone), 'Email and phone shown on the site'], [!!st.contact_address, 'Business address shown on the site'], [!!st.merchant_verify, 'Merchant Center verification code saved'], [true, 'Product photos are in the feed']];
      return card('Meta (Facebook & Instagram)', fText('meta_pixel', 'Meta Pixel ID', 'Numbers only. Tracks page views, add to cart, leads and purchases.'), SAVE) +
        card('Google Ads', '<div class="grid2">' + fText('gads_id', 'Google Ads ID', 'Looks like AW-123456789.', { ph: 'AW-' }) + fText('gads_label', 'Conversion label', 'From the purchase conversion action (the part after the slash).') + '</div>', SAVE) +
        card('Google Merchant Center', '<div class="grid2">' + fText('merchant_id', 'Merchant Center ID', 'Numbers only, shown top-right in Merchant Center.') + fText('merchant_verify', 'Website verification code', 'The content value of the google-site-verification tag Merchant Center gives you.') + '</div>' +
          '<div class="note-box"><b>What to do in Merchant Center</b><ol><li>Paste your verification code above and save, then click <i>Verify</i> in Merchant Center → Business info → Website.</li><li>Go to Products → Feeds → Add feed, choose <i>Scheduled fetch</i> and paste this link:</li></ol>' + copyRow('Product feed link', feed) +
          '<ol start="3"><li>Set the fetch to daily. Prices, photos and colours update automatically when the catalogue changes.</li></ol></div>' +
          '<div><b style="font-size:13px">Checklist</b><ul class="checklist">' + chk.map(function (c) { return '<li class="' + (c[0] ? 'ok' : 'no') + '">' + (c[0] ? '✓' : '•') + ' ' + c[1] + '</li>'; }).join('') + '</ul></div>' +
          '<p class="muted" style="margin:0;font-size:13px">Purchases and leads are reported to Meta, Google Analytics and Google Ads once per order, so refreshing the thank-you page won’t count twice.</p>', SAVE);
    }

    if (sec === 'store') {
      var P = (window.CLA && window.CLA.products) || [], C = (window.CLA && window.CLA.colors) || {}, ov = {};
      try { ov = JSON.parse(st.product_photos || '{}') || {}; } catch (e) { ov = {}; }
      return card('Announcement bar', fText('announce_title', 'Bold headline', 'Short, e.g. “Free US shipping”.') + fText('announce_text', 'Text', 'e.g. “on orders over $99 · Hand-made in California”.') + fCheck('announce_hide', 'Hide the announcement bar'), SAVE) +
        card('Home page banner', '<div class="grid2">' + fImage('banner_desktop', 'Desktop image', 'Wide image, about 1920 × 900.') + fImage('banner_mobile', 'Mobile image', 'Tall image, about 900 × 1200. Optional.') + '</div>' +
          fText('banner_alt', 'Image description (alt text)', 'Describe the photo for Google and screen readers, e.g. “Brown leather apron hanging in a workshop”.'), SAVE, 'Leave both empty to keep the current banner.') +
        card('Product photos', '<div class="photo-grid">' + P.map(function (p) {
          return (p.colors || [p.color]).map(function (c) {
            var key = p.id + ':' + c, def = (p.photos && p.photos[c]) || p.photo || '';
            return '<div class="photo-item">' + fImage('pp:' + key, esc(p.name) + ' — ' + esc((C[c] && C[c].name) || c), '', ov[key] || '').replace('<span>No image</span>', def ? '<img src="' + esc(def) + '" alt="" style="opacity:.55">' : '<span>No image</span>') + '</div>';
          }).join('');
        }).join('') + '</div>', SAVE, 'Replace the photo shown for any product colour. Leave it empty to keep the original photo (shown faded).');
    }

    if (sec === 'contact') return card('Contact details', '<div class="grid2">' + fText('contact_email', 'Email', '', { type: 'email' }) + fText('contact_phone', 'Phone') + '</div>' +
        fText('contact_address', 'Address', 'Shown in the footer, the contact page and to Google.') +
        fText('whatsapp', 'WhatsApp number', 'With country code, e.g. +1 424 531 3585. Leave empty to hide.') +
        '<div class="grid2">' + fText('phone_hours', 'Phone hours', '', { ph: 'Mon–Fri, 9am–5pm PT' }) + fText('email_hours', 'Email hours', '', { ph: 'We reply within 24 hours' }) + '</div>', SAVE, 'These update every page of the website when you save.');

    if (sec === 'social') {
      var cur = socialSplit();
      return card('Social media pages', SOCIALS.map(function (x) {
        return '<label class="field">' + x[1] + '<input data-soc="' + x[0] + '" type="url" value="' + esc(cur.known[x[0]] || '') + '" placeholder="' + esc(x[2]) + '" autocomplete="off" spellcheck="false"></label>';
      }).join('') + '<p class="muted" style="margin:0;font-size:13px">Paste the full link to your page. Leave a box empty to hide that icon. Filled-in pages appear as icons in the footer of every page and tell Google these pages are yours.</p>', SAVE);
    }

    if (sec === 'pay') {
      var on = st._payments || [], names = { stripe: 'Stripe', square: 'Square', paypal: 'PayPal', later: 'Pay later' };
      return card('Payment methods at checkout', fCheck('pay_stripe', 'Show Stripe (cards, Apple Pay, Google Pay)') + fCheck('pay_square', 'Show Square') + fCheck('pay_paypal', 'Show PayPal') + fCheck('pay_later', 'Show “Pay later” (we email a payment link)') +
          '<p style="margin:0;font-size:13.5px"><b>Live at checkout now:</b> ' + (on.length ? on.map(function (m) { return names[m]; }).join(', ') : '<span class="muted">none — orders are placed and you send payment links by email</span>') + '</p>' +
          '<p class="muted" style="margin:0;font-size:13px">A method only appears once it’s switched on <i>and</i> its keys are saved below.</p>' +
          (st.last_payment_error ? '<div class="note-box err"><b>Last payment error</b><br>' + esc(st.last_payment_error) + '</div>' : ''), SAVE) +
        card('Stripe', fSecret('stripe_secret', 'Secret key', 'Starts with sk_live_ (or sk_test_ for testing). Stripe → Developers → API keys.') + fSecret('stripe_webhook_secret', 'Webhook signing secret', 'Starts with whsec_. Optional but recommended.') +
          copyRow('Webhook address (event: checkout.session.completed)', base + '/api/?r=stripe/webhook'), SAVE) +
        card('Square', fSecret('square_token', 'Access token', 'Square Developer → your app → Credentials.') + '<div class="grid2">' + fText('square_location', 'Location ID') + fMode('square_mode', 'Mode') + '</div>' +
          fSecret('square_webhook_key', 'Webhook signature key', 'Optional but recommended.') + copyRow('Webhook address (event: payment.updated)', base + '/api/?r=square/webhook'), SAVE) +
        card('PayPal', fSecret('paypal_client_id', 'Client ID', 'PayPal Developer → Apps & Credentials.') + fSecret('paypal_secret', 'Secret') + fMode('paypal_mode', 'Mode') +
          '<p class="muted" style="margin:0;font-size:13px">PayPal needs no webhook: the payment is captured when the customer returns to your site.</p>', SAVE) +
        card('Pay later', fText('paylater_text', 'Instructions shown at checkout', 'e.g. “We’ll email you a secure payment link after we confirm your engraving.”', { area: 1 }) +
          fText('payment_instructions', 'Payment note in the order confirmation email', '', { area: 1 }), SAVE);
    }

    if (sec === 'email') return card('Store emails', fText('store_name', 'Store name') +
        '<div class="grid2">' + fText('notify_email', 'Send alerts to', 'New orders and messages are emailed here.', { type: 'email' }) + fText('reply_to', 'Customer replies go to', 'The Reply-To on emails.', { type: 'email' }) + '</div>' +
        fText('from_email', 'Send emails from', 'Use an address on your domain (e.g. orders@customleatherapron.us) so emails don’t land in spam.', { type: 'email' }) +
        fCheck('notify_orders', 'Email me when a new order comes in') + fCheck('notify_messages', 'Email me when someone sends a message') + fCheck('customer_confirmation', 'Send customers an order confirmation', 'Lists their items and totals, and explains how payment works.'), SAVE) +
      card('SMTP (recommended)', '<div class="grid2">' + fText('smtp_host', 'SMTP host', '', { ph: 'mail.customleatherapron.us' }) + fText('smtp_port', 'Port', '465 (SSL) or 587 (STARTTLS).') + '</div>' +
        '<div class="grid2">' + fText('smtp_user', 'Username', 'Usually the full email address.') + fSecret('smtp_pass', 'Password') + '</div>' +
        '<p class="muted" style="margin:0;font-size:13px">Create the mailbox in your hosting panel (Email), then enter its details here. Without SMTP the server’s built-in mail is used, which often lands in spam.</p>',
        '<button class="btn" data-save="test">Save and send test email</button>' + SAVE, 'Sends your store emails through a real mailbox so they reach the inbox.');

    if (sec === 'ai') return card('AI Studio', fCheck('ai_enabled', 'Turn on AI previews on the “Design with AI” page', 'Visitors describe their apron (and can upload a logo) and get a realistic preview image.') +
        fSecret('openai_key', 'OpenAI API key', 'platform.openai.com → API keys. Each preview costs about $0.04–0.19 on your OpenAI account.') +
        fText('ai_model', 'Image model', 'Default: gpt-image-1.') +
        '<div class="grid2">' + fText('ai_per_visitor', 'Previews per visitor per day', 'Default 4.') + fText('ai_per_day', 'Previews per day for all visitors', 'Default 100. Keeps your OpenAI bill under control.') + '</div>' +
        '<p class="muted" style="margin:0;font-size:13px">When it’s off, or no key is saved, the page uses the free built-in designer instead.</p>', SAVE);

    if (sec === 'alerts') return card('Order alerts', fText('alert_webhook', 'Webhook URL (Slack, Discord or Zapier)', 'We post a short message here for every new order, paid order and message. Optional.', { ph: 'https://hooks.slack.com/…' }), SAVE) +
      card('Reviews', fText('reviews_name', 'Reviews button text', 'e.g. “Read our reviews”.') + fText('reviews_link', 'Reviews link', 'Any page with your reviews.') +
        '<div class="grid2">' + fText('trustpilot_link', 'Trustpilot link') + fText('google_reviews_link', 'Google reviews link') + '</div>', SAVE, 'Links appear in the footer of every page.');

    if (sec === 'account') return '<div class="card"><div class="card-h"><h2>Your account</h2></div><div class="card-b"><dl class="kv"><dt>Name</dt><dd>' + esc(S.me.name || '—') + '</dd><dt>Email</dt><dd>' + esc(S.me.email) + '</dd><dt>Last sign-in</dt><dd>' + (S.me.last_login ? fmtDate(S.me.last_login, true) : '—') + '</dd></dl></div></div>' +
      '<div class="card"><div class="card-h"><h2>Change password</h2></div><form class="card-b stack" id="pw-form"><input type="email" autocomplete="username" value="' + esc(S.me.email) + '" hidden>' +
        '<label class="field">Current password<input id="pw-cur" type="password" autocomplete="current-password" required></label>' +
        '<div class="grid2"><label class="field">New password<input id="pw-new" type="password" autocomplete="new-password" required minlength="10"><small>At least 10 characters, with letters and a number.</small></label><label class="field">Confirm new password<input id="pw-new2" type="password" autocomplete="new-password" required></label></div>' +
        '<div><button class="btn primary" type="submit">Update password</button></div></form></div>';
    if (sec === 'team') return '<div class="card"><div class="card-h"><h2>People with access</h2><button class="btn sm" id="t-add">' + icon('plus', 14) + 'Add person</button></div><div class="tw"><table class="t"><thead><tr><th>Name</th><th>Email</th><th>Last sign-in</th><th></th></tr></thead><tbody>' +
        S.admins.map(function (a) { var me = +a.id === +S.me.id; return '<tr><td class="strong">' + esc(a.name || '—') + (me ? ' <span class="badge plain">You</span>' : '') + '</td><td>' + esc(a.email) + '</td><td>' + (a.last_login ? ago(a.last_login) : 'Never') + '</td><td class="r">' + (me ? '' : '<button class="btn sm ghost" data-rm="' + a.id + '" data-email="' + esc(a.email) + '">Remove</button>') + '</td></tr>'; }).join('') +
      '</tbody></table></div></div>';
    if (sec === 'data') return '<div class="card"><div class="card-h"><h2>Export</h2></div><div class="card-b stack"><p class="muted" style="margin:0">Download your data as spreadsheets or a full backup. It’s stored on your own hosting, outside the public website folder.</p>' +
        '<div style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn" id="x-orders">' + icon('down') + 'Orders CSV</button><button class="btn" id="x-cust">' + icon('down') + 'Customers CSV</button><button class="btn" id="x-subs">' + icon('down') + 'Subscribers CSV</button><a class="btn primary" href="api/?r=admin/export">' + icon('down') + 'Full backup (JSON)</a></div></div></div>' +
      card('Website files', '<p class="muted" style="margin:0;font-size:13.5px">Saving settings updates the website automatically. If you re-upload the site files, press this once to apply your settings again.</p>', '<button class="btn" id="x-pub">Re-apply settings to website</button>');
    return '';
  }

  var SOCIALS = [['facebook', 'Facebook', 'https://www.facebook.com/yourpage'], ['instagram', 'Instagram', 'https://www.instagram.com/yourpage'], ['pinterest', 'Pinterest', 'https://www.pinterest.com/yourpage'],
    ['tiktok', 'TikTok', 'https://www.tiktok.com/@yourpage'], ['youtube', 'YouTube', 'https://www.youtube.com/@yourchannel'], ['x.com', 'X (Twitter)', 'https://x.com/yourpage'], ['linkedin', 'LinkedIn', 'https://www.linkedin.com/company/yourpage']];
  function socialSplit() {
    var known = {}, other = [];
    String(S.settings.social_links || '').split(/\s+/).filter(Boolean).forEach(function (u) {
      var l = u.toLowerCase(), k = SOCIALS.filter(function (x) { return l.indexOf(x[0]) !== -1 || (x[0] === 'x.com' && l.indexOf('twitter.com') !== -1); })[0];
      if (k && !known[k[0]]) known[k[0]] = u; else other.push(u);
    });
    return { known: known, other: other };
  }
  function uploadImage(file) {
    var fd = new FormData(); fd.append('file', file);
    return fetch('api/?r=admin/upload', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF': CSRF }, body: fd })
      .then(function (r) { return r.json().catch(function () { throw new Error('Upload failed. Please try a smaller image.'); }); })
      .then(function (j) { if (!j.ok) throw new Error(j.error || 'Upload failed'); return j.path; });
  }
  var FIELD_NAMES = { site_url: 'Website address', blocked_countries: 'Block countries', ga4_id: 'Google Analytics ID', gtm_id: 'Tag Manager ID', gads_id: 'Google Ads ID', meta_pixel: 'Meta Pixel ID', merchant_id: 'Merchant Center ID', social_links: 'Social media links (check each link is a full web address)', smtp_port: 'Port', smtp_host: 'SMTP host', contact_email: 'Email', alert_webhook: 'Webhook URL (must start with https://)', square_location: 'Location ID', ai_per_visitor: 'Previews per visitor', ai_per_day: 'Previews per day', gsc_code: 'Search Console code', bing_code: 'Bing code', merchant_verify: 'Verification code', gads_label: 'Conversion label', reviews_link: 'Reviews link', trustpilot_link: 'Trustpilot link', google_reviews_link: 'Google reviews link', reply_to: 'Reply-To email', notify_email: 'Alerts email', from_email: 'From email' };

  function vSettings(sec) {
    sec = sec || 'site';
    if (sec === 'store' && !window.CLA) sec = 'site';
    var known = SET_TABS.some(function (t) { return t[0] === sec; }); if (!known) sec = 'site';
    view(ph('Settings', '', '<a class="btn" href="index.html" target="_blank" rel="noopener">' + icon('ext') + 'View website</a>') + '<div class="set-grid"><nav class="set-nav" aria-label="Settings sections">' + SET_TABS.map(function (t) { return '<a href="#settings/' + t[0] + '" class="' + (sec === t[0] ? 'on' : '') + '">' + t[1] + '</a>'; }).join('') + '</nav><div class="set-sec">' + setBody(sec) + '</div></div>');
    var root = $('.set-sec');

    // image pickers
    $$('.img-field', root).forEach(function (f) {
      var hid = $('input[type=hidden]', f), file = $('input[type=file]', f), prev = $('.img-prev', f), clr = $('[data-clear]', f), pick = $('[data-pick]', f), orig = prev.innerHTML;
      pick.addEventListener('click', function () { file.click(); });
      file.addEventListener('change', function () {
        if (!file.files[0]) return;
        busy(pick, uploadImage(file.files[0])).then(function (path) { hid.value = path; prev.innerHTML = '<img src="' + esc(path) + '" alt="">'; clr.disabled = false; toast('Image uploaded — press Save to use it'); }, function (e) { toast(e.message, true); });
        file.value = '';
      });
      clr.addEventListener('click', function () { hid.value = ''; prev.innerHTML = /^pp:/.test(hid.getAttribute('data-k')) && /<img/.test(orig) && !/opacity/.test(orig) ? '<span>Original photo</span>' : (/opacity/.test(orig) ? orig : '<span>No image</span>'); clr.disabled = true; });
    });
    $$('[data-copy]', root).forEach(function (b) { b.addEventListener('click', function () { var v = b.getAttribute('data-copy'); (navigator.clipboard ? navigator.clipboard.writeText(v) : Promise.reject()).then(function () { toast('Copied'); }, function () { b.previousSibling.select(); document.execCommand('copy'); toast('Copied'); }); }); });

    $$('[data-save]', root).forEach(function (b) {
      b.addEventListener('click', function () {
        var data = {}, pp = null;
        $$('[data-k]', root).forEach(function (el) {
          var k = el.getAttribute('data-k'), v = el.type === 'checkbox' ? el.checked : el.value.trim();
          if (/^pp:/.test(k)) { pp = pp || {}; if (v) pp[k.slice(3)] = v; return; }
          if (el.type === 'password' && !v) return; // keep the saved secret
          data[k] = v;
        });
        if (pp) data.product_photos = pp;
        var socs = $$('[data-soc]', root);
        if (socs.length) {
          var links = socs.map(function (el) { var v = el.value.trim(); if (v && !/^https?:\/\//i.test(v)) v = 'https://' + v.replace(/^\/+/, ''); return v.replace(/^http:\/\//i, 'https://'); }).filter(Boolean);
          data.social_links = links.concat(socialSplit().other).join('\n');
        }
        var test = b.getAttribute('data-save') === 'test';
        busy(b, api('admin/settings', data)).then(function (r) {
          S.settings = r.settings;
          if (r.invalid && r.invalid.length) { toast('Please check: ' + r.invalid.map(function (k) { return FIELD_NAMES[k] || k; }).join(', '), true); return; }
          var f = r.published && r.published.failed && r.published.failed.length;
          toast(f ? 'Saved, but ' + f + ' website file(s) could not be updated' : 'Saved — website updated', !!f);
          $$('input[type=password][data-k]', root).forEach(function (el) { el.value = ''; });
          if (test) return busy(b, api('admin/test_email', {})).then(function (t) { toast('Test email sent to ' + t.to + ' via ' + t.via); }, function (e) { toast(e.message, true); });
          vSettings(sec);
        }, function (e) { toast(e.message, true); });
      });
    });

    if (sec === 'account') $('#pw-form').addEventListener('submit', function (e) {
      e.preventDefault();
      if ($('#pw-new').value !== $('#pw-new2').value) { toast('The new passwords don’t match', true); return; }
      busy($('button[type=submit]', this), api('admin/password', { current: $('#pw-cur').value, new: $('#pw-new').value })).then(function () { toast('Password updated'); vSettings('account'); }, function (x) { toast(x.message, true); });
    });
    if (sec === 'team') {
      $('#t-add').addEventListener('click', function () {
        modal({ title: 'Give someone access', body: '<div class="grid2"><label class="field">Name<input id="na-name"></label><label class="field">Email<input id="na-email" type="email"></label></div><label class="field">Temporary password<input id="na-pw" type="text" autocomplete="off"><small>Share it with them privately. They can change it under Your account.</small></label>',
          foot: '<button class="btn" data-close>Cancel</button><button class="btn primary" id="na-ok">Add person</button>',
          onOpen: function (m, close) {
            var chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            $('#na-pw', m).value = Array.prototype.map.call(crypto.getRandomValues(new Uint8Array(10)), function (b) { return chars[b % chars.length]; }).join('') + (crypto.getRandomValues(new Uint8Array(1))[0] % 90 + 10);
            $('#na-ok', m).addEventListener('click', function () { busy(this, api('admin/admins/add', { name: $('#na-name').value.trim(), email: $('#na-email').value.trim(), password: $('#na-pw').value })).then(function () { close(); toast('Access added'); return load(true); }).then(function () { vSettings('team'); }, function (e) { toast(e.message, true); }); });
          } });
      });
      $$('[data-rm]').forEach(function (b) { b.addEventListener('click', function () { confirmBox('Remove access?', esc(b.getAttribute('data-email')) + ' will no longer be able to sign in.', 'Remove', function () { return api('admin/admins/remove', { id: +b.getAttribute('data-rm') }).then(function () { toast('Access removed'); return load(true); }).then(function () { vSettings('team'); }); }); }); });
    }
    if (sec === 'data') {
      $('#x-orders').addEventListener('click', function () { csv(S.orders, ORDER_COLS, 'orders'); });
      $('#x-cust').addEventListener('click', function () { csv(S.customers, CUST_COLS, 'customers'); });
      $('#x-subs').addEventListener('click', function () { csv(S.subscribers, [['email', 'Email'], ['source', 'Source'], ['created_at', 'Subscribed']], 'subscribers'); });
      $('#x-pub').addEventListener('click', function () { busy(this, api('admin/publish', {})).then(function (r) { toast('Website updated (' + r.published.updated.length + ' files)'); }, function (e) { toast(e.message, true); }); });
    }
  }

  /* ================= boot ================= */
  function boot() {
    if (/github\.io$/.test(location.hostname) || location.protocol === 'file:') { showAuth('offline'); return; }
    api('admin/session').then(function (r) {
      CSRF = r.csrf;
      if (r.admin) start(); else showAuth(r.needs_setup ? 'setup' : 'login');
    }, function () { showAuth('offline'); $('#auth-offline').textContent = 'The store server isn’t responding right now. Please try again in a minute.'; });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
  // quietly check for new orders and messages every 2 minutes
  setInterval(function () {
    if ($('#app').classList.contains('hidden') || $('.modal-bg') || document.visibilityState !== 'visible' || /INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) return;
    var before = S.orders.length + S.messages.length;
    load(true).then(function () { if (S.orders.length + S.messages.length > before) { toast('New activity'); route(); } }, function () { /* offline, try later */ });
  }, 120000);
})();
