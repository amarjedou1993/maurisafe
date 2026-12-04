/*
 * Maurisafe: first paint. Loaded in <head>, before the page draws, and kept tiny.
 *
 * Page changes inside the site are swapped in place by Turbo (see maurisafe.js
 * "Page changes"). The browser itself may still build a page before it is shown
 * ("prerendered"), for example Chrome when an address typed in the bar is likely.
 * This file keeps such a page still until it is shown:
 *   - CSS animations wait (html.is-prerendering, see page-transitions.css)
 *   - scripts that animate, start timers or move focus wait (Maurisafe.whenShown)
 */
(function () {
  'use strict';

  var root = document.documentElement;

  // Set here, before the first paint, rather than in maurisafe.js (deferred), so the
  // page never draws once without them and then shifts. maurisafe.js adds them again.
  root.classList.add('ms-js');
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!reduce && 'IntersectionObserver' in window) root.classList.add('ms-motion');

  var waiting = [];
  var prerendering = document.prerendering === true;

  if (prerendering) {
    root.classList.add('is-prerendering');
    document.addEventListener('prerenderingchange', function () {
      prerendering = false;
      root.classList.remove('is-prerendering');
      var run = waiting;
      waiting = [];
      run.forEach(function (fn) { fn(); });
    }, { once: true });
  }

  window.Maurisafe = window.Maurisafe || {};

  // Back and Forward: maurisafe.js may need to ask about unsaved changes before the page
  // changes. This listener is added here, before Turbo's own, so it is heard first.
  window.addEventListener('popstate', function (e) {
    if (window.Maurisafe.onPopState) window.Maurisafe.onPopState(e);
  });

  /** Run fn now, or the moment a prerendered page is shown. */
  window.Maurisafe.whenShown = function (fn) {
    if (prerendering) waiting.push(fn); else fn();
  };
})();
