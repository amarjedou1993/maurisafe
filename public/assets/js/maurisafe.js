/*
 * Maurisafe: small progressive enhancements. No framework, no build step.
 * Every page works without this file; it only adds comfort.
 * Behaviours are switched on by data- attributes, so views carry no inline script
 * (the Content-Security-Policy forbids inline script).
 */
(function () {
  'use strict';

  // Show / hide password: <button data-toggle-password="input-id">
  document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
    var input = document.getElementById(button.getAttribute('data-toggle-password'));
    if (!input) return;
    button.addEventListener('click', function () {
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.setAttribute('aria-pressed', String(show));
      button.setAttribute('aria-label', show ? button.dataset.labelHide : button.dataset.labelShow);
      button.querySelectorAll('[data-icon]').forEach(function (icon) {
        icon.hidden = icon.getAttribute('data-icon') !== (show ? 'hide' : 'show');
      });
    });
  });

  // One-time code fields: digits only, submit as soon as all digits are in.
  document.querySelectorAll('[data-otp]').forEach(function (input) {
    var length = parseInt(input.getAttribute('maxlength') || '6', 10);
    input.addEventListener('input', function () {
      var digits = input.value.replace(/\D/g, '').slice(0, length);
      if (input.value !== digits) input.value = digits;
      if (digits.length === length && input.form && !input.form.dataset.submitted) {
        input.form.dataset.submitted = '1';
        input.form.requestSubmit ? input.form.requestSubmit() : input.form.submit();
      }
    });
  });

  // Switch between "code" and "recovery code" on the two-factor screen.
  document.querySelectorAll('[data-swap]').forEach(function (button) {
    button.addEventListener('click', function () {
      var show = document.getElementById(button.getAttribute('data-swap'));
      var hide = button.closest('[data-swap-panel]');
      if (!show || !hide) return;
      hide.hidden = true;
      show.hidden = false;
      hide.querySelectorAll('input').forEach(function (i) { i.value = ''; i.disabled = true; });
      show.querySelectorAll('input').forEach(function (i) { i.disabled = false; });
      var focus = show.querySelector('input');
      if (focus) focus.focus();
    });
  });

  // Copy to clipboard: <button data-copy="text"> or data-copy-target="element-id">
  document.querySelectorAll('[data-copy], [data-copy-target]').forEach(function (button) {
    button.addEventListener('click', function () {
      var text = button.getAttribute('data-copy');
      if (text === null) {
        var target = document.getElementById(button.getAttribute('data-copy-target'));
        text = target ? target.innerText.trim() : '';
      }
      if (!navigator.clipboard) return;
      navigator.clipboard.writeText(text).then(function () {
        var label = button.querySelector('[data-copy-label]') || button;
        var before = label.textContent;
        label.textContent = button.dataset.copiedText || 'Copied';
        setTimeout(function () { label.textContent = before; }, 1800);
      });
    });
  });

  // Print button
  document.querySelectorAll('[data-print]').forEach(function (button) {
    button.addEventListener('click', function () { window.print(); });
  });

  // Mobile sidebar
  var app = document.querySelector('[data-app]');
  if (app) {
    var toggles = document.querySelectorAll('[data-nav-toggle]');
    var setOpen = function (open) {
      if (open) app.setAttribute('data-nav-open', '');
      else app.removeAttribute('data-nav-open');
      toggles.forEach(function (t) { t.setAttribute('aria-expanded', String(open)); });
    };
    toggles.forEach(function (t) {
      t.addEventListener('click', function () { setOpen(!app.hasAttribute('data-nav-open')); });
    });
    var backdrop = app.querySelector('.ms-backdrop');
    if (backdrop) backdrop.addEventListener('click', function () { setOpen(false); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && app.hasAttribute('data-nav-open')) setOpen(false);
    });
  }

  // Stop double submits on any form marked data-once.
  document.querySelectorAll('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.setAttribute('aria-disabled', 'true'); });
    });
  });
})();
