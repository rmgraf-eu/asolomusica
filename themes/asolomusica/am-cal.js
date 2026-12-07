/* Calendario completo: i filtri cambiano i risultati senza ricaricare la pagina.
 * Carica la stessa pagina con i nuovi filtri, sostituisce solo il calendario
 * e aggiorna l'indirizzo (si può condividere e il tasto Indietro funziona).
 * Senza JavaScript i filtri funzionano lo stesso, ricaricando la pagina. */
(function () {
  'use strict';
  var root = document.querySelector('.cal');
  if (!root || !window.fetch || !window.DOMParser || !history.pushState) return;
  var host = root.parentNode, ctrl = null;

  var esc = function (s) { return String(s || '').replace(/\\/g, '\\\\').replace(/[,;]/g, function (m) { return '\\' + m; }).replace(/\n/g, '\\n'); };

  var view = function () { try { return localStorage.getItem('am-view'); } catch (e) { return null; } };

  // Rende "vivo" il calendario appena inserito: animazioni, vista griglia/elenco, .ics.
  var wire = function (box) {
    Array.prototype.forEach.call(box.querySelectorAll('.reveal'), function (el) { el.classList.add('in'); });
    var list = box.querySelector('.events'), v = view();
    if (list && v) {
      list.dataset.view = v;
      Array.prototype.forEach.call(box.querySelectorAll('.view-toggle button'), function (b) { b.classList.toggle('is-active', b.dataset.view === v); });
    }
    Array.prototype.forEach.call(box.querySelectorAll('.js-ics'), function (b) { b.setAttribute('data-am-fresh', '1'); });
  };

  var load = function (url, push) {
    if (ctrl) ctrl.abort();
    ctrl = window.AbortController ? new AbortController() : null;
    var cur = document.querySelector('.cal');
    cur.classList.add('is-loading');
    cur.setAttribute('aria-busy', 'true');
    fetch(url, { credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined, headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var fresh = doc.querySelector('.cal');
        if (!fresh) throw new Error('no-cal');
        cur.parentNode.replaceChild(fresh, cur);
        wire(fresh);
        if (push) history.pushState({ amCal: 1 }, '', url);
        var top = fresh.getBoundingClientRect().top;
        if (top < 0) window.scrollBy({ top: top - 120, behavior: 'smooth' });
        var res = fresh.querySelector('.cal-result');
        if (res) { res.setAttribute('tabindex', '-1'); res.setAttribute('role', 'status'); }
      })
      .catch(function (e) { if (e && e.name === 'AbortError') return; window.location.href = url; });
  };

  // Clic su anni, mesi e "Azzera i filtri".
  host.addEventListener('click', function (e) {
    var a = e.target.closest('.cal a.chip, .cal a.cal-month, .cal a.cal-reset');
    if (a && !e.metaKey && !e.ctrlKey && !e.shiftKey && e.button === 0) {
      e.preventDefault();
      load(a.href, true);
      return;
    }
    // Vista griglia / elenco nei risultati caricati.
    var vb = e.target.closest('.cal .view-toggle button');
    if (vb) {
      var box = vb.closest('.cal'), list = box.querySelector('.events');
      Array.prototype.forEach.call(box.querySelectorAll('.view-toggle button'), function (b) { b.classList.toggle('is-active', b === vb); });
      if (list) list.dataset.view = vb.dataset.view;
      try { localStorage.setItem('am-view', vb.dataset.view); } catch (err) {}
      return;
    }
    // "Aggiungi al calendario" sui concerti caricati dopo un filtro.
    var ib = e.target.closest('.cal .js-ics[data-am-fresh]');
    if (ib) {
      var d = ib.dataset, tz = 'Europe/Rome', all = d.icsAllday === '1';
      var ics = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Asolo Musica//IT', 'BEGIN:VEVENT',
        'UID:' + d.icsStart + '-' + Math.random().toString(36).slice(2, 8) + '@' + location.hostname,
        'DTSTAMP:' + new Date().toISOString().replace(/[-:]/g, '').replace(/\.\d{3}/, ''),
        'DTSTART' + (all ? ';VALUE=DATE:' + d.icsStart.slice(0, 8) : ';TZID=' + tz + ':' + d.icsStart),
        'DTEND' + (all ? ';VALUE=DATE:' + d.icsEnd.slice(0, 8) : ';TZID=' + tz + ':' + d.icsEnd),
        'SUMMARY:' + esc(d.icsTitle), 'LOCATION:' + esc(d.icsLoc), 'DESCRIPTION:' + esc((d.icsDesc || '') + '\n' + (d.icsUrl || '')),
        'URL:' + (d.icsUrl || ''), 'END:VEVENT', 'END:VCALENDAR'].join('\r\n');
      var dl = document.createElement('a');
      dl.href = URL.createObjectURL(new Blob([ics], { type: 'text/calendar;charset=utf-8' }));
      dl.download = 'concerto-' + d.icsStart.slice(0, 8) + '.ics';
      document.body.appendChild(dl); dl.click(); dl.remove();
    }
  });

  // Menu Rassegna e Luogo: filtrano appena si sceglie.
  host.addEventListener('change', function (e) {
    var sel = e.target.closest('.cal-filters select');
    if (!sel) return;
    var form = sel.form, params = new URLSearchParams();
    new FormData(form).forEach(function (val, key) { if (val !== '') params.append(key, val); });
    var qs = params.toString();
    load(form.action.split('?')[0] + (qs ? '?' + qs : ''), true);
  });
  host.addEventListener('submit', function (e) {
    if (!e.target.closest('.cal-filters')) return;
    e.preventDefault();
    var sel = e.target.querySelector('select');
    if (sel) sel.dispatchEvent(new Event('change', { bubbles: true }));
  });

  window.addEventListener('popstate', function () { load(location.href, false); });
  history.replaceState({ amCal: 1 }, '', location.href);
})();
