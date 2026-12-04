/*
 * Maurisafe: small progressive enhancements. No framework, no build step.
 * Every page works without this file; it only adds comfort.
 * Behaviours are switched on by data- attributes, so views carry no inline script
 * (the Content-Security-Policy forbids inline script).
 */

// ---- Page changes (Dec 2026) ---------------------------------------------------
// Turbo (vendor/turbo.min.js) turns a click on a link, or a form sent, into a swap of the
// page body in place: the browser keeps the loaded CSS, JS and fonts, the header, sidebar
// and top bar look like they never moved, and a page already seen comes back at once from
// memory (Back and Forward). While the pointer rests on a link, the page is fetched early.
//
// So a page's scripts no longer start once per browser load but once per page shown:
//   MS.onPage(function (signal, onLeave) { ... })
// runs for every page shown (first load, each swap, Back/Forward from memory).
// Listeners on document or window take { signal: signal }: they stop when the page goes.
// onLeave(fn) runs fn when the page goes (stop timers, observers).
// Elements a set-up adds to the page carry data-ms-gen: they are removed before the
// next set-up, so a page restored from memory never gets them twice.
(function () {
  'use strict';

  var MS = window.MS = window.MS || {};
  var whenShown = (window.Maurisafe && window.Maurisafe.whenShown) || function (fn) { fn(); };
  var setups = [];
  var leaves = [];
  var controller = null;
  var pageBody = null;

  function run(fn) {
    try {
      fn(controller.signal, function (leave) { leaves.push(leave); });
    } catch (err) {
      if (window.console) window.console.error(err);
    }
  }

  function start() {
    if (pageBody === document.body) return;   // already set up (first load fires twice)
    stop();
    pageBody = document.body;
    controller = new AbortController();
    document.querySelectorAll('[data-ms-gen]').forEach(function (el) { el.remove(); });
    setups.forEach(run);
    document.dispatchEvent(new CustomEvent('ms:page'));
  }

  function stop() {
    if (!controller) return;
    controller.abort();
    leaves.splice(0).forEach(function (leave) { try { leave(); } catch (err) { /* page is going anyway */ } });
    controller = null;
    pageBody = null;
  }

  MS.onPage = function (fn) {
    setups.push(fn);
    if (controller && pageBody === document.body) run(fn);   // registered after the page started
  };

  MS.turbo = function () {
    return window.Turbo && window.Turbo.session && window.Turbo.session.drive !== false ? window.Turbo : null;
  };

  // Go to a page in place (the unsaved-changes check below may ask first).
  MS.visit = function (url) {
    var turbo = MS.turbo();
    if (turbo) turbo.visit(url); else window.location.href = url;
  };

  // Show the loading bar only when a page takes a moment (most come from memory).
  if (window.Turbo && window.Turbo.config && window.Turbo.config.drive) window.Turbo.config.drive.progressBarDelay = 180;

  // First page: once every deferred script (datepicker.js too) has registered.
  if (document.readyState === 'complete') whenShown(start);
  else document.addEventListener('DOMContentLoaded', function () { whenShown(start); });
  document.addEventListener('turbo:load', function () { whenShown(start); });
  // MS.restored: this page came back from memory (Back or Forward), not freshly loaded.
  MS.restored = false;
  document.addEventListener('turbo:visit', function (e) { MS.restored = e.detail.action === 'restore'; });
  document.addEventListener('turbo:before-render', stop);

  // The page about to be kept in memory: leave it as it would load, so Back shows it
  // clean (no open dialog, menu or toast, no half-counted number).
  document.addEventListener('turbo:before-cache', function () {
    document.dispatchEvent(new CustomEvent('ms:before-cache'));
    document.querySelectorAll('dialog[open]').forEach(function (d) { d.close(); });
    document.querySelectorAll('details[data-usermenu][open]').forEach(function (d) { d.open = false; });
    document.querySelectorAll('[data-toast]').forEach(function (t) { t.remove(); });
    document.querySelectorAll('[data-nav-open]').forEach(function (el) { el.removeAttribute('data-nav-open'); });
    document.querySelectorAll('[data-menu-open]').forEach(function (el) { el.removeAttribute('data-menu-open'); });
    document.querySelectorAll('[aria-expanded="true"][data-nav-toggle], [aria-expanded="true"][data-menu-toggle]').forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
    document.querySelectorAll('[data-count]').forEach(function (el) { el.textContent = el.getAttribute('data-count'); });
    document.querySelectorAll('.is-uploading').forEach(function (el) { el.classList.remove('is-uploading'); });
    document.querySelectorAll('form[data-once] [aria-disabled="true"]').forEach(function (b) { b.removeAttribute('aria-disabled'); });
  });

  // The sidebar keeps its scroll position from page to page, as if it never reloaded.
  var sidebarTop = 0;
  document.addEventListener('turbo:before-render', function (e) {
    var old = document.querySelector('.ms-sidebar');
    sidebarTop = old ? old.scrollTop : 0;
    // Search boxes that send their filter while typing: keep the very box being typed in
    // (with the letters typed while the results loaded, and the cursor) in the new page.
    var active = document.activeElement;
    var form = active && active.form;
    if (!form || !active.matches('input[type="search"]') || !form.hasAttribute('data-auto-submit') || !e.detail.newBody) return;
    if (new URL(form.action, window.location.href).pathname !== window.location.pathname) return;   // another page
    var twin = e.detail.newBody.querySelector('form[data-auto-submit] input[type="search"][name="' + active.name + '"]');
    if (!twin) return;
    var atEnd = active.selectionStart === active.value.length;
    var start = active.selectionStart, end = active.selectionEnd;
    var shown = twin.value;   // what these results were found for
    twin.replaceWith(active);
    document.addEventListener('turbo:render', function () {
      active.focus({ preventScroll: true });
      if (atEnd) start = end = active.value.length;
      try { active.setSelectionRange(start, end); } catch (err) { /* not a text field */ }
    }, { once: true });
    document.addEventListener('turbo:load', function () {
      // More letters typed while the results loaded: look those up too.
      if (active.value !== shown) active.dispatchEvent(new Event('input'));
    }, { once: true });
  });
  document.addEventListener('turbo:render', function () {
    var side = document.querySelector('.ms-sidebar');
    if (side && sidebarTop) side.scrollTop = sidebarTop;
  });

  // Pages that act just by being opened (config maurisafe.no_preload, read from
  // <meta name="ms-no-preload">) and links marked data-no-preload are never fetched early.
  var noPreload = null;
  function blocked(url) {
    if (noPreload === null) {
      noPreload = [];
      var meta = document.querySelector('meta[name="ms-no-preload"]');
      try {
        JSON.parse(meta ? meta.content : '[]').forEach(function (pattern) {
          noPreload.push(new RegExp('^' + pattern.replace(/[.+?^${}()|[\]\\]/g, '\\$&').replace(/\*/g, '.*') + '$'));
        });
      } catch (err) { /* no list: nothing extra blocked */ }
    }
    return noPreload.some(function (re) { return re.test(url.pathname); });
  }
  document.addEventListener('turbo:before-prefetch', function (e) {
    var link = e.target;
    if (link.closest('[data-no-preload]') || blocked(new URL(link.href, window.location.href))) e.preventDefault();
  });
})();

