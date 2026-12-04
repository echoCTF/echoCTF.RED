// asciinema player for the audit session page.
// Nothing is loaded up front: a session can have hundreds of captures. A single player is
// created in a modal when a Play button is pressed and disposed again when the modal closes.
// Fixed number of terminal rows the player shows, whatever size the cast recorded.
var AUDIT_PLAYER_ROWS = 30;
// Fixed font size. 'small' is 12px, 'medium' 18px, 'big' 24px, or any CSS size.
var AUDIT_PLAYER_FONT_SIZE = 'small';

document.addEventListener('DOMContentLoaded', function () {
  var modalEl = document.getElementById('audit-player-modal');
  if (!modalEl) {
    return;
  }
  var holder = document.getElementById('audit-player');
  var title = document.getElementById('audit-player-title');
  var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
  var player = null;
  // A cast wider than the modal scrolls sideways instead of shrinking the font.
  holder.style.overflowX = 'auto';

  function dispose() {
    if (player && typeof player.dispose === 'function') {
      player.dispose();
    }
    player = null;
    holder.innerHTML = '';
  }

  document.querySelectorAll('.audit-play').forEach(function (btn) {
    btn.addEventListener('click', function () {
      dispose();
      title.textContent = btn.getAttribute('data-title') || '';
      modal.show();
      if (typeof AsciinemaPlayer === 'undefined') {
        holder.textContent = 'The player did not load, check the CSP.';
        return;
      }
      player = AsciinemaPlayer.create(btn.getAttribute('data-cast'), holder, { fit: false, terminalFontSize: AUDIT_PLAYER_FONT_SIZE, rows: AUDIT_PLAYER_ROWS, idleTimeLimit: 2, autoPlay: true });
    });
  });

  modalEl.addEventListener('hidden.bs.modal', dispose);
});
