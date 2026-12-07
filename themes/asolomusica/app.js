/* Asolo Musica — interazioni del tema */
(function () {
  'use strict';
  var $  = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var CFG = window.AM || {};
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var body = document.body;

  /* ---------- Header on scroll ---------- */
  var header = $('.site-header');
  if (header) {
    var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 40); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* ---------- Menu mobile ---------- */
  var burger = $('.burger'), nav = $('#main-nav'), backdrop = $('.nav-backdrop');
  var openNav = function (open) {
    body.classList.toggle('nav-open', open);
    if (burger) burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (backdrop) backdrop.hidden = !open;
    if (open && nav) { var f = $('a, button', nav); if (f) f.focus(); }
  };
  if (burger) burger.addEventListener('click', function () { openNav(!body.classList.contains('nav-open')); });
  if (backdrop) backdrop.addEventListener('click', function () { openNav(false); });
  $$('.nav-close').forEach(function (b) { b.addEventListener('click', function () { openNav(false); if (burger) burger.focus(); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && body.classList.contains('nav-open')) openNav(false); });
  $$('.sub-toggle').forEach(function (t) {
    t.addEventListener('click', function () {
      var li = t.parentNode, open = !li.classList.contains('is-open');
      li.classList.toggle('is-open', open);
      t.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });
  if (nav) nav.addEventListener('click', function (e) {
    var a = e.target.closest('a[href*="#"]');
    if (a && body.classList.contains('nav-open')) openNav(false);
  });

  /* ---------- Parallax hero ---------- */
  var hero = $('.hero[data-parallax]');
  var layers = hero ? $$('.layer', hero) : [];
  if (!reduce && layers.length) {
    var ticking = false;
    var parallax = function () {
      var y = window.scrollY;
      if (y < window.innerHeight * 1.2) {
        layers.forEach(function (l) { l.style.transform = 'translate3d(0,' + (y * parseFloat(l.dataset.speed || 0)) + 'px,0)'; });
      }
      ticking = false;
    };
    window.addEventListener('scroll', function () { if (!ticking) { requestAnimationFrame(parallax); ticking = true; } }, { passive: true });
  }

  /* ---------- Countdown ---------- */
  var cd = $('.countdown');
  if (cd) {
    var target = new Date(cd.dataset.target).getTime();
    var pad = function (n) { return (n < 10 ? '0' : '') + n; };
    var out = { d: $('[data-cd="d"]', cd), h: $('[data-cd="h"]', cd), m: $('[data-cd="m"]', cd), s: $('[data-cd="s"]', cd) };
    var tick = function () {
      var diff = Math.max(0, target - Date.now());
      var d = Math.floor(diff / 864e5); diff -= d * 864e5;
      var h = Math.floor(diff / 36e5);  diff -= h * 36e5;
      var m = Math.floor(diff / 6e4);   diff -= m * 6e4;
      var s = Math.floor(diff / 1e3);
      out.d.textContent = pad(d); out.h.textContent = pad(h); out.m.textContent = pad(m); out.s.textContent = pad(s);
    };
    if (!isNaN(target)) { tick(); setInterval(tick, 1000); }
  }

  /* ---------- Reveal on scroll ---------- */
  var reveals = $$('.reveal');
  if (body.classList.contains('no-reveal') || !('IntersectionObserver' in window)) {
    reveals.forEach(function (el) { el.classList.add('in'); });
  } else {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });
    reveals.forEach(function (el, i) { el.style.transitionDelay = (i % 4) * 70 + 'ms'; io.observe(el); });
  }

  /* ---------- Counters ---------- */
  var animateCount = function (el) {
    var end = parseInt(el.dataset.count, 10) || 0, suffix = el.dataset.suffix || '';
    if (reduce) { el.textContent = end + suffix; return; }
    var dur = 1600, t0 = performance.now();
    var step = function (t) {
      var p = Math.min(1, (t - t0) / dur), eased = 1 - Math.pow(1 - p, 3);
      el.textContent = Math.round(end * eased) + (p === 1 ? suffix : '');
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  };
  var counters = $$('[data-count]');
  if ('IntersectionObserver' in window) {
    var cio = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { animateCount(en.target); cio.unobserve(en.target); } });
    }, { threshold: 0.6 });
    counters.forEach(function (c) { cio.observe(c); });
  } else counters.forEach(animateCount);

  /* ---------- Filtri calendario (uno per ogni blocco) ---------- */
  $$('.events-browser').forEach(function (box) {
    var list = $('.events', box);
    if (!list) return;
    var cards = $$('.event', list), empty = $('.events-empty', list);
    var state = { month: 'all', rassegna: 'all' };
    var apply = function () {
      var visible = 0;
      cards.forEach(function (c) {
        var ok = (state.month === 'all' || c.dataset.month === state.month) &&
                 (state.rassegna === 'all' || c.dataset.rassegna === state.rassegna);
        c.classList.toggle('is-hidden', !ok);
        if (ok) { visible++; c.classList.add('in'); }
      });
      if (empty) empty.hidden = visible > 0;
    };
    $$('.month', box).forEach(function (btn) {
      btn.addEventListener('click', function () {
        $$('.month', box).forEach(function (b) { b.classList.toggle('is-active', b === btn); });
        state.month = btn.dataset.month;
        apply();
      });
    });
    $$('.chip', box).forEach(function (btn) {
      btn.addEventListener('click', function () {
        $$('.chip', box).forEach(function (b) { b.classList.toggle('is-active', b === btn); });
        state.rassegna = btn.dataset.filter;
        apply();
      });
    });
    $$('.view-toggle button', box).forEach(function (btn) {
      btn.addEventListener('click', function () {
        $$('.view-toggle button', box).forEach(function (b) { b.classList.toggle('is-active', b === btn); });
        list.dataset.view = btn.dataset.view;
        try { localStorage.setItem('am-view', btn.dataset.view); } catch (e) {}
      });
    });
    try {
      var saved = localStorage.getItem('am-view');
      if (saved && $('.view-toggle', box)) { var b = $('.view-toggle button[data-view="' + saved + '"]', box); if (b) b.click(); }
    } catch (e) {}
  });

  /* ---------- Toast ---------- */
  var toast = $('#toast'), tt;
  var showToast = function (msg) {
    if (!toast) return;
    toast.textContent = msg;
    toast.classList.add('show');
    clearTimeout(tt);
    tt = setTimeout(function () { toast.classList.remove('show'); }, 3000);
  };

  /* ---------- Aggiungi al calendario (.ics) ---------- */
  var esc = function (s) { return String(s || '').replace(/\\/g, '\\\\').replace(/[,;]/g, function (m) { return '\\' + m; }).replace(/\n/g, '\\n'); };
  var stamp = function () { return new Date().toISOString().replace(/[-:]/g, '').replace(/\.\d{3}/, ''); };
  $$('.js-ics').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var d = btn.dataset, tz = CFG.tz || 'Europe/Rome', allday = d.icsAllday === '1';
      var start = allday ? ';VALUE=DATE:' + d.icsStart.slice(0, 8) : ';TZID=' + tz + ':' + d.icsStart;
      var end   = allday ? ';VALUE=DATE:' + d.icsEnd.slice(0, 8)   : ';TZID=' + tz + ':' + d.icsEnd;
      var ics = [
        'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//' + (CFG.site || 'Asolo Musica') + '//IT', 'CALSCALE:GREGORIAN',
        'BEGIN:VEVENT',
        'UID:' + d.icsStart + '-' + Math.random().toString(36).slice(2, 8) + '@' + (CFG.host || 'asolomusica.com'),
        'DTSTAMP:' + stamp(),
        'DTSTART' + start,
        'DTEND' + end,
        'SUMMARY:' + esc(d.icsTitle),
        'LOCATION:' + esc(d.icsLoc),
        'DESCRIPTION:' + esc(d.icsDesc + (d.icsUrl ? '\n' + d.icsUrl : '')),
        'URL:' + (d.icsUrl || ''),
        'END:VEVENT', 'END:VCALENDAR'
      ].join('\r\n');
      var blob = new Blob([ics], { type: 'text/calendar;charset=utf-8' });
      var a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = (d.icsTitle || 'concerto').toLowerCase().replace(/[^a-z0-9]+/g, '-').slice(0, 40) + '-' + d.icsStart.slice(0, 8) + '.ics';
      document.body.appendChild(a); a.click(); a.remove();
      setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
      showToast(CFG.icsToast || 'Evento scaricato');
    });
  });

  /* ---------- Calcolatore Art Bonus ---------- */
  var calc = $('.support-calc');
  if (calc) {
    var dono = $('#dono', calc), credito = $('#credito', calc);
    var pct = parseFloat(calc.dataset.percent || CFG.percent || 65);
    var fmt = new Intl.NumberFormat('it-IT', { style: 'currency', currency: 'EUR', maximumFractionDigits: 0 });
    var run = function () { if (credito) credito.textContent = fmt.format(Math.max(0, parseFloat(dono.value) || 0) * pct / 100); };
    if (dono) { dono.addEventListener('input', run); run(); }
  }

  /* ---------- Newsletter (modulo del tema) ---------- */
  var form = $('#nl-form');
  if (form) form.addEventListener('submit', function (e) {
    var msg = $('.nl-msg', form), email = $('input[type=email]', form), priv = $('.nl-privacy input', form);
    msg.hidden = false;
    if (!email.checkValidity() || !email.value) { e.preventDefault(); msg.textContent = CFG.nlErrMail; msg.classList.add('err'); return; }
    if (!priv.checked) { e.preventDefault(); msg.textContent = CFG.nlErrPriv; msg.classList.add('err'); return; }
    msg.classList.remove('err');
    if (form.dataset.real === '1') return; // invio reale al servizio configurato
    e.preventDefault();
    msg.textContent = CFG.nlOk;
    form.reset();
  });
})();
