// asciinema player for the audit session page.
// Nothing is loaded up front: a session can have hundreds of captures. A single player is
// created in a modal when a Play button is pressed and disposed again when the modal closes.
// The Play buttons are in the Replay tab, which is loaded after the page, so the clicks are
// caught on the document.
document.addEventListener('DOMContentLoaded', function () {
  var modalEl = document.getElementById('audit-player-modal');
  if (!modalEl) {
    return;
  }
  var holder = document.getElementById('audit-player');
  var title = document.getElementById('audit-player-title');
  var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
  var player = null;

  function dispose() {
    if (player && typeof player.dispose === 'function') {
      player.dispose();
    }
    player = null;
    holder.innerHTML = '';
  }

  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('.audit-play');
    if (!btn) {
      return;
    }
    dispose();
    title.textContent = btn.getAttribute('data-title') || '';
    modal.show();
    if (typeof AsciinemaPlayer === 'undefined') {
      holder.textContent = 'The player did not load, check the CSP.';
      return;
    }
    player = AsciinemaPlayer.create(btn.getAttribute('data-cast'), holder, { fit: 'width', idleTimeLimit: 2, autoPlay: true });
  });

  modalEl.addEventListener('hidden.bs.modal', dispose);
});

// The dots after the first lines of an output, in the Session story and Session summary tabs: a click
// loads all of it from the bundle, the next one shows the first lines again.
$(document).on('click', '.audit-output', function () {
  var btn = $(this);
  var pre = btn.prev('pre');
  function swap(text) {
    var all = btn.text() === '...';
    btn.data('other', pre.text());
    pre.text(text);
    btn.removeClass('text-danger').text(all ? 'show less' : '...').attr('title', all ? 'Show the first lines' : 'Show all the output');
  }
  if (btn.data('other') !== undefined) {
    swap(btn.data('other'));
    return;
  }
  btn.prop('disabled', true);
  $.post(btn.attr('data-url'), { first: pre.text() }, null, 'json').done(swap).fail(function () {
    btn.addClass('text-danger').attr('title', 'The output could not be loaded');
  }).always(function () {
    btn.prop('disabled', false);
  });
});
