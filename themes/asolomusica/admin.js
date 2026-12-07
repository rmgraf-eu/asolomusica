/* Asolo Musica — campi delle rassegne in amministrazione */
jQuery(function ($) {
  $('.am-color').wpColorPicker();

  $(document).on('click', '.am-media-pick', function (e) {
    e.preventDefault();
    var box = $(this).closest('.am-media');
    var frame = wp.media({ title: 'Immagine della rassegna', button: { text: 'Usa questa immagine' }, multiple: false, library: { type: 'image' } });
    frame.on('select', function () {
      var att = frame.state().get('selection').first().toJSON();
      var url = (att.sizes && att.sizes.medium) ? att.sizes.medium.url : att.url;
      box.find('input[type=hidden]').val(att.id);
      box.find('.am-media-preview').html('<img src="' + url + '" style="max-width:240px;height:auto;display:block;margin-bottom:8px">');
    });
    frame.open();
  });

  $(document).on('click', '.am-media-clear', function (e) {
    e.preventDefault();
    var box = $(this).closest('.am-media');
    box.find('input[type=hidden]').val('');
    box.find('.am-media-preview').empty();
  });

  // Dopo "Aggiungi" via AJAX nella pagina elenco, ripulisce i campi
  $(document).ajaxComplete(function (ev, xhr, settings) {
    if (settings.data && settings.data.indexOf('action=add-tag') !== -1) {
      $('#addtag .am-media input[type=hidden]').val('');
      $('#addtag .am-media-preview').empty();
    }
  });
});
