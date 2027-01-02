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

// The arrow of a program in the Commands tab: a click loads the programs it started below its row, the
// next one hides them again. Only their command is indented, one step for each level.
$(document).on('click', '.audit-children', function () {
  var btn = $(this);
  var row = btn.closest('tr');
  function swap() {
    var open = btn.children('i').toggleClass('bi-chevron-right bi-chevron-down').hasClass('bi-chevron-down');
    btn.removeClass('text-danger').attr('title', open ? 'Hide what it started' : 'Show what it started');
    row.next('.audit-children-row').toggle(open);
  }
  if (row.next('.audit-children-row').length) {
    swap();
    return;
  }
  btn.prop('disabled', true);
  $.get(btn.attr('data-url'), null, null, 'json').done(function (html) {
    var below = $('<tr class="audit-children-row"><td class="p-0 border-0"></td></tr>').insertAfter(row);
    below.children().attr('colspan', row.children().length).html(html);
    below.find('.audit-command').css('padding-left', (below.parents('.audit-children-row').length + 1) * 1.5 + 'rem');
    swap();
  }).fail(function () {
    btn.addClass('text-danger').attr('title', 'The programs could not be loaded');
  }).always(function () {
    btn.prop('disabled', false);
  });
});
