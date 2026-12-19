/* Asolo Concerti — amministrazione */
jQuery(function ($) {
  // Selettori colore
  $('.ac-color').wpColorPicker();

  // Righe ripetibili (interpreti, programma)
  $(document).on('click', '.ac-add', function (e) {
    e.preventDefault();
    var table = $(this).closest('.postbox, .inside').find('.ac-rep').first();
    var tpl = table.find('template').html();
    var i = Date.now();
    table.find('tbody').append(tpl.replace(/__i__/g, i));
    table.find('tbody tr:last input, tbody tr:last select').first().trigger('focus');
  });
  $(document).on('click', '.ac-del', function (e) {
    e.preventDefault();
    $(this).closest('tr').remove();
  });
  $('.ac-sortable tbody').sortable({ handle: '.ac-handle', axis: 'y' });

  // La data serve per pubblicare, non per salvare una bozza (es. per compilare prima dal programma).
  $('#save-post').on('mousedown keydown', function () { $('input[name="ac_date"]').prop('required', false); });
  $('#publish').on('mousedown keydown', function () { $('input[name="ac_date"]').prop('required', true); });

  // Immagini di rassegne e luoghi
  $(document).on('click', '.ac-media-pick', function (e) {
    e.preventDefault();
    var box = $(this).closest('.ac-media');
    var frame = wp.media({ title: 'Scegli immagine', button: { text: 'Usa questa immagine' }, multiple: false, library: { type: 'image' } });
    frame.on('select', function () {
      var att = frame.state().get('selection').first().toJSON();
      var url = (att.sizes && att.sizes.medium) ? att.sizes.medium.url : att.url;
      box.find('input[type=hidden]').val(att.id);
      box.find('.ac-media-preview').html('<img src="' + url + '">');
    });
    frame.open();
  });
  $(document).on('click', '.ac-media-clear', function (e) {
    e.preventDefault();
    var box = $(this).closest('.ac-media');
    box.find('input[type=hidden]').val('');
    box.find('.ac-media-preview').empty();
  });
  // Pulisce i campi dopo "Aggiungi" (aggiunta via AJAX nell'elenco termini)
  $(document).ajaxComplete(function (ev, xhr, s) {
    if (s.data && String(s.data).indexOf('action=add-tag') !== -1) {
      $('#addtag .ac-media input[type=hidden]').val('');
      $('#addtag .ac-media-preview').empty();
      $('#addtag input[type=checkbox]').prop('checked', false);
    }
  });

  // Cambio stato rapido
  $(document).on('change', '.ac-quick-status', function () {
    var sel = $(this);
    sel.prop('disabled', true).removeClass('ac-saved');
    $.post(ACA.ajax, { action: 'ac_quick_status', nonce: ACA.nonce, id: sel.data('id'), stato: sel.val() })
      .done(function (r) { sel.toggleClass('ac-saved', !!(r && r.success)); })
      .always(function () { sel.prop('disabled', false); });
  });

  // Seleziona tutto (lista d'attesa)
  $(document).on('change', '.ac-check-all', function () {
    $(this).closest('table').find('tbody input[type=checkbox]').prop('checked', this.checked);
  });

  // Copia shortcode
  $(document).on('click', '.ac-copy', function () {
    var el = this, text = el.textContent;
    if (navigator.clipboard) navigator.clipboard.writeText(text).then(function () {
      el.classList.add('is-copied'); setTimeout(function () { el.classList.remove('is-copied'); }, 1200);
    });
  });
});

/* =========================================================
 * 1.1 — Documenti, strumenti, assistente AI
 * ========================================================= */