// ---- Every page ------------------------------------------------------------------
window.MS.onPage(function (signal, onLeave) {
  'use strict';

  // Lets CSS know enhancements are running (the public menu collapses only then).
  document.documentElement.classList.add('ms-js');

  // Go to a page, passing through the unsaved-changes check when there is one.
  function go(url) {
    if (window.MS.go) window.MS.go(url); else window.MS.visit(url);
  }
  // Send a form like its own button would (in place, with Turbo).
  function send(form) {
    if (typeof form.requestSubmit === 'function') form.requestSubmit(); else form.submit();
  }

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
    }, { signal: signal });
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
      if (input.hasAttribute('data-otp-manual')) return;
      if (digits.length === length && input.form && !input.form.dataset.submitted) {
        input.form.dataset.submitted = '1';
        input.form.requestSubmit ? input.form.requestSubmit() : input.form.submit();
      }
    });
  });

  // "Send a new code": stays disabled, with a countdown, until the wait is over.
  document.querySelectorAll('[data-wait]').forEach(function (button) {
    var left = parseInt(button.getAttribute('data-wait') || '0', 10);
    if (!button.hasAttribute('data-wait-text')) button.setAttribute('data-wait-text', button.textContent);
    var label = button.getAttribute('data-wait-text');
    var template = button.getAttribute('data-wait-label') || label;
    if (left <= 0) return;
    button.disabled = true;
    var tick = function () {
      if (signal.aborted) return;
      if (left <= 0) {
        button.disabled = false;
        button.textContent = label;
        return;
      }
      button.textContent = template.replace(':seconds', String(left));
      left -= 1;
      setTimeout(tick, 1000);
    };
    tick();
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
      s.addEventListener('change', function () { send(form); });
    });
    // Date filters: send once a full date is picked (or the field is emptied).
    form.querySelectorAll('input[type="date"]').forEach(function (d) {
      d.addEventListener('change', function () {
        if (d.value === '' || /^\d{4}-\d{2}-\d{2}$/.test(d.value)) send(form);
      });
    });
    form.querySelectorAll('input[type="search"]').forEach(function (input) {
      // The box itself is carried over to the new page (see "Page changes"), so its
      // listener stops with this page.
      input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () { if (document.contains(form)) send(form); }, 450);
      }, { signal: signal });
      onLeave(function () { clearTimeout(timer); });
      // Keep the cursor in the search box after the results load.
      if (input.value && document.activeElement !== input) { input.focus(); var v = input.value; input.value = ''; input.value = v; }
    });
  });

  // Whole table row opens its first link: <tr class="ms-row-link">
  document.querySelectorAll('tr.ms-row-link').forEach(function (row) {
    var link = row.querySelector('a[href]');
    if (!link) return;
    row.addEventListener('click', function (e) {
      if (e.target.closest('a, button, input, select, label') || window.getSelection().toString()) return;
      if (e.metaKey || e.ctrlKey) window.open(link.href, '_blank');
      else go(link.href);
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
    }, { signal: signal });
  }

  // ---- Motion (skipped entirely when the visitor prefers reduced motion) ----
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Header gains a shadow once the page scrolls.
  var header = document.querySelector('.ms-header');
  if (header) {
    var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 8); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true, signal: signal });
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
    document.querySelectorAll('[data-reveal]:not(.is-in)').forEach(function (el) { revealer.observe(el); });
    onLeave(function () { revealer.disconnect(); });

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
    // A page restored from memory has already counted: leave its numbers still.
    if (!window.MS.restored) {
      document.querySelectorAll('[data-count]').forEach(function (el) { counter.observe(el); });
    }
    onLeave(function () { counter.disconnect(); });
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
    var setActive = function (index, byKey) {
      var list = visible();
      var before = palette.querySelector('[data-palette-item].is-active');
      items.forEach(function (i) { i.classList.remove('is-active'); i.setAttribute('aria-selected', 'false'); });
      if (!list.length) { active = -1; input.removeAttribute('aria-activedescendant'); return; }
      active = (index + list.length) % list.length;
      var el = list[active];
      el.classList.add('is-active');
      el.setAttribute('aria-selected', 'true');
      if (!el.id) el.id = 'palette-item-' + items.indexOf(el);
      input.setAttribute('aria-activedescendant', el.id);
      el.scrollIntoView({ block: 'nearest' });
      // Fetch the highlighted page early, as if the pointer rested on it, so Enter shows it
      // at once (Turbo listens for the pointer arriving on and leaving a link).
      if (byKey && el !== before) {
        if (before && before.tagName === 'A') before.dispatchEvent(new MouseEvent('mouseleave'));
        if (el.tagName === 'A') el.dispatchEvent(new MouseEvent('mouseenter'));
      }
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
      setActive(0, true);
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
      if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1, true); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1, true); }
      else if (e.key === 'Enter') {
        var el = visible()[active];
        if (el) { e.preventDefault(); el.click(); }
      }
    });
    items.forEach(function (item) {
      // Close before the page changes, so the swap starts from a clean page.
      item.addEventListener('click', function () { if (item.tagName === 'A' && palette.open) palette.close(); });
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
      if (link) { e.preventDefault(); go(link.href); }
    }
  }, { signal: signal });

  // User menu (<details data-usermenu>): close on outside click and Escape.
  document.querySelectorAll('[data-usermenu]').forEach(function (menu) {
    document.addEventListener('click', function (e) { if (menu.open && !menu.contains(e.target)) menu.open = false; }, { signal: signal });
    menu.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && menu.open) { menu.open = false; menu.querySelector('summary').focus(); }
    });
  });

  // Toasts: leave after a few seconds; hovering or focusing one pauses it.
  var initToast = function (toast) {
    var remaining = toast.getAttribute('role') === 'alert' || toast.querySelector('.ms-toast__undo') ? 12000 : 6000;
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
  };
  document.querySelectorAll('[data-toast]').forEach(initToast);
  window.MS = window.MS || {};
  // Show a toast made after the page loaded (a paper sent in the background): a [data-toast] element.
  window.MS.toast = function (toast) {
    var box = document.querySelector('[data-toasts]');
    if (!box || !toast) return;
    box.appendChild(toast);
    initToast(toast);
  };

  // ---- Course and session forms -------------------------------------------

  // Live character count: <input data-char-count="160"> gets "52 / 160" under it (turns orange past the limit).
  document.querySelectorAll('[data-char-count]').forEach(function (field) {
    var max = parseInt(field.getAttribute('data-char-count'), 10);
    if (!max) return;
    var out = document.createElement('span');
    out.setAttribute('data-ms-gen', '');
    out.className = 'ms-counter';
    out.setAttribute('aria-hidden', 'true');
    out.setAttribute('dir', 'ltr');
    field.insertAdjacentElement('afterend', out);
    var update = function () {
      var n = field.value.length;
      out.textContent = n + ' / ' + max;
      out.classList.toggle('is-over', n > max);
    };
    field.addEventListener('input', update);
    update();
  });

  // Web address made from the English title until it is typed by hand: <input data-slug data-slug-from="id">
  var slugify = function (text) {
    return text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()
      .replace(/&/g, ' and ').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 120);
  };
  document.querySelectorAll('[data-slug]').forEach(function (slug) {
    var source = document.getElementById(slug.getAttribute('data-slug-from') || '');
    var touched = slug.value !== '';
    slug.addEventListener('input', function () {
      touched = slug.value !== '';
      slug.value = slug.value.toLowerCase().replace(/[^a-z0-9-]+/g, '-');
      slug.dispatchEvent(new Event('ms:slug'));
    });
    if (source) {
      source.addEventListener('input', function () {
        if (touched) return;
        slug.value = slugify(source.value);
        slug.dispatchEvent(new Event('ms:slug'));
      });
    }
  });

  // Google previews follow the title, description and address fields: <div data-serp="en">
  document.querySelectorAll('[data-serp]').forEach(function (card) {
    var lang = card.getAttribute('data-serp');
    var get = function (field) { return document.getElementById('t-' + lang + '-' + field); };
    var title = card.querySelector('[data-serp-title]');
    var desc = card.querySelector('[data-serp-desc]');
    var slugOut = card.querySelector('[data-serp-slug]');
    var slug = document.querySelector('[data-slug]');
    var cut = function (text, n) { return text.length > n ? text.slice(0, n - 1).trim() + '…' : text; };
    var update = function () {
      var t = (get('meta_title') && get('meta_title').value) || (get('title') && get('title').value) || '…';
      var d = (get('meta_description') && get('meta_description').value) || (get('summary') && get('summary').value) || '…';
      title.textContent = cut(t, 62);
      desc.textContent = cut(d, 158);
      if (slug && slugOut) slugOut.textContent = slug.value || '…';
    };
    ['title', 'meta_title', 'summary', 'meta_description'].forEach(function (f) {
      var el = get(f);
      if (el) el.addEventListener('input', update);
    });
    if (slug) slug.addEventListener('ms:slug', update);
    update();
  });

  // Repeating rows (course highlights): [data-repeater] list, <template data-repeater-template>,
  // [data-repeater-add] and [data-repeater-remove] buttons. Without JavaScript one empty row is always there.
  document.querySelectorAll('[data-repeater]').forEach(function (list) {
    var section = list.parentElement;
    var template = section.querySelector('template[data-repeater-template]');
    var add = section.querySelector('[data-repeater-add]');
    if (!template || !add) return;
    var next = list.children.length;
    var wire = function (row) {
      var remove = row.querySelector('[data-repeater-remove]');
      if (!remove) return;
      remove.hidden = false;
      remove.addEventListener('click', function () {
        if (list.children.length === 1) {
          row.querySelectorAll('input, textarea').forEach(function (el) { el.value = ''; });
          return;
        }
        row.remove();
        add.focus();
      });
    };
    Array.prototype.forEach.call(list.children, wire);
    add.hidden = false;
    add.addEventListener('click', function () {
      var html = template.innerHTML.replace(/__INDEX__/g, String(next++));
      var holder = document.createElement('ol');
      holder.innerHTML = html.trim();
      var row = holder.firstElementChild;
      list.appendChild(row);
      wire(row);
      var first = row.querySelector('input');
      if (first) first.focus();
    });
  });

  // Photo field: preview the chosen file before saving (keeps its own shape), show its size.
  document.querySelectorAll('[data-photo-field]').forEach(function (box) {
    var input = box.querySelector('[data-photo-input]');
    var img = box.querySelector('[data-photo-preview]');
    var empty = box.querySelector('[data-photo-empty]');
    var size = box.querySelector('[data-photo-size]');
    var name = box.querySelector('[data-photo-name]');
    var remove = box.querySelector('[data-photo-remove]');
    var original = img ? img.getAttribute('src') : '';
    if (!input || !img) return;
    var show = function (src) {
      img.hidden = !src;
      if (empty) empty.hidden = !!src;
      if (src) img.src = src; else img.removeAttribute('src');
    };
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (name) name.textContent = file ? file.name : '';
      if (!file) { show(original); return; }
      if (remove) remove.checked = false;
      var reader = new FileReader();
      reader.onload = function () {
        img.removeAttribute('width');
        img.removeAttribute('height');
        show(reader.result);
        img.onload = function () {
          if (size) size.textContent = img.naturalWidth + ' × ' + img.naturalHeight + ' px';
          img.onload = null;
        };
      };
      reader.readAsDataURL(file);
    });
    if (remove) {
      remove.addEventListener('change', function () {
        box.classList.toggle('is-removing', remove.checked);
      });
    }
    // Drag a file onto the drop area.
    var drop = box.querySelector('.ms-drop');
    if (drop) {
      ['dragenter', 'dragover'].forEach(function (type) {
        drop.addEventListener(type, function (e) { e.preventDefault(); drop.classList.add('is-over'); });
      });
      ['dragleave', 'drop'].forEach(function (type) {
        drop.addEventListener(type, function () { drop.classList.remove('is-over'); });
      });
      drop.addEventListener('drop', function (e) {
        e.preventDefault();
        if (e.dataTransfer && e.dataTransfer.files.length) {
          input.files = e.dataTransfer.files;
          input.dispatchEvent(new Event('change'));
        }
      });
    }
  });

  // Long forms that warn before leaving with unsaved changes (<form data-dirty-guard>):
  // see "Unsaved changes" at the end of this file.

  // Form section links: highlight the section in view.
  var formNav = document.querySelector('.ms-form-nav');
  if (formNav && 'IntersectionObserver' in window) {
    var links = {};
    formNav.querySelectorAll('a[href^="#"]').forEach(function (a) { links[a.getAttribute('href').slice(1)] = a; });
    var spy = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        Object.keys(links).forEach(function (id) { links[id].removeAttribute('aria-current'); });
        var link = links[entry.target.id];
        if (link) link.setAttribute('aria-current', 'true');
      });
    }, { rootMargin: '-20% 0px -70% 0px' });
    Object.keys(links).forEach(function (id) {
      var section = document.getElementById(id);
      if (section) spy.observe(section);
    });
  }

  // ── Phase 4: exams and results ─────────────────────────────────────────

  // Lowest whole or half mark at or above a percentage (same rule as ExamSession::threshold).
  function threshold(max, percent) { return Math.ceil(max * percent / 100 * 2 - 1e-9) / 2; }
  function fmt(n) { return String(Math.round(n * 100) / 100); }
  function svgIcon(d) {
    var ns = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24'); svg.setAttribute('width', '16'); svg.setAttribute('height', '16');
    svg.setAttribute('fill', 'none'); svg.setAttribute('stroke', 'currentColor'); svg.setAttribute('stroke-width', '2');
    svg.setAttribute('stroke-linecap', 'round'); svg.setAttribute('stroke-linejoin', 'round'); svg.setAttribute('aria-hidden', 'true');
    d.forEach(function (part) {
      var el = document.createElementNS(ns, part[0]);
      Object.keys(part[1]).forEach(function (k) { el.setAttribute(k, part[1][k]); });
      svg.appendChild(el);
    });
    return svg;
  }

  // Results sheet and single result: the grade follows the score as it is typed.
  // <form data-sheet data-pass data-distinction data-max data-label-*>, rows [data-sheet-row]
  // with [data-sheet-score], [data-sheet-absent] and [data-sheet-grade].
  document.querySelectorAll('form[data-sheet]').forEach(function (form) {
    var max = parseFloat(form.dataset.max);
    var pass = parseFloat(form.dataset.pass);
    var dist = form.dataset.distinction === '' ? null : parseFloat(form.dataset.distinction);
    var summary = form.querySelector('[data-sheet-summary]');
    var summaryText = summary ? summary.textContent : '';
    var rows = Array.prototype.slice.call(form.querySelectorAll('[data-sheet-row]'));

    function grade(row) {
      var input = row.querySelector('[data-sheet-score]');
      var absent = row.querySelector('[data-sheet-absent]');
      if (absent && absent.checked) return ['absent', form.dataset.labelAbsent];
      if (!input || input.value.trim() === '') return ['pending', form.dataset.labelPending];
      var v = parseFloat(input.value.replace(',', '.'));
      if (isNaN(v) || v < 0 || v > max) return null;
      if (v < pass) return ['fail', form.dataset.labelFail];
      if (dist !== null && v >= dist) return ['distinction', form.dataset.labelDistinction];
      return ['pass', form.dataset.labelPass];
    }

    function render(row, initial) {
      var input = row.querySelector('[data-sheet-score]');
      var absent = row.querySelector('[data-sheet-absent]');
      var out = row.querySelector('[data-sheet-grade]');
      if (input) input.disabled = !!(absent && absent.checked);
      row.classList.toggle('is-absent', !!(absent && absent.checked));
      var g = grade(row);
      var box = input ? input.closest('.ms-score') : null;
      if (box) box.classList.toggle('ms-score--error', g === null);
      if (!out || g === null) return;
      if (!initial) {
        var span = document.createElement('span');
        span.className = 'ms-grade ms-grade--' + (g[0] === 'distinction' ? 'pass ms-grade--distinction' : g[0]) + ' is-fresh';
        if (g[0] === 'distinction') span.appendChild(svgIcon([['circle', { cx: 12, cy: 8, r: 6 }], ['path', { d: 'M15.5 13.2 17 22l-5-3-5 3 1.5-8.8' }]]));
        var label = document.createElement('span');
        label.className = 'ms-grade__label';
        label.textContent = g[1];
        span.appendChild(label);
        out.replaceChildren(span);
      }
      var start = row.dataset.start;
      var now = (input ? input.value : '') + '|' + (absent && absent.checked ? 1 : 0);
      if (initial) row.dataset.start = now;
      else row.classList.toggle('is-changed', now !== start);
    }

    function updateSummary() {
      if (!summary) return;
      var changed = form.querySelectorAll('[data-sheet-row].is-changed').length;
      summary.textContent = changed && summary.dataset.unsaved
        ? summary.dataset.unsaved.replace(':count', changed)
        : summaryText;
      summary.classList.toggle('ms-strong', changed > 0);
    }

    rows.forEach(function (row, i) {
      render(row, true);
      var input = row.querySelector('[data-sheet-score]');
      var absent = row.querySelector('[data-sheet-absent]');
      if (input) {
        input.addEventListener('input', function () { render(row); updateSummary(); });
        // Enter moves down the sheet like a spreadsheet; the last row saves.
        input.addEventListener('keydown', function (e) {
          if (e.key !== 'Enter' || rows.length < 2) return;
          var next = rows.slice(i + 1).map(function (r) { return r.querySelector('[data-sheet-score]'); })
            .filter(function (el) { return el && !el.disabled; })[0];
          if (next) { e.preventDefault(); next.focus(); next.select(); }
        });
        input.addEventListener('focus', function () { input.select(); });
      }
      if (absent) absent.addEventListener('change', function () { render(row); updateSummary(); });
    });

    // Single result page: "Sat the exam" / "Absent" radios drive the hidden absent box.
    form.querySelectorAll('[data-outcome]').forEach(function (radio) {
      radio.addEventListener('change', function () {
        var row = form.querySelector('[data-sheet-row]');
        var absent = row && row.querySelector('[data-sheet-absent]');
        if (!absent) return;
        absent.checked = radio.value === 'absent' && radio.checked;
        row.classList.toggle('is-absent', absent.checked);
        render(row);
        if (!absent.checked) { var s = row.querySelector('[data-sheet-score]'); if (s) s.focus(); }
      });
    });
  });

  // File inputs that send their form as soon as a file is picked (paper uploads),
  // and drop areas around them: <label data-drop><input type="file" data-upload-auto></label>
  // On the results sheet (<form data-upload-form>) the paper goes in the background and only
  // that trainee's cell is refreshed, so scores typed but not saved yet stay on the page.
  // Listeners sit on the document because a refreshed cell brings new inputs.
  function errorToast(text) {
    if (!window.MS || !window.MS.toast) return;
    var box = document.querySelector('[data-toasts]');
    var toast = document.createElement('div');
    toast.className = 'ms-toast ms-toast--danger';
    toast.setAttribute('role', 'alert');
    toast.setAttribute('data-toast', '');
    var icon = document.createElement('span');
    icon.className = 'ms-toast__icon';
    icon.appendChild(svgIcon([['circle', { cx: 12, cy: 12, r: 10 }], ['path', { d: 'M12 8v4' }], ['path', { d: 'M12 16h.01' }]]));
    var p = document.createElement('p');
    p.className = 'ms-toast__text';
    p.textContent = text;
    var close = document.createElement('button');
    close.type = 'button';
    close.className = 'ms-toast__close';
    close.setAttribute('data-toast-close', '');
    close.setAttribute('aria-label', (box && box.dataset.dismiss) || 'Dismiss');
    close.appendChild(svgIcon([['path', { d: 'M18 6 6 18' }], ['path', { d: 'm6 6 12 12' }]]));
    var timer = document.createElement('span');
    timer.className = 'ms-toast__timer';
    timer.setAttribute('aria-hidden', 'true');
    toast.append(icon, p, close, timer);
    window.MS.toast(toast);
  }

  function uploadInBackground(form, input, label) {
    var rowId = 'r-' + form.id.replace(/^up-/, '');
    var failed = form.dataset.failed || '';
    var done = function () { if (label) label.classList.remove('is-uploading'); input.value = ''; };
    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (res) {
      if (res.status === 422) {
        return res.json().then(function (data) {
          var errors = (data && data.errors && data.errors.paper) || [];
          errorToast(errors[0] || failed);
          done();
        });
      }
      if (!res.ok || res.redirected && !/\/admin\/exams\//.test(res.url)) {
        // Too big for the server, signed out, or another error.
        errorToast(failed);
        done();
        return;
      }
      return res.text().then(function (html) {
        // Pages kept in memory no longer match: the next visit fetches them fresh.
        var turbo = window.MS.turbo();
        if (turbo && turbo.cache) turbo.cache.clear();
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var fresh = doc.querySelector('#' + rowId + ' .ms-sheet__paper');
        var cell = document.querySelector('#' + rowId + ' .ms-sheet__paper');
        if (fresh && cell) {
          var next = document.importNode(fresh, true);
          cell.replaceWith(next);
          next.classList.add('is-fresh');
        } else {
          done();
        }
        doc.querySelectorAll('[data-toast]').forEach(function (t) { window.MS.toast(document.importNode(t, true)); });
      });
    }).catch(function () { errorToast(failed); done(); });
  }

  document.addEventListener('change', function (e) {
    var input = e.target;
    if (!input.matches || !input.matches('input[type="file"][data-upload-auto]')) return;
    if (!input.files || !input.files.length) return;
    var form = input.form;
    if (!form) return;
    var label = input.closest('label');
    if (label) label.classList.add('is-uploading');
    if (form.hasAttribute('data-upload-form') && window.fetch && window.DOMParser && form.id) {
      uploadInBackground(form, input, label);
      return;
    }
    send(form);
  }, { signal: signal });
  ['dragenter', 'dragover'].forEach(function (type) {
    document.addEventListener(type, function (e) {
      var zone = e.target.closest && e.target.closest('[data-drop]');
      if (!zone) return;
      e.preventDefault();
      zone.classList.add('is-over');
    }, { signal: signal });
  });
  ['dragleave', 'drop'].forEach(function (type) {
    document.addEventListener(type, function (e) {
      var zone = e.target.closest && e.target.closest('[data-drop]');
      if (zone) zone.classList.remove('is-over');
    }, { signal: signal });
  });
  document.addEventListener('drop', function (e) {
    var zone = e.target.closest && e.target.closest('[data-drop]');
    var input = zone && zone.querySelector('input[type="file"]');
    if (!input) return;
    e.preventDefault();
    if (!e.dataTransfer || !e.dataTransfer.files.length) return;
    input.files = e.dataTransfer.files;
    input.dispatchEvent(new Event('change', { bubbles: true }));
  }, { signal: signal });

  // Result page: j / k (or the arrow buttons) go to the next / previous trainee.
  document.addEventListener('keydown', function (e) {
    if (e.metaKey || e.ctrlKey || e.altKey || typing(e.target) || document.querySelector('dialog[open]')) return;
    var link = document.querySelector('a[data-key="' + e.key.toLowerCase() + '"]');
    if (link) { e.preventDefault(); go(link.href); }
  }, { signal: signal });

  // Exam form: show what the pass and distinction marks mean in points, and a scale.
  document.querySelectorAll('[data-marking]').forEach(function (box) {
    var max = box.querySelector('[data-marking-max]');
    var pass = box.querySelector('[data-marking-pass]');
    var has = box.querySelector('[data-marking-has-distinction]');
    var dist = box.querySelector('[data-marking-distinction]');
    var passHint = box.querySelector('[data-marking-pass-hint]');
    var distHint = box.querySelector('[data-marking-distinction-hint]');
    var bands = {
      fail: box.querySelector('[data-scale-fail]'),
      pass: box.querySelector('[data-scale-pass]'),
      dist: box.querySelector('[data-scale-distinction]')
    };
    var distKey = box.querySelector('[data-scale-distinction-key]');
    function clamp(v) { return Math.max(0, Math.min(100, v)); }
    function update() {
      var m = parseInt(max.value, 10) || 0;
      var p = clamp(parseInt(pass.value, 10) || 0);
      var on = !has || has.checked;
      var d = on ? clamp(parseInt(dist.value, 10) || 100) : 100;
      if (dist) dist.disabled = !on;
      if (passHint) passHint.textContent = m && p ? box.dataset.hintPass.replace(':score', fmt(threshold(m, p))).replace(':max', m) : '';
      if (distHint) distHint.textContent = on && m && d ? box.dataset.hintDistinction.replace(':score', fmt(threshold(m, d))).replace(':max', m) : box.dataset.hintNone;
      if (bands.fail) { bands.fail.setAttribute('width', p); }
      if (bands.pass) { bands.pass.setAttribute('x', p); bands.pass.setAttribute('width', Math.max(0, d - p)); }
      if (bands.dist) { bands.dist.setAttribute('x', d); bands.dist.setAttribute('width', on ? 100 - d : 0); }
      if (distKey) distKey.hidden = !on;
    }
    [max, pass, has, dist].forEach(function (el) { if (el) { el.addEventListener('input', update); el.addEventListener('change', update); } });
    update();
  });

  // Reviewer portal: zoom, rotate and pan a scanned paper. View only: no right-click
  // "Save image", no dragging the picture out. Keys: + / - zoom, 0 fit, r rotate.
  document.querySelectorAll('[data-viewer]').forEach(function (viewer) {
    var stage = viewer.querySelector('[data-viewer-stage]');
    var sheet = viewer.querySelector('[data-viewer-sheet]');
    var img = viewer.querySelector('[data-viewer-img]');
    var level = viewer.querySelector('[data-viewer-level]');
    if (!stage || !sheet) return;
    ['contextmenu', 'dragstart', 'copy'].forEach(function (type) {
      sheet.addEventListener(type, function (e) { e.preventDefault(); });
    });
    if (!img) return;

    var zoom = 1, turn = 0, steps = [0.5, 0.75, 1, 1.25, 1.5, 2, 2.5, 3];
    var zoomOut = viewer.querySelector('[data-viewer-zoom="-1"]');
    var zoomIn = viewer.querySelector('[data-viewer-zoom="1"]');

    function render() {
      var sideways = turn % 180 !== 0;
      var room = stage.clientWidth - parseFloat(getComputedStyle(stage).paddingLeft) - parseFloat(getComputedStyle(stage).paddingRight);
      var ratio = img.naturalWidth ? img.naturalHeight / img.naturalWidth : 1.414;
      if (!sideways) {
        sheet.style.width = (zoom * 100) + '%';
        sheet.style.height = '';
        img.style.position = ''; img.style.width = ''; img.style.left = ''; img.style.top = '';
        img.style.transform = turn ? 'rotate(' + turn + 'deg)' : '';
      } else {
        var visualW = room * zoom, imgW = visualW / ratio;
        sheet.style.width = visualW + 'px';
        sheet.style.height = imgW + 'px';
        img.style.position = 'absolute';
        img.style.width = imgW + 'px';
        img.style.left = '50%'; img.style.top = '50%';
        img.style.transform = 'translate(-50%, -50%) rotate(' + turn + 'deg)';
      }
      stage.classList.toggle('is-zoomed', zoom > 1);
      if (level) level.textContent = Math.round(zoom * 100) + '%';
      if (zoomOut) zoomOut.disabled = zoom <= steps[0];
      if (zoomIn) zoomIn.disabled = zoom >= steps[steps.length - 1];
    }
    function step(dir) {
      var i = steps.indexOf(zoom);
      zoom = steps[Math.max(0, Math.min(steps.length - 1, (i < 0 ? 2 : i) + dir))];
      render();
    }
    viewer.querySelectorAll('[data-viewer-zoom]').forEach(function (b) {
      b.addEventListener('click', function () { step(parseInt(b.getAttribute('data-viewer-zoom'), 10)); });
    });
    var rotate = viewer.querySelector('[data-viewer-rotate]');
    if (rotate) rotate.addEventListener('click', function () { turn = (turn + 90) % 360; render(); });
    var fit = viewer.querySelector('[data-viewer-fit]');
    if (fit) fit.addEventListener('click', function () { zoom = 1; turn = 0; render(); stage.scrollTo(0, 0); });
    img.addEventListener('load', render);
    window.addEventListener('resize', function () { if (turn % 180) render(); }, { signal: signal });

    // Drag to pan when zoomed in.
    var drag = null;
    stage.addEventListener('pointerdown', function (e) {
      if (zoom <= 1 || e.button !== 0) return;
      drag = { x: e.clientX, y: e.clientY, left: stage.scrollLeft, top: stage.scrollTop };
      stage.classList.add('is-dragging');
      stage.setPointerCapture(e.pointerId);
    });
    stage.addEventListener('pointermove', function (e) {
      if (!drag) return;
      stage.scrollLeft = drag.left - (e.clientX - drag.x);
      stage.scrollTop = drag.top - (e.clientY - drag.y);
    });
    ['pointerup', 'pointercancel'].forEach(function (type) {
      stage.addEventListener(type, function () { drag = null; stage.classList.remove('is-dragging'); });
    });

    document.addEventListener('keydown', function (e) {
      if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.altKey || typing(e.target) || document.querySelector('dialog[open]')) return;
      if (e.key === '+' || e.key === '=') { e.preventDefault(); step(1); }
      else if (e.key === '-' || e.key === '_') { e.preventDefault(); step(-1); }
      else if (e.key === '0') { e.preventDefault(); zoom = 1; turn = 0; render(); }
      else if (e.key === 'r' || e.key === 'R') { e.preventDefault(); turn = (turn + 90) % 360; render(); }
    }, { signal: signal });
    render();
  });

  // Review form: a query needs a comment, an approval does not.
  document.querySelectorAll('[data-verdict]').forEach(function (radio) {
    var form = radio.form;
    var hint = form && form.querySelector('[data-comment-hint]');
    var box = form && form.querySelector('textarea[name="body"]');
    if (!hint || !box) return;
    var labels = { query: hint.getAttribute('data-required') || hint.textContent, approved: hint.getAttribute('data-optional') || hint.textContent };
    radio.addEventListener('change', function () {
      var query = radio.checked && radio.value === 'query';
      if (!radio.checked) return;
      hint.textContent = query ? labels.query : labels.approved;
      box.required = query;
      if (query && !box.value.trim()) box.focus();
    });
  });

  // Stop double submits on any form marked data-once.
  document.querySelectorAll('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.setAttribute('aria-disabled', 'true'); });
    });
  });
});

