jQuery(function ($) {
  var form = $('#nb-ai-form'), state = $('.nb-save-state'), dirty = false;
  form.on('input change', ':input', function () {
    if (dirty) return;
    dirty = true;
    state.text('Mentetlen módosítások').addClass('is-dirty');
  });
  form.on('submit', function () {
    if ($('[data-nb-ai-reset]').is(':checked') && !window.confirm('Biztosan visszaállítod ezt a fület az alapértékekre? A saját módosításaid elvesznek.')) return false;
    dirty = false;
    state.text('Mentés…').removeClass('is-dirty').addClass('is-saving');
  });
  $(window).on('beforeunload', function () { if (dirty) return 'Mentetlen módosítások'; });

  $('[data-nb-ai-test]').on('click', function () {
    var btn = $(this), out = $('[data-nb-ai-test-result]');
    btn.prop('disabled', true);
    out.prop('hidden', false).text(dirty ? 'Ellenőrzés a korábban mentett beállításokkal…' : 'Ellenőrzés…');
    $.post(NB_AI_ADMIN.ajax, { action: 'nb_ai_test', _ajax_nonce: NB_AI_ADMIN.nonce })
      .done(function (res) { out.text(res && res.data ? res.data : 'Nem sikerült az ellenőrzés.'); })
      .fail(function (xhr) { out.text(xhr.responseJSON && xhr.responseJSON.data ? xhr.responseJSON.data : 'Nem sikerült az ellenőrzés. Frissítsd az oldalt, és próbáld újra.'); })
      .always(function () { btn.prop('disabled', false); });
  });

  form.on('click', '[data-nb-ai-pick]', function () {
    var box = $(this).closest('[data-nb-ai-image]'), item = box.closest('.nb-ai-item');
    var frame = wp.media({ title: 'Mintakép kiválasztása', button: { text: 'Kiválasztom' }, library: { type: 'image' }, multiple: false });
    frame.on('select', function () {
      var file = frame.state().get('selection').first().toJSON();
      var url = (file.sizes && (file.sizes.medium || file.sizes.full) || file).url;
      box.find('input[type=hidden]').val(url).trigger('change');
      box.find('[data-nb-ai-clear]').prop('hidden', false);
      item.find('summary img').remove();
      item.find('summary').prepend($('<img alt="" width="44" height="44">').attr('src', url));
    });
    frame.open();
  });
  form.on('click', '[data-nb-ai-clear]', function () {
    var box = $(this).closest('[data-nb-ai-image]');
    box.find('input[type=hidden]').val('').trigger('change');
    box.closest('.nb-ai-item').find('summary img').remove();
    $(this).prop('hidden', true);
  });
});
