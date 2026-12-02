// Start one asciinema player for every .audit-player element on the audit session page
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.audit-player').forEach(function (el) {
    if (typeof AsciinemaPlayer === 'undefined') {
      el.textContent = 'The player did not load, check the CSP.';
      return;
    }
    AsciinemaPlayer.create(el.getAttribute('data-cast'), el, { fit: 'width', idleTimeLimit: 2, preload: true });
  });
});