// ---- Next level (Dec 2026): phone action bar, swipe rows, two-step booking, bulk actions ----
window.MS.onPage(function (signal) {
  'use strict';
  var phone = window.matchMedia('(max-width: 640px)');

  // Phone action bar: slides in once the visitor has scrolled a little.
  var bar = document.querySelector('[data-actionbar]');
  if (bar) {
    var showBar = function () { bar.classList.toggle('is-shown', window.scrollY > 240); };
    showBar();
    window.addEventListener('scroll', showBar, { passive: true, signal: signal });
  }

  // Swipe rows on phones: <div data-swipe> gets dots that follow the scroll and jump on tap.
  document.querySelectorAll('[data-swipe]').forEach(function (row) {
    var dots = document.createElement('div');
    dots.setAttribute('data-ms-gen', '');
    dots.className = 'ms-swipe-dots';
    row.insertAdjacentElement('afterend', dots);
    var items = function () { return Array.prototype.filter.call(row.children, function (el) { return el.offsetParent !== null; }); };
    var build = function () {
      dots.textContent = '';
      if (!phone.matches) return;
      items().forEach(function (item, i) {
        var b = document.createElement('button');
        b.type = 'button';
        b.setAttribute('aria-label', String(i + 1) + ' / ' + items().length);
        b.addEventListener('click', function () { item.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'start' }); });
        dots.appendChild(b);
      });
      mark();
    };
    var mark = function () {
      var list = items();
      if (!list.length) return;
      var x = Math.abs(row.scrollLeft);
      var w = list[0].getBoundingClientRect().width + 12;
      var current = Math.min(list.length - 1, Math.round(x / w));
      if (row.scrollWidth - row.clientWidth - x < 4) current = list.length - 1;
      Array.prototype.forEach.call(dots.children, function (d, i) { d.setAttribute('aria-current', String(i === current)); });
    };
    row.addEventListener('scroll', function () { window.requestAnimationFrame(mark); }, { passive: true });
    if (phone.addEventListener) phone.addEventListener('change', build, { signal: signal });
    build();
  });

  // Booking form on phones: step 1 course and date, step 2 your details.
  var form = document.querySelector('form[data-steps]');
  if (form) {
    var go = function (n, focus) {
      form.setAttribute('data-step-now', String(n));
      form.classList.add('is-stepping');
      if (!phone.matches) return;
      var top = form.getBoundingClientRect().top + window.scrollY - 90;
      if (window.scrollY > top) window.scrollTo({ top: top, behavior: 'smooth' });
      if (focus) {
        var first = form.querySelector('[data-step="' + n + '"] input:not([type=hidden]):not([type=radio]), [data-step="' + n + '"] .ms-step-back');
        if (first) first.focus({ preventScroll: true });
      }
    };
    go(form.getAttribute('data-steps-start') === '2' ? 2 : 1, false);
    var error = form.querySelector('[data-step-error]');
    var next = form.querySelector('[data-step-next]');
    if (next) next.addEventListener('click', function () {
      var type = form.querySelector('input[name="request_type"]:checked');
      var picked = form.querySelector('input[name="course_session_id"]:checked');
      if (type && type.value === 'public_seat' && !picked) { error.hidden = false; return; }
      error.hidden = true;
      go(2, true);
    });
    form.querySelectorAll('input[name="course_session_id"], input[name="request_type"]').forEach(function (r) {
      r.addEventListener('change', function () { if (error) error.hidden = true; });
    });
    var back = form.querySelector('[data-step-back]');
    if (back) back.addEventListener('click', function () { go(1, false); });
  }

  // Bulk selection: <input data-check-all="group">, rows <input data-check="group">,
  // a bar [data-bulkbar="group"] with [data-bulk-count] and [data-bulk-clear].
  document.querySelectorAll('[data-check-all]').forEach(function (all) {
    var group = all.getAttribute('data-check-all');
    var boxes = document.querySelectorAll('[data-check="' + group + '"]');
    var barEl = document.querySelector('[data-bulkbar="' + group + '"]');
    var count = barEl && barEl.querySelector('[data-bulk-count]');
    var sync = function () {
      var n = Array.prototype.filter.call(boxes, function (b) { return b.checked; }).length;
      all.checked = n > 0 && n === boxes.length;
      all.indeterminate = n > 0 && n < boxes.length;
      if (count) count.textContent = n === 1 ? count.getAttribute('data-one') : count.getAttribute('data-many').replace(':count', String(n));
    };
    all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); sync(); });
    boxes.forEach(function (b) { b.addEventListener('change', sync); });
    var clear = barEl && barEl.querySelector('[data-bulk-clear]');
    if (clear) clear.addEventListener('click', function () { boxes.forEach(function (b) { b.checked = false; }); sync(); all.focus(); });
    sync();
  });
});

