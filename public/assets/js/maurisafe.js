/*
 * Maurisafe: small progressive enhancements. No framework, no build step.
 * Every page works without this file; it only adds comfort.
 * Behaviours are switched on by data- attributes, so views carry no inline script
 * (the Content-Security-Policy forbids inline script).
 */
(function () {
  'use strict';

  // Lets CSS know enhancements are running (the public menu collapses only then).
  document.documentElement.classList.add('ms-js');

  // Public site menu on small screens: <button data-menu-toggle aria-controls="site-nav">
  var siteHeader = document.querySelector('[data-site-header]');
  var menuButton = document.querySelector('[data-menu-toggle]');
  if (siteHeader && menuButton) {
    var setMenu = function (open) {
      if (open) siteHeader.setAttribute('data-menu-open', '');
      else siteHeader.removeAttribute('data-menu-open');
      menuButton.setAttribute('aria-expanded', String(open));
      menuButton.querySelectorAll('[data-icon]').forEach(function (icon) {
        icon.toggleAttribute('hidden', icon.getAttribute('data-icon') !== (open ? 'close' : 'open')); // SVG has no .hidden property
      });
    };
    menuButton.addEventListener('click', function () { setMenu(!siteHeader.hasAttribute('data-menu-open')); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && siteHeader.hasAttribute('data-menu-open')) { setMenu(false); menuButton.focus(); }
    });
    // Close after following an in-page link (e.g. /#about).
    siteHeader.querySelectorAll('.ms-site-nav a').forEach(function (a) {
      a.addEventListener('click', function () { setMenu(false); });
    });
  }

  // Move focus to a confirmation panel so screen readers announce it: <div data-autofocus tabindex="-1">
  var autofocus = document.querySelector('[data-autofocus]');
  if (autofocus) autofocus.focus({ preventScroll: true });

  // Forms with errors: focus the first invalid field.
  var invalid = document.querySelector('form [aria-invalid="true"]');
  if (invalid) invalid.focus();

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
        icon.toggleAttribute('hidden', icon.getAttribute('data-icon') !== (show ? 'hide' : 'show')); // SVG has no .hidden property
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

  // Confirm dialogs: <button data-dialog-open="dialog-id">, closed by [data-dialog-close],
  // Escape, or a click on the dimmed backdrop.
  document.querySelectorAll('[data-dialog-open]').forEach(function (button) {
    var dialog = document.getElementById(button.getAttribute('data-dialog-open'));
    if (!dialog || typeof dialog.showModal !== 'function') return;
    button.addEventListener('click', function () {
      dialog.showModal();
      var cancel = dialog.querySelector('[data-dialog-close]');
      if (cancel) cancel.focus();
    });
    dialog.addEventListener('click', function (e) {
      if (e.target === dialog) dialog.close();
    });
    dialog.querySelectorAll('[data-dialog-close]').forEach(function (c) {
      c.addEventListener('click', function () { dialog.close(); });
    });
  });

  // Filter bars: submit when a select changes, and after a pause in the search box.
  document.querySelectorAll('form[data-auto-submit]').forEach(function (form) {
    var timer;
    form.querySelectorAll('select').forEach(function (s) {
      s.addEventListener('change', function () { form.submit(); });
    });
    form.querySelectorAll('input[type="search"]').forEach(function (input) {
      input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () { form.submit(); }, 450);
      });
      // Keep the cursor in the search box after the page reloads.
      if (input.value) { input.focus(); var v = input.value; input.value = ''; input.value = v; }
    });
  });

  // Whole table row opens its first link: <tr class="ms-row-link">
  document.querySelectorAll('tr.ms-row-link').forEach(function (row) {
    var link = row.querySelector('a[href]');
    if (!link) return;
    row.addEventListener('click', function (e) {
      if (e.target.closest('a, button, input, select') || window.getSelection().toString()) return;
      if (e.metaKey || e.ctrlKey) window.open(link.href, '_blank');
      else window.location.href = link.href;
    });
  });

  // Read-only link fields: select everything on focus, ready to copy.
  document.querySelectorAll('[data-select-on-focus]').forEach(function (input) {
    input.addEventListener('focus', function () { input.select(); });
  });

  // Print button
  document.querySelectorAll('[data-print]').forEach(function (button) {
    button.addEventListener('click', function () { window.print(); });
  });

  // Mobile sidebar
  var app = document.querySelector('[data-app]');
  var closeNav = function () {};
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
    closeNav = function () { setOpen(false); };
    // Move focus into the drawer when it opens, back to the menu button when it closes.
    var menuBtn = document.querySelector('.ms-topbar__menu');
    toggles.forEach(function (t) {
      t.addEventListener('click', function () {
        if (app.hasAttribute('data-nav-open')) {
          var first = app.querySelector('.ms-sidebar .ms-sidebar__close');
          if (first) setTimeout(function () { first.focus(); }, 50);
        } else if (menuBtn) menuBtn.focus();
      });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && app.hasAttribute('data-nav-open')) setOpen(false);
    });
  }

  // ---- Motion (skipped entirely when the visitor prefers reduced motion) ----
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Header gains a shadow once the page scrolls.
  var header = document.querySelector('.ms-header');
  if (header) {
    var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 8); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  if (!reduce && 'IntersectionObserver' in window) {
    // Scroll reveals: <div data-reveal>. CSS only hides them once .ms-motion is set.
    document.documentElement.classList.add('ms-motion');
    var revealer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-in');
        revealer.unobserve(entry.target);
      });
    }, { rootMargin: '0px 0px -10% 0px', threshold: 0.1 });
    document.querySelectorAll('[data-reveal]').forEach(function (el) { revealer.observe(el); });

    // Count-up: <span data-count="18">18</span>. The real number is in the HTML;
    // this only animates from 0 the first time it scrolls into view.
    var counter = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        counter.unobserve(entry.target);
        var el = entry.target;
        var to = parseInt(el.getAttribute('data-count'), 10);
        if (isNaN(to)) return;
        var from = to >= 1000 ? to - 25 : 0;
        var start = null;
        var duration = 1600;
        var step = function (now) {
          if (start === null) start = now;
          var p = Math.min((now - start) / duration, 1);
          var eased = 1 - Math.pow(1 - p, 3);
          el.textContent = String(Math.round(from + (to - from) * eased));
          if (p < 1) window.requestAnimationFrame(step);
        };
        window.requestAnimationFrame(step);
      });
    }, { threshold: 0.6 });
    document.querySelectorAll('[data-count]').forEach(function (el) { counter.observe(el); });
  } else {
    document.querySelectorAll('[data-reveal]').forEach(function (el) { el.classList.add('is-in'); });
  }

  // ---- Back office -------------------------------------------------------

  var isMac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);
  if (isMac) document.querySelectorAll('[data-mod-key]').forEach(function (k) { k.textContent = '⌘K'; });

  var typing = function (el) {
    return el && (el.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName));
  };

  // Search or jump to: <dialog data-palette>, opened by [data-palette-open], Ctrl/⌘ K or "/".
  var palette = document.querySelector('[data-palette]');
  var openPalette = null;
  if (palette && typeof palette.showModal === 'function') {
    var input = palette.querySelector('[data-palette-input]');
    var items = Array.prototype.slice.call(palette.querySelectorAll('[data-palette-item]'));
    var groups = palette.querySelectorAll('[data-palette-group]');
    var empty = palette.querySelector('[data-palette-empty]');
    var active = -1;

    var visible = function () { return items.filter(function (i) { return !i.hidden; }); };
    var setActive = function (index) {
      var list = visible();
      items.forEach(function (i) { i.classList.remove('is-active'); i.setAttribute('aria-selected', 'false'); });
      if (!list.length) { active = -1; input.removeAttribute('aria-activedescendant'); return; }
      active = (index + list.length) % list.length;
      var el = list[active];
      el.classList.add('is-active');
      el.setAttribute('aria-selected', 'true');
      if (!el.id) el.id = 'palette-item-' + items.indexOf(el);
      input.setAttribute('aria-activedescendant', el.id);
      el.scrollIntoView({ block: 'nearest' });
    };
    var filter = function () {
      var words = input.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
      items.forEach(function (item) {
        var hay = (item.getAttribute('data-words') || '') + ' ' + item.textContent.toLowerCase();
        item.hidden = !words.every(function (w) { return hay.indexOf(w) !== -1; });
      });
      // Hide a group heading when nothing under it is left.
      groups.forEach(function (g) {
        var next = g.nextElementSibling, any = false;
        while (next && !next.hasAttribute('data-palette-group')) {
          if (next.hasAttribute('data-palette-item') && !next.hidden) any = true;
          next = next.nextElementSibling;
        }
        g.hidden = !any;
      });
      empty.hidden = visible().length > 0;
      setActive(0);
    };
    openPalette = function () {
      if (palette.open) return;
      document.querySelectorAll('dialog[open]').forEach(function (d) { d.close(); });
      input.value = '';
      filter();
      palette.showModal();
      input.focus();
    };
    input.addEventListener('input', filter);
    input.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
      else if (e.key === 'Enter') {
        var el = visible()[active];
        if (el) { e.preventDefault(); el.click(); }
      }
    });
    items.forEach(function (item) {
      item.addEventListener('mousemove', function () {
        var i = visible().indexOf(item);
        if (i !== active) setActive(i);
      });
    });
    palette.addEventListener('click', function (e) { if (e.target === palette) palette.close(); });
    document.querySelectorAll('[data-palette-open]').forEach(function (b) {
      b.addEventListener('click', function () { closeNav(); openPalette(); });
    });
  }

  // Keyboard shortcuts list
  var shortcuts = document.querySelector('[data-shortcuts]');
  var openShortcuts = function () {
    if (!shortcuts || typeof shortcuts.showModal !== 'function' || shortcuts.open) return;
    document.querySelectorAll('dialog[open]').forEach(function (d) { d.close(); });
    shortcuts.showModal();
  };
  if (shortcuts) {
    shortcuts.addEventListener('click', function (e) { if (e.target === shortcuts) shortcuts.close(); });
    shortcuts.querySelectorAll('[data-dialog-close]').forEach(function (c) { c.addEventListener('click', function () { shortcuts.close(); }); });
  }
  document.querySelectorAll('[data-shortcuts-open]').forEach(function (b) {
    b.addEventListener('click', function () {
      var menu = b.closest('details');
      if (menu) menu.open = false;
      openShortcuts();
    });
  });

  // Global keys: Ctrl/⌘ K and "/" search, "?" shortcuts, "g" then a letter to go somewhere.
  var pendingG = 0;
  document.addEventListener('keydown', function (e) {
    if ((e.metaKey || e.ctrlKey) && (e.key === 'k' || e.key === 'K') && openPalette) {
      e.preventDefault();
      if (palette.open) palette.close(); else openPalette();
      return;
    }
    if (e.metaKey || e.ctrlKey || e.altKey || typing(e.target) || document.querySelector('dialog[open]')) return;
    if (e.key === '/' && openPalette) { e.preventDefault(); openPalette(); return; }
    if (e.key === '?') { e.preventDefault(); openShortcuts(); return; }
    if (e.key === 'g' || e.key === 'G') { pendingG = Date.now(); return; }
    if (pendingG && Date.now() - pendingG < 1200) {
      pendingG = 0;
      var link = document.querySelector('[data-shortcut="g ' + e.key.toLowerCase() + '"]');
      if (link) { e.preventDefault(); window.location.href = link.href; }
    }
  });

  // User menu (<details data-usermenu>): close on outside click and Escape.
  document.querySelectorAll('[data-usermenu]').forEach(function (menu) {
    document.addEventListener('click', function (e) { if (menu.open && !menu.contains(e.target)) menu.open = false; });
    menu.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && menu.open) { menu.open = false; menu.querySelector('summary').focus(); }
    });
  });

  // Toasts: leave after a few seconds; hovering or focusing one pauses it.
  document.querySelectorAll('[data-toast]').forEach(function (toast) {
    var remaining = toast.getAttribute('role') === 'alert' ? 10000 : 6000;
    var started, timer;
    var leave = function () {
      clearTimeout(timer);
      if (reduce) { toast.remove(); return; }
      toast.classList.add('is-leaving');
      toast.addEventListener('animationend', function () { toast.remove(); }, { once: true });
      setTimeout(function () { toast.remove(); }, 400);
    };
    var run = function () { started = Date.now(); timer = setTimeout(leave, remaining); toast.classList.remove('is-paused'); };
    var pause = function () { clearTimeout(timer); remaining -= Date.now() - started; toast.classList.add('is-paused'); };
    toast.style.setProperty('--ms-toast-time', remaining + 'ms');
    toast.classList.add('is-timing');
    run();
    toast.addEventListener('mouseenter', pause);
    toast.addEventListener('mouseleave', run);
    toast.addEventListener('focusin', pause);
    toast.addEventListener('focusout', run);
    var close = toast.querySelector('[data-toast-close]');
    if (close) close.addEventListener('click', leave);
  });

  // Stop double submits on any form marked data-once.
  document.querySelectorAll('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.setAttribute('aria-disabled', 'true'); });
    });
  });
})();
