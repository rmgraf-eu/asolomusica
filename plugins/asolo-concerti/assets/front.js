/* Asolo Concerti — sito pubblico.
 * Con il tema Asolo Musica (window.AM presente) filtri e .ics li gestisce il tema;
 * qui restano i conti alla rovescia multipli e la lista d'attesa. */
(function () {
  'use strict';
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var CFG = window.ACF || {};
  var hasTheme = !!window.AM;

  /* Conti alla rovescia (tutti, anche più di uno per pagina) */
  $$('.countdown[data-target]').forEach(function (cd, i) {
    if (hasTheme && i === 0 && !cd.classList.contains('ac-countdown')) return; // il primo lo gestisce il tema
    var target = new Date(cd.dataset.target).getTime();
    if (isNaN(target)) return;
    var pad = function (n) { return (n < 10 ? '0' : '') + n; };
    var q = function (k) { return cd.querySelector('[data-cd="' + k + '"]'); };
    var tick = function () {
      var diff = Math.max(0, target - Date.now());
      var d = Math.floor(diff / 864e5); diff -= d * 864e5;
      var h = Math.floor(diff / 36e5); diff -= h * 36e5;
      var m = Math.floor(diff / 6e4); diff -= m * 6e4;
      var s = Math.floor(diff / 1e3);
      q('d').textContent = pad(d); q('h').textContent = pad(h); q('m').textContent = pad(m); q('s').textContent = pad(s);
    };
    tick(); setInterval(tick, 1000);
  });

  /* Lista d'attesa: blocca invii doppi */
  $$('.ac-wl-form').forEach(function (f) {
    f.addEventListener('submit', function () {
      var b = f.querySelector('button[type=submit]');
      if (b) { b.disabled = true; b.textContent = 'Invio…'; }
    });
  });

  /* Locandina in un riquadro sopra la pagina (lightbox) */
  var lb = null, lastFocus = null;
  var closeLb = function () { if (!lb) return; lb.classList.remove('is-open'); document.body.classList.remove('ac-lb-open'); setTimeout(function () { if (lb) { lb.remove(); lb = null; } }, 250); if (lastFocus) lastFocus.focus(); };
  document.addEventListener('click', function (e) {
    var t = e.target.closest('.js-ac-lightbox');
    if (!t || !t.dataset.full) return;
    e.preventDefault();
    lastFocus = t;
    lb = document.createElement('div');
    lb.className = 'ac-lightbox';
    lb.setAttribute('role', 'dialog'); lb.setAttribute('aria-modal', 'true'); lb.setAttribute('aria-label', 'Locandina');
    var html = '<div class="ac-lb-inner"><button type="button" class="ac-lb-close" aria-label="Chiudi">&times;</button>'
      + '<img src="' + t.dataset.full.replace(/"/g, '&quot;') + '" alt="">'
      + '<div class="ac-lb-bar"><span class="ac-lb-title"></span>'
      + (t.dataset.pdf ? '<a class="ac-lb-pdf" href="' + t.dataset.pdf.replace(/"/g, '&quot;') + '" target="_blank" rel="noopener" download>Scarica PDF</a>' : '')
      + '</div></div>';
    lb.innerHTML = html;
    lb.querySelector('.ac-lb-title').textContent = t.dataset.title || '';
    document.body.appendChild(lb);
    document.body.classList.add('ac-lb-open');
    requestAnimationFrame(function () { lb.classList.add('is-open'); });
    lb.querySelector('.ac-lb-close').focus();
    lb.addEventListener('click', function (ev) { if (ev.target === lb || ev.target.closest('.ac-lb-close')) closeLb(); });
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeLb(); });

  if (hasTheme) return;

  /* ---- Senza il tema: filtri, vista, .ics ---- */
  $$('.reveal').forEach(function (el) { el.classList.add('in'); });

  $$('.events-browser').forEach(function (box) {
    var list = box.querySelector('.events'); if (!list) return;
    var cards = $$('.event', list), empty = list.querySelector('.events-empty');
    var st = { month: 'all', r: 'all' };
    var apply = function () {
      var v = 0;
      cards.forEach(function (c) {
        var ok = (st.month === 'all' || c.dataset.month === st.month) && (st.r === 'all' || c.dataset.rassegna === st.r);
        c.classList.toggle('is-hidden', !ok); if (ok) v++;
      });
      if (empty) empty.hidden = v > 0;
    };
    $$('.month', box).forEach(function (b) { b.addEventListener('click', function () { $$('.month', box).forEach(function (x) { x.classList.toggle('is-active', x === b); }); st.month = b.dataset.month; apply(); }); });
    $$('.chip', box).forEach(function (b) { b.addEventListener('click', function () { $$('.chip', box).forEach(function (x) { x.classList.toggle('is-active', x === b); }); st.r = b.dataset.filter; apply(); }); });
    $$('.view-toggle button', box).forEach(function (b) { b.addEventListener('click', function () { $$('.view-toggle button', box).forEach(function (x) { x.classList.toggle('is-active', x === b); }); list.dataset.view = b.dataset.view; }); });
  });

  var toast = document.getElementById('toast');
  if (!toast) { toast = document.createElement('div'); toast.id = 'toast'; toast.className = 'toast'; document.body.appendChild(toast); }
  var show = function (m) { toast.textContent = m; toast.classList.add('show'); setTimeout(function () { toast.classList.remove('show'); }, 3000); };
  var esc = function (s) { return String(s || '').replace(/\\/g, '\\\\').replace(/[,;]/g, function (m) { return '\\' + m; }).replace(/\n/g, '\\n'); };

  $$('.js-ics').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var d = btn.dataset, tz = CFG.tz || 'Europe/Rome', all = d.icsAllday === '1';
      var ics = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Asolo Concerti//IT', 'BEGIN:VEVENT',
        'UID:' + d.icsStart + '-' + Math.random().toString(36).slice(2, 8) + '@' + (CFG.host || 'asolomusica.com'),
        'DTSTAMP:' + new Date().toISOString().replace(/[-:]/g, '').replace(/\.\d{3}/, ''),
        'DTSTART' + (all ? ';VALUE=DATE:' + d.icsStart.slice(0, 8) : ';TZID=' + tz + ':' + d.icsStart),
        'DTEND' + (all ? ';VALUE=DATE:' + d.icsEnd.slice(0, 8) : ';TZID=' + tz + ':' + d.icsEnd),
        'SUMMARY:' + esc(d.icsTitle), 'LOCATION:' + esc(d.icsLoc), 'DESCRIPTION:' + esc(d.icsDesc + '\n' + (d.icsUrl || '')),
        'URL:' + (d.icsUrl || ''), 'END:VEVENT', 'END:VCALENDAR'].join('\r\n');
      var a = document.createElement('a');
      a.href = URL.createObjectURL(new Blob([ics], { type: 'text/calendar;charset=utf-8' }));
      a.download = 'concerto-' + d.icsStart.slice(0, 8) + '.ics';
      document.body.appendChild(a); a.click(); a.remove();
      show(CFG.toast || 'Evento scaricato');
    });
  });
})();
