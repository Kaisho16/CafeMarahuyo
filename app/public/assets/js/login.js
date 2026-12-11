/* Sign-in page: show / hide the password. */
(function () {
  'use strict';

  document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
    button.addEventListener('click', function () {
      var input = document.getElementById(button.getAttribute('data-toggle-password'));
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      var use = button.querySelector('use');
      if (use) {
        use.setAttribute('href', use.getAttribute('href').replace(/#.*$/, show ? '#eye-off' : '#eye'));
      }
    });
  });
})();