jQuery(function ($) {
  var esc = function (s) { return $('<div>').text(s == null ? '' : String(s)).html(); };
  var post = function (data) { data.nonce = ACA.nonce; return $.post(ACA.ajax, data); };

  // Scegli PDF dalla libreria
  $(document).on('click', '.ac-doc-pick', function (e) {
    e.preventDefault();
    var input = $(this).closest('.ac-doc').find('input[type=url]');
    var frame = wp.media({ title: 'Scegli il PDF', button: { text: 'Usa questo file' }, multiple: false, library: { type: 'application/pdf' } });
    frame.on('select', function () { input.val(frame.state().get('selection').first().toJSON().url).trigger('change'); });
    frame.open();
  });

  // Prova chiave Gemini
  $('#ac-ai-test').on('click', function () {
    var out = $('#ac-ai-test-out').text('Prova in corso…');
    post({ action: 'ac_ai_test' }).done(function (r) {
      out.html(r.success ? '<span style="color:#00701a">✓ ' + esc(r.data) + '</span>' : '<span style="color:#b32d2e">✕ ' + esc(r.data) + '</span>');
    }).fail(function () { out.text('Errore di rete.'); });
  });

  // Strumenti a lotti
  $(document).on('click', '.ac-tool-run', function (e) {
    e.preventDefault();
    var box = $(this).closest('.ac-tool'), btn = $(this), job = box.data('job');
    var bar = box.find('.ac-bar').prop('hidden', false).find('span').css('width', 0), st = box.find('.ac-tool-status'), log = box.find('.ac-log');
    var all = box.find('.ac-tool-all').is(':checked') ? 1 : 0, tot = 0;
    btn.prop('disabled', true);
    (function step(offset) {
      post({ action: 'ac_tool', job: job, offset: offset, all: all }).done(function (r) {
        if (!r.success) { st.text('Errore: ' + (r.data || '')); btn.prop('disabled', false); return; }
        var d = r.data; tot += d.n;
        bar.css('width', Math.round(100 * d.done / Math.max(1, d.total)) + '%');
        st.text(d.done + ' / ' + d.total + ' concerti — modificati: ' + tot);
        if (d.log) { log.prop('hidden', false).append(document.createTextNode(d.log)); }
        if (d.done < d.total) step(d.done); else { st.append(' — completato ✔'); btn.prop('disabled', false); }
      }).fail(function () { st.text('Errore di rete: riprova (il lavoro già fatto resta).'); btn.prop('disabled', false); });
    })(0);
  });

  // Filtro luoghi
  $(document).on('input', '.ac-merge-filter', function () {
    var q = this.value.toLowerCase();
    $(this).closest('form').find('tbody tr').each(function () { $(this).toggle(!q || String($(this).data('name')).indexOf(q) !== -1); });
  });

  /* ---------- Assistente AI nella pagina del concerto ---------- */
  function renderSugg(box, s) {
    var out = box.find('.ac-ai-out').empty();
    if (!s) return;
    var h = '<div class="ac-ai-res"><p class="ac-ai-meta">Proposta' + (s.fonte ? ' da <b>' + esc(s.fonte) + '</b>' : '') + (s.data ? ' · ' + esc(s.data) : '') + '</p>';
    var part = function (key, label, html) { if (!html) return ''; return '<details class="ac-ai-part" open><summary><label><input type="checkbox" data-k="' + key + '" checked> ' + label + '</label></summary><div>' + html + '</div></details>'; };
    h += part('titolo', 'Titolo', s.titolo ? esc(s.titolo) : '');
    var quando = s.data_conc ? esc(s.data_conc.split('-').reverse().join('/')) + (s.ora ? ', ore ' + esc(s.ora) : '') + (s.ora_fine ? '–' + esc(s.ora_fine) : '') : '';
    h += part('quando', 'Data e ora', quando);
    h += part('luogo', 'Luogo', s.luogo ? esc(s.luogo) + (s.luogo_id ? ' <small>(già in elenco)</small>' : ' <small>(nuovo: verrà creato al salvataggio)</small>') : '');
    h += part('sottotitolo', 'Sottotitolo', s.sottotitolo ? esc(s.sottotitolo) : '');
    h += part('riassunto', 'Riassunto', s.riassunto ? esc(s.riassunto) : '');
    h += part('testo', 'Testo', s.testo ? s.testo.split(/\n\s*\n/).map(function (p) { return '<p>' + esc(p) + '</p>'; }).join('') : '');
    h += part('programma', 'Programma (' + (s.programma || []).length + ' righe)', (s.programma || []).length ? '<ol>' + s.programma.map(function (r) { return '<li><b>' + esc(r.autore) + '</b> ' + esc(r.titolo) + (r.note ? ' <i>' + esc(r.note) + '</i>' : '') + '</li>'; }).join('') + '</ol>' : '');
    h += part('interpreti', 'Interpreti', (s.interpreti || []).length ? '<ul>' + s.interpreti.map(function (r) { return '<li>' + esc(r.nome) + (r.ruolo ? ' — ' + esc(r.ruolo) : '') + '</li>'; }).join('') + '</ul>' : '');
    var seo = (s.seo_titolo ? '<p><b>Titolo:</b> ' + esc(s.seo_titolo) + ' <small>(' + s.seo_titolo.length + ')</small></p>' : '') + (s.seo_descrizione ? '<p><b>Descrizione:</b> ' + esc(s.seo_descrizione) + ' <small>(' + s.seo_descrizione.length + ')</small></p>' : '') + (s.frase_chiave ? '<p><b>Frase chiave:</b> ' + esc(s.frase_chiave) + '</p>' : '');
    h += part('seo', 'SEO (Yoast)', seo);
    h += '<p><label>Testo: <select class="ac-ai-mode"><option value="replace">sostituisce il testo attuale</option><option value="prepend">va prima del testo attuale</option></select></label></p>';
    h += '<p><button type="button" class="button button-primary ac-ai-apply-btn">Inserisci nei campi</button></p><p class="ac-ai-note"></p></div>';
    out.html(h).data('sugg', s);
  }

  function setContent(html, mode) {
    var ed = window.tinymce && tinymce.get('content');
    if (ed && !ed.isHidden()) {
      ed.setContent(mode === 'prepend' ? html + ed.getContent() : html);
    } else if ($('#content').length) {
      var t = $('#content'); t.val(mode === 'prepend' ? html + '\n\n' + t.val() : html);
    } else if (window.wp && wp.data && wp.data.dispatch('core/editor')) {
      var cur = wp.data.select('core/editor').getEditedPostContent();
      wp.data.dispatch('core/editor').editPost({ content: mode === 'prepend' ? html + cur : html });
      if (wp.blocks) wp.data.dispatch('core/block-editor').resetBlocks(wp.blocks.parse(mode === 'prepend' ? html + cur : html));
    }
  }

  function applySugg(box) {
    var res = box.find('.ac-ai-res'), s = box.find('.ac-ai-out').data('sugg'), on = {};
    res.find('input[data-k]').each(function () { on[$(this).data('k')] = this.checked; });
    var done = [];
    if (on.titolo && s.titolo) { var ti = $('#title'); if (!$.trim(ti.val()) || confirm('Sostituire il titolo attuale con "' + s.titolo + '"?')) { ti.val(s.titolo).trigger('input'); $('#title-prompt-text').addClass('screen-reader-text'); done.push('titolo'); } }
    if (on.quando && s.data_conc) {
      $('input[name=ac_date]').val(s.data_conc);
      if (s.ora) { $('input[name=ac_time]').val(s.ora); $('input[name=ac_allday]').prop('checked', false); }
      if (s.ora_fine) $('input[name=ac_end_time]').val(s.ora_fine);
      done.push('data e ora');
    }
    if (on.luogo && s.luogo) {
      if (s.luogo_id && $('select[name=ac_luogo] option[value="' + s.luogo_id + '"]').length) { $('select[name=ac_luogo]').val(String(s.luogo_id)).trigger('change'); $('input[name=ac_luogo_new]').val(''); }
      else { $('select[name=ac_luogo]').val('0'); $('input[name=ac_luogo_new]').val(s.luogo); }
      done.push('luogo');
    }
    if (on.sottotitolo && s.sottotitolo) { $('input[name=ac_subtitle]').val(s.sottotitolo); done.push('sottotitolo'); }
    if (on.riassunto && s.riassunto) { $('#excerpt').val(s.riassunto); done.push('riassunto'); }
    if (on.testo && s.testo) {
      var html = s.testo.split(/\n\s*\n/).map(function (p) { return '<p>' + esc(p.trim()) + '</p>'; }).join('\n');
      setContent(html, res.find('.ac-ai-mode').val()); done.push('testo');
    }
    if (on.programma && (s.programma || []).length) {
      var table = $('table.ac-rep[data-name=ac_program]'), tpl = table.find('template').html();
      table.find('tbody').empty();
      s.programma.forEach(function (r, i) {
        var row = $(tpl.replace(/__i__/g, 'ai' + i));
        row.find('input[name$="[autore]"]').val(r.autore); row.find('input[name$="[titolo]"]').val(r.titolo); row.find('input[name$="[note]"]').val(r.note);
        table.find('tbody').append(row);
      });
      done.push('programma');
    }
    if (on.interpreti && (s.interpreti || []).length) {
      var ta = $('textarea[name=ac_artists_new]');
      var existing = $('table.ac-rep[data-name=ac_artists] select option:selected').map(function () { return $(this).text().toLowerCase(); }).get();
      var lines = s.interpreti.filter(function (r) { return existing.indexOf(r.nome.toLowerCase()) === -1; }).map(function (r) { return r.nome + (r.ruolo ? ' | ' + r.ruolo : ''); });
      ta.val((ta.val() ? ta.val() + '\n' : '') + lines.join('\n'));
      done.push('interpreti');
    }
    if (on.seo && (s.seo_titolo || s.seo_descrizione || s.frase_chiave)) {
      $('input[name=ac_seo_title]').val(s.seo_titolo || ''); $('input[name=ac_seo_desc]').val(s.seo_descrizione || ''); $('input[name=ac_seo_kw]').val(s.frase_chiave || '');
      if (s.seo_titolo) $('#yoast_wpseo_title').val(s.seo_titolo + ' %%sep%% %%sitename%%');
      if (s.seo_descrizione) $('#yoast_wpseo_metadesc').val(s.seo_descrizione);
      if (s.frase_chiave) $('#yoast_wpseo_focuskw').val(s.frase_chiave);
      done.push('SEO (visibile in Yoast dopo il salvataggio)');
    }
    res.find('.ac-ai-note').html(done.length ? '✓ Inseriti: ' + esc(done.join(', ')) + '. <b>Controlla e poi clicca "Aggiorna" per salvare.</b>' : 'Niente da inserire.');
  }

  $('.ac-ai').each(function () {
    var box = $(this), raw = box.find('.ac-ai-out').attr('data-sugg');
    if (raw) { try { renderSugg(box, JSON.parse(raw)); } catch (e) {} }
  });
  $(document).on('click', '.ac-ai-go', function () {
    var box = $(this).closest('.ac-ai'), btn = $(this), sp = box.find('.spinner').addClass('is-active');
    btn.prop('disabled', true);
    box.find('.ac-ai-out').html('<p>Gemini sta leggendo il PDF… (fino a un minuto)</p>');
    post({ action: 'ac_ai_generate', id: box.data('id') }).done(function (r) {
      if (r.success) renderSugg(box, r.data.sugg);
      else box.find('.ac-ai-out').html('<p class="ac-warn">' + esc(r.data && r.data.msg ? r.data.msg : r.data) + '</p>');
    }).fail(function () { box.find('.ac-ai-out').html('<p class="ac-warn">Errore di rete o tempo scaduto. Riprova.</p>'); })
      .always(function () { sp.removeClass('is-active'); btn.prop('disabled', false).text('Rigenera dal programma'); });
  });
  $(document).on('click', '.ac-ai-apply-btn', function () { applySugg($(this).closest('.ac-ai')); });

  /* ---------- Generazione a lotti ---------- */
  var stop = false;
  $('.ac-ai-bulk-stop').on('click', function () { stop = true; $(this).prop('disabled', true).text('Mi fermo dopo questo…'); });
  $('.ac-ai-bulk-run').on('click', function () {
    var box = $(this).closest('.ac-ai-bulk'), btn = $(this), st = box.find('.ac-tool-status'), log = box.find('.ac-log'), bar = box.find('.ac-bar').prop('hidden', false).find('span');
    var apply = box.find('.ac-ai-apply').is(':checked') ? 1 : 0, delay = (parseInt(box.data('delay'), 10) || 6) * 1000;
    stop = false; btn.prop('disabled', true); box.find('.ac-ai-bulk-stop').prop('hidden', false).prop('disabled', false).text('Ferma');
    st.text('Preparo l\'elenco…'); log.prop('hidden', false).text('');
    post({ action: 'ac_ai_queue', scope: box.find('.ac-ai-scope').val(), redo: box.find('.ac-ai-redo').is(':checked') ? 1 : 0 }).done(function (r) {
      var ids = (r.success && r.data.ids) || [], i = 0, ok = 0;
      if (!ids.length) { st.text('Nessun concerto da elaborare (servono concerti con il PDF del programma).'); btn.prop('disabled', false); return; }
      var finish = function (msg) { st.text(msg); btn.prop('disabled', false); box.find('.ac-ai-bulk-stop').prop('hidden', true); };
      (function next() {
        if (stop) return finish('Fermato: ' + ok + ' concerti elaborati su ' + ids.length + '.');
        if (i >= ids.length) return finish('Completato ✔ ' + ok + ' concerti elaborati su ' + ids.length + '.');
        st.text('Concerto ' + (i + 1) + ' di ' + ids.length + '…');
        post({ action: 'ac_ai_generate', id: ids[i], apply: apply }).done(function (r) {
          if (r.success) { ok++; log.append(document.createTextNode('✓ ' + r.data.title + (r.data.applied && r.data.applied.length ? ' — inseriti: ' + r.data.applied.join(', ') : ' — proposta salvata') + '\n')); i++; bar.css('width', Math.round(100 * i / ids.length) + '%'); setTimeout(next, delay); }
          else if (r.data && (r.data.code === 'quota' || r.data.code === 'busy')) { log.append(document.createTextNode('… ' + (r.data.code === 'busy' ? 'Gemini sovraccarico' : 'limite raggiunto') + ', attendo 65 secondi e riprovo\n')); setTimeout(next, 65000); }
          else { log.append(document.createTextNode('✕ ID ' + ids[i] + ': ' + (r.data && r.data.msg ? r.data.msg : r.data) + '\n')); i++; setTimeout(next, delay); if (r.data && (r.data.code === 'key' || r.data.code === 'nokey' || r.data.code === 'model')) { stop = true; } }
        }).fail(function () { log.append(document.createTextNode('✕ ID ' + ids[i] + ': errore di rete\n')); i++; setTimeout(next, delay); });
      })();
    });
  });
});
