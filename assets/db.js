/* Custom Leather Apron — sends orders, messages and newsletter sign-ups to the store's own server (api/).
   On a copy of the site without the server (e.g. GitHub Pages) it reports live=false and the pages fall back to email. */
(function () {
  'use strict';
  var LIVE = /^https?:$/.test(location.protocol) && !/github\.io$/.test(location.hostname);

  function post(route, data) {
    if (!LIVE) return Promise.reject(new Error('offline'));
    return fetch('api/?r=' + route, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data), credentials: 'same-origin' })
      .then(function (r) {
        return r.json().catch(function () { var e = new Error('Server error'); e.status = r.status; throw e; }).then(function (j) {
          if (!j.ok) { var e = new Error(j.error || 'Request failed'); e.status = r.status; throw e; }
          return j;
        });
      });
  }

  window.CLADB = {
    live: LIVE,
    notifyEmail: 'sales@customleatherapron.com',
    submitOrder: function (o) { return post('order', o); },
    submitMessage: function (m) { return post('message', m); },
    subscribe: function (email, source) { return post('subscribe', { email: email, source: source || 'footer' }); }
  };
})();
