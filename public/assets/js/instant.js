/*
 * Maurisafe: instant page changes. Loaded in <head>, before the page draws, and kept tiny.
 *
 * Chrome and Edge get the next page ready while the pointer rests on a link (speculation
 * rules in partials/speculation-rules.blade.php), so the click shows it at once.
 * A page made ready that way is "prerendered": it exists but nobody sees it yet.
 * This file keeps such a page still until it is shown:
 *   - CSS animations wait (html.is-prerendering, see maurisafe.css "Instant page changes")
 *   - scripts that animate, start timers or move focus wait (Maurisafe.whenShown)
 * Every other browser loads pages as before; nothing here changes how they behave.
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

  /** Run fn now, or the moment a prerendered page is shown. */
  window.Maurisafe.whenShown = function (fn) {
    if (prerendering) waiting.push(fn); else fn();
  };
})();
