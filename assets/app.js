/* AnasSrvc UI behaviour: sidebar, soft page navigation, toasts, loading buttons, modals, dropdowns. No dependencies. */
(function () {
  'use strict';
  var d = document, root = d.documentElement;
  var $ = function (s, r) { return (r || d).querySelector(s); };
  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---- Sidebar ---- */
  function closeSide() { root.classList.remove('sidebar-open'); }
  function toggleSide() {
    if (innerWidth >= 1200) {
      root.classList.toggle('sidebar-collapsed');
      try { localStorage.setItem('side', root.classList.contains('sidebar-collapsed') ? '0' : '1'); } catch (e) {}
    } else root.classList.toggle('sidebar-open');
  }

  /* ---- Toasts ---- */
  function initToasts() {
    d.querySelectorAll('.toast:not([data-init])').forEach(function (t) {
      t.setAttribute('data-init', '1');
      var ms = t.classList.contains('error') ? 7000 : 4500;
      var timer = setTimeout(function () { hide(t); }, ms);
      t.addEventListener('mouseenter', function () { clearTimeout(timer); });
    });
  }
  function hide(t) { t.classList.add('hide'); setTimeout(function () { t.remove(); }, 260); }

  /* ---- Soft page navigation (keeps sidebar, falls back to normal navigation on any problem) ---- */
  var bar = $('.nav-progress'), seq = 0;
  function progress(on) {
    if (!bar) return;
    bar.classList.remove('on', 'done');
    if (on) { void bar.offsetWidth; bar.classList.add('on'); } else { bar.classList.add('done'); }
  }
  function canSoftNav(a, e) {
    if (e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return false;
    if ((a.target && a.target !== '_self') || a.hasAttribute('download') || a.hasAttribute('data-no-pjax')) return false;
    var u = new URL(a.href, location.href);
    if (u.origin !== location.origin || !/^https?:$/.test(u.protocol)) return false;
    if (/\/(download|logout)\.php$/.test(u.pathname)) return false;
    if (u.pathname === location.pathname && u.search === location.search && u.hash) return false;
    return true;
  }
  function wait(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
  var skeleton = '<div class="skeleton" style="height:42px;width:40%;margin-bottom:18px"></div><div class="cards"><div class="skeleton" style="height:150px"></div><div class="skeleton" style="height:150px"></div><div class="skeleton" style="height:150px"></div></div>';

  async function go(url, push) {
    var main = $('#page');
    if (!main) { location.href = url; return; }
    var id = ++seq, loading = true, t0 = Date.now();
    progress(true);
    if (!reduce) main.classList.add('page-leaving');
    setTimeout(function () { if (loading && id === seq) main.innerHTML = skeleton; }, 450);
    var res, html;
    try {
      res = await fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'softnav' } });
      if (!/text\/html/.test(res.headers.get('content-type') || '')) throw 0;
      html = await res.text();
    } catch (e) { location.href = url; return; }
    loading = false;
    if (id !== seq) return;
    var doc = new DOMParser().parseFromString(html, 'text/html'), next = doc.querySelector('#page');
    if (!next) { location.href = url; return; }
    await wait(Math.max(0, (reduce ? 0 : 150) - (Date.now() - t0)));
    if (id !== seq) return;
    var hash = new URL(url, location.href).hash;       // fetch drops the #section, keep it
    if (push) history.pushState({}, '', res.url.split('#')[0] + hash);          // update URL first so relative links/images resolve correctly
    d.title = doc.title;
    ['.side-nav', '.side-foot', '.bar-title', '.toast-stack'].forEach(function (s) {
      var a = $(s), b = doc.querySelector(s); if (a && b) a.innerHTML = b.innerHTML;
    });
    main.innerHTML = next.innerHTML;
    main.classList.remove('page-leaving');
    main.style.animation = 'none'; void main.offsetWidth; main.style.animation = '';
    closeSide(); initToasts(); progress(false);
    initReveal();
    labelTables();
    if (!scrollToHash(hash)) scrollTo(0, 0);
  }

  /* ---- Sidebar tabs jump to their section; cards replay their entrance when scrolled into view ---- */
  function scrollToHash(h) {
    var el = h && d.getElementById(decodeURIComponent(h.slice(1)));
    if (el) el.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth' });
    return !!el;
  }
  function samePage(u) {
    var p = function (x) { return x.replace(/index\.php$/, ''); };
    return u.origin === location.origin && p(u.pathname) === p(location.pathname) && u.search === location.search;
  }
  var seen = 'IntersectionObserver' in window && new IntersectionObserver(function (list) {
    list.forEach(function (en) { en.target.classList.toggle('in', en.isIntersecting); });
  }, { threshold: 0.15 });
  function labelTables() {
    d.querySelectorAll('table').forEach(function (t) {
      var heads = [].map.call(t.querySelectorAll('th'), function (h) { return h.textContent.trim(); });
      if (!heads.length) return;
      t.classList.add('stack');
      t.querySelectorAll('tr').forEach(function (r) { [].forEach.call(r.querySelectorAll('td'), function (c, i) { c.setAttribute('data-label', heads[i] || ''); }); });
    });
  }
  function initReveal() { if (seen) d.querySelectorAll('.sec').forEach(function (s) { seen.observe(s); }); }

  d.addEventListener('click', function (e) {
    var t = e.target;
    if (t.closest('[data-theme-toggle]')) { var th = root.dataset.theme === 'dark' ? 'light' : 'dark'; root.dataset.theme = th; try { localStorage.setItem('theme', th); } catch (x) {} return; }
    if (t.closest('[data-side-toggle]')) { toggleSide(); return; }
    if (t.closest('[data-side-close]')) { closeSide(); return; }
    var x = t.closest('.toast-x'); if (x) { hide(x.closest('.toast')); return; }
    var mo = t.closest('[data-modal-open]');
    if (mo) { var m = d.getElementById(mo.getAttribute('data-modal-open')); if (m) m.classList.add('open'); return; }
    var mc = t.closest('[data-modal-close]');
    if (mc || (t.classList && t.classList.contains('modal-backdrop'))) { (t.closest('.modal-backdrop') || {classList:{remove:function(){}}}).classList.remove('open'); return; }
    var dd = t.closest('[data-dropdown]');
    d.querySelectorAll('.dropdown.open').forEach(function (o) { if (!dd || o !== dd.closest('.dropdown')) o.classList.remove('open'); });
    if (dd) { dd.closest('.dropdown').classList.toggle('open'); return; }
    var a = t.closest('a[href]');
    if (a && a.hash && !e.defaultPrevented && !e.button && !e.ctrlKey && !e.metaKey && !e.shiftKey && a.target !== '_blank') {
      var u = new URL(a.href, location.href);
      if (samePage(u) && scrollToHash(u.hash)) { e.preventDefault(); if (u.hash !== location.hash) history.pushState({}, '', u.hash); closeSide(); return; }
    }
    if (a && canSoftNav(a, e)) { e.preventDefault(); go(a.href, true); }
  });
  addEventListener('popstate', function () { go(location.href, false); });
  d.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    closeSide(); d.querySelectorAll('.modal-backdrop.open,.dropdown.open').forEach(function (o) { o.classList.remove('open'); });
  });

  /* ---- Loading state on submit buttons (button stays enabled so its name/value is still posted) ---- */
  d.addEventListener('submit', function (e) {
    var f = e.target;
    if (e.defaultPrevented) return;
    if (f.dataset.sending) { e.preventDefault(); return; }
    f.dataset.sending = '1';
    var b = e.submitter || f.querySelector('button.btn');
    if (b && b.classList.contains('btn')) b.classList.add('is-loading');
  });
  addEventListener('pageshow', function () {
    d.querySelectorAll('.is-loading').forEach(function (b) { b.classList.remove('is-loading'); });
    d.querySelectorAll('form[data-sending]').forEach(function (f) { delete f.dataset.sending; });
  });

  initToasts();
  initReveal();
  labelTables();
  // close a desktop dropdown after choosing a link
  d.addEventListener('click', function (e) { if (e.target.closest('.side-link') && d.activeElement) d.activeElement.blur(); });
})();
