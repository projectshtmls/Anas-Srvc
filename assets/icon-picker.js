/* Lucide icon picker for the admin: search (Arabic/English), preview, colour, size. Works with soft navigation (delegated events). */
(function () {
  'use strict';
  var d = document, base = null, idx = null, ar = null, loading = null;
  var popular = ['graduation-cap','book-open','notebook-pen','file-text','presentation','code-xml','laptop','smartphone','globe','database','server','wrench','palette','pen-tool','image','sparkles','lightbulb','rocket','briefcase','building-2','chart-column','shopping-cart','credit-card','badge-check','shield-check','lock','zap','clock','star','heart','handshake','headset','message-circle','mail','phone','users','search','clipboard-list','clipboard-check','package-check','list-checks','calculator','languages','megaphone','share-2','camera','video','award','target','layers','layout-grid','layout-dashboard','folder','calendar','bell','info','circle-check','circle-help'];
  function root(el) { return el.closest('.icon-field'); }
  function url(n) { return base + 'assets/lucide/' + n + '.svg'; }
  function load(f) {
    if (idx) return Promise.resolve();
    if (!base) { var l = d.querySelector('link[href$="assets/theme.css"]'); base = l ? l.href.replace('assets/theme.css', '') : ''; }
    return loading || (loading = Promise.all([fetch(base + 'assets/lucide/index.json').then(function (r) { return r.json(); }), fetch(base + 'assets/lucide/ar.json').then(function (r) { return r.json(); })]).then(function (a) { idx = a[0]; ar = a[1]; }));
  }
  function mask(el, n) { el.style.webkitMaskImage = el.style.maskImage = 'url(' + url(n) + ')'; }
  function setIcon(f, n) {
    f.querySelector('input[name$="icon"]').value = n;
    var p = f.querySelector('.if-preview'), lc = p.querySelector('.lc');
    if (!lc) { p.querySelector('.service-icon').classList.remove('has-img'); p.querySelector('.service-icon').innerHTML = '<i class="lc"></i>'; lc = p.querySelector('.lc'); }
    mask(lc, n); applyStyle(f);
  }
  function applyStyle(f) {
    var lc = f.querySelector('.if-preview .lc'); if (!lc) return;
    var size = +f.querySelector('input[type=range]').value, col = f.querySelector('input[name$="icon_color"]').value;
    lc.style.width = lc.style.height = size + 'px'; lc.style.color = col || '';
    f.querySelector('.if-preview .service-icon').style.setProperty('--box', (size + 28) + 'px'); f.querySelector('.if-size').textContent = size;
  }
  function render(f, q) {
    var grid = f.querySelector('.if-grid'), cur = f.querySelector('input[name$="icon"]').value, list;
    q = (q || '').trim().toLowerCase();
    if (!q) list = popular.filter(function (n) { return idx[n] !== undefined; });
    else {
      list = Object.keys(idx).filter(function (n) { return n.indexOf(q) > -1 || idx[n].indexOf(q) > -1 || (ar[n] && ar[n].indexOf(q) > -1); });
      list.sort(function (a, b) { return (a.indexOf(q) === 0 ? 0 : 1) - (b.indexOf(q) === 0 ? 0 : 1) || a.length - b.length; });
    }
    grid.innerHTML = '';
    list.slice(0, 120).forEach(function (n) {
      var b = d.createElement('button'); b.type = 'button'; b.className = 'if-cell' + (n === cur ? ' sel' : ''); b.title = n; b.dataset.icon = n;
      var i = d.createElement('i'); i.className = 'lc'; i.style.width = i.style.height = '22px'; mask(i, n); b.appendChild(i); grid.appendChild(b);
    });
    if (!list.length) grid.innerHTML = '<p class="if-note">لا توجد نتائج. جرّب كلمة أخرى (مثل: book, code, مستند).</p>';
  }
  d.addEventListener('click', function (e) {
    var t = e.target, f = t.closest && root(t); if (!f) return;
    if (t.closest('.if-open')) { var pop = f.querySelector('.if-pop'); pop.hidden = !pop.hidden; if (!pop.hidden) load().then(function () { render(f, ''); f.querySelector('.if-search').focus(); }); return; }
    var c = t.closest('.if-cell'); if (c) { setIcon(f, c.dataset.icon); f.querySelectorAll('.if-cell').forEach(function (x) { x.classList.toggle('sel', x === c); }); return; }
    if (t.closest('.if-color-reset')) { f.querySelector('input[name$="icon_color"]').value = ''; applyStyle(f); }
  });
  d.addEventListener('input', function (e) {
    var t = e.target, f = t.closest && root(t); if (!f) return;
    if (t.classList.contains('if-search')) { load().then(function () { render(f, t.value); }); }
    else if (t.classList.contains('if-color')) { f.querySelector('input[name$="icon_color"]').value = t.value; applyStyle(f); }
    else if (t.type === 'range') applyStyle(f);
  });
  d.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.classList && e.target.classList.contains('if-search')) e.preventDefault(); });
})();