// ---- Unsaved changes (Dec 2026) ----------------------------------------------
// <form data-dirty-guard>: when its fields differ from how the page loaded, leaving through a
// link, a menu, a keyboard shortcut, the Back button or another form on the page asks first
// in our own "Leave without saving?" dialog (partials/leave-dialog). Saving the form itself
// never asks. Closing the tab, reloading or typing an address can only use the browser's own
// question: no site can restyle that one, so it stays as the last safety net.
(function () {
  'use strict';
  var MS = window.MS;
  var forms = [];
  var leaving = false;
  var touched = false;

  // What the form would send, as one string. form.elements also holds fields placed elsewhere
  // with form="…", and leaves out fields that belong to another form (the sheet's paper inputs).
  function state(form) {
    return Array.prototype.map.call(form.elements, function (el) {
      if (!el.name || el.type === 'submit' || el.type === 'button') return '';
      if (el.type === 'checkbox' || el.type === 'radio') return el.name + '=' + (el.checked ? el.value : '');
      if (el.type === 'file') return el.name + '=' + Array.prototype.map.call(el.files || [], function (f) { return f.name + f.size; }).join(',');
      if (el.multiple && el.options) return el.name + '=' + Array.prototype.filter.call(el.options, function (o) { return o.selected; }).map(function (o) { return o.value; }).join(',');
      return el.name + '=' + el.value;
    }).join('&');
  }
  function snapshot() {
    forms.forEach(function (form) {
      form._msStart = state(form);
      // Sent back with errors: what is on screen is not saved either.
      form._msUnsaved = !!form.querySelector('[aria-invalid="true"], .ms-error');
    });
  }
  function dirty() {
    if (leaving) return false;
    return forms.some(function (form) {
      return document.contains(form) && (form._msUnsaved || (form._msStart !== undefined && state(form) !== form._msStart));
    });
  }
  MS.isDirty = dirty;

  // Our dialog; resolves true to leave. Falls back to plain leaving when it is missing.
  function ask() {
    return new Promise(function (resolve) {
      var dialog = document.querySelector('[data-leave-dialog]');
      if (!dialog || typeof dialog.showModal !== 'function') { resolve(true); return; }
      document.querySelectorAll('dialog[open]').forEach(function (d) { if (d !== dialog) d.close(); });
      var go = dialog.querySelector('[data-leave-go]');
      var stay = dialog.querySelector('[data-leave-stay]');
      var answered = false;
      var finish = function (answer) {
        if (answered) return;
        answered = true;
        go.removeEventListener('click', onGo);
        stay.removeEventListener('click', onStay);
        dialog.removeEventListener('close', onClose);
        dialog.removeEventListener('click', onBackdrop);
        if (dialog.open) dialog.close();
        resolve(answer);
      };
      var onGo = function () { finish(true); };
      var onStay = function () { finish(false); };
      var onClose = function () { finish(false); };   // Escape
      var onBackdrop = function (e) { if (e.target === dialog) finish(false); };
      go.addEventListener('click', onGo);
      stay.addEventListener('click', onStay);
      dialog.addEventListener('close', onClose);
      dialog.addEventListener('click', onBackdrop);
      dialog.showModal();
      stay.focus();
    });
  }

  // Go to a page; asks first when there are unsaved changes.
  MS.go = function (url) {
    if (!dirty()) { MS.visit(url); return; }
    ask().then(function (ok) { if (ok) { leaving = true; MS.visit(url); } });
  };

  // Each page: find its guarded forms and note how they look before anyone types.
  // Taken now, and again once every script (date pickers, slugs) has run, unless someone
  // has already started typing by then.
  MS.onPage(function () {
    forms = Array.prototype.slice.call(document.querySelectorAll('form[data-dirty-guard]'));
    leaving = false;
    touched = false;
    if (!forms.length) return;
    snapshot();
    var again = function () { if (!touched) snapshot(); };
    if (document.readyState !== 'complete') window.addEventListener('load', again, { once: true });
    else setTimeout(again, 0);
  });
  ['input', 'change'].forEach(function (type) {
    document.addEventListener(type, function (e) { if (e.isTrusted) touched = true; }, true);
  });
  // A page kept in memory shows its forms as they were loaded, not with edits that were
  // left without saving.
  document.addEventListener('ms:before-cache', function () {
    forms.forEach(function (form) { if (document.contains(form)) form.reset(); });
  });

  // Page changes in place (Turbo): links, menus, the search palette, table rows, shortcuts.
  document.addEventListener('turbo:before-visit', function (e) {
    if (!dirty()) return;
    e.preventDefault();
    var url = e.detail.url;
    ask().then(function (ok) { if (ok) { leaving = true; MS.visit(url); } });
  });

  // Links Turbo does not take (data-turbo="false", or Turbo missing): a full page load.
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || a.hasAttribute('download') || (a.target && a.target !== '_self')) return;
    if (MS.turbo() && !a.closest('[data-turbo="false"]')) return;   // asked in turbo:before-visit
    var url = new URL(a.href, window.location.href);
    if (!/^https?:$/.test(url.protocol)) return;   // mailto:, tel:, whatsapp
    if (url.origin === window.location.origin && url.pathname === window.location.pathname
        && url.search === window.location.search && url.hash) return;   // a jump on this page
    if (!dirty()) return;
    e.preventDefault();
    ask().then(function (ok) { if (ok) { leaving = true; window.location.href = a.href; } });
  });

  // Forms: the guarded form saving is the point, never ask. Another form that would take the
  // page away (sign out, publish, delete) asks first. Caught before its own handlers (and
  // before Turbo) so a cancelled leave does not leave its button greyed out.
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (leaving || forms.indexOf(form) !== -1) return;
    var submitter = e.submitter || null;
    var target = (submitter && submitter.getAttribute('formtarget')) || form.getAttribute('target');
    if (target && target !== '_self') return;
    if (!dirty()) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    ask().then(function (ok) {
      if (!ok) return;
      leaving = true;
      if (typeof form.requestSubmit === 'function') form.requestSubmit(submitter && submitter.form === form ? submitter : undefined);
      else form.submit();
    });
  }, true);
  document.addEventListener('submit', function (e) {
    if (!e.defaultPrevented && forms.indexOf(e.target) !== -1) leaving = true;
  });
  // A save that came back with errors renders the form again: guard it again.
  document.addEventListener('turbo:submit-end', function (e) {
    if (!e.detail.success) leaving = false;
  });

  // Back and Forward inside the site: the page would change in place without unloading, so
  // the browser would not ask. Step back to this page first, then ask in our dialog.
  // Heard before Turbo's own listener (instant.js adds it first, in <head>).
  var returning = false;
  window.Maurisafe = window.Maurisafe || {};
  window.Maurisafe.onPopState = function (e) {
    if (returning) { returning = false; e.stopImmediatePropagation(); return; }
    var turbo = MS.turbo();
    if (!turbo || !dirty()) return;
    var to = e.state && e.state.turbo && e.state.turbo.restorationIndex;
    var here = turbo.session.history.currentIndex;
    if (typeof to !== 'number' || to === here) return;
    e.stopImmediatePropagation();   // Turbo does not swap the page
    var steps = here - to;
    returning = true;
    window.history.go(steps);       // the address bar shows this page again
    ask().then(function (ok) {
      if (!ok) return;
      leaving = true;
      window.history.go(-steps);
    });
  };

  // Closing the tab, reloading, typing an address: only the browser can ask here.
  window.addEventListener('beforeunload', function (e) {
    if (!dirty()) return;
    e.preventDefault();
    e.returnValue = '';
  });
  // Coming back with the Back button from a page that was left on purpose.
  window.addEventListener('pageshow', function (e) { if (e.persisted) { leaving = false; snapshot(); } });
})();
