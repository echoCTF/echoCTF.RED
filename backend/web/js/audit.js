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
