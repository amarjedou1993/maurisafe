/*
 * Maurisafe date, date range and time picker. No framework, no build step.
 *
 * Replaces the browser's own date and time pop-ups with a branded one, in English
 * and Arabic (right to left). Without JavaScript the plain <input type="date"> and
 * <input type="time"> fields still work, so nothing depends on this file.
 *
 * It picks up, on its own:
 *   <input type="date">                         single date
 *   <input type="time">                         time of day (5 minute steps)
 *   .ms-daterange with two date inputs          "from – to" range (filters)
 * Options on a date input:
 *   data-dp-after="starts_on"   a "last day" field: shows the span from that first day
 *   data-dp-view="years"        opens on the year grid when empty (date of birth)
 *   data-dp-age                 shows the age instead of "in 3 days"
 *
 * The original input stays in the form (as type="hidden") and keeps the value in
 * the usual Y-m-d / H:i format, so controllers and validation are unchanged.
 * Load after maurisafe.js: the filter bars listen to "change" on these inputs, and
 * fields are set up on every page shown (MS.onPage, see "Page changes" there).
 */
(function () {
  'use strict';

  var doc = document;
  var root = doc.documentElement;
  var rtl = root.getAttribute('dir') === 'rtl';
  var lang = /^ar/i.test(root.getAttribute('lang') || '') ? 'ar' : 'en';
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var sheetQuery = window.matchMedia('(max-width: 640px)');

  // ---- Words (two languages only, so they live here rather than in lang/ar.json) ----
  var WORDS = {
    en: {
      months: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
      monthsShort: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
      days: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
      daysShort: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
      daysMin: ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'],
      pick: 'Pick a date', pickTime: 'Pick a time', any: 'Any date',
      today: 'Today', clear: 'Clear', done: 'Done', close: 'Close',
      prevMonth: 'Previous month', nextMonth: 'Next month',
      prevYear: 'Previous year', nextYear: 'Next year',
      prevYears: 'Earlier years', nextYears: 'Later years',
      chooseView: 'Choose month and year',
      from: 'From', to: 'To', dates: 'Dates', time: 'Time',
      pickFirst: 'Pick the first day', pickLast: 'Now pick the last day',
      hour: 'Hour', minute: 'Minute',
      keys: 'Arrows to move · Enter to pick',
      selected: 'Selected', age: 'Age :n',
      presets: {
        today: 'Today', week: 'This week', month: 'This month', last7: 'Last 7 days',
        last30: 'Last 30 days', lastMonth: 'Last month', next30: 'Next 30 days', year: 'This year'
      },
      dayCount: function (n) { return n === 1 ? '1 day' : n + ' days'; }
    },
    ar: {
      months: ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
      monthsShort: ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
      days: ['الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت', 'الأحد'],
      daysShort: ['الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت', 'الأحد'],
      daysMin: ['اثن', 'ثلا', 'أرب', 'خمي', 'جمع', 'سبت', 'أحد'],
      pick: 'اختر تاريخًا', pickTime: 'اختر الوقت', any: 'كل التواريخ',
      today: 'اليوم', clear: 'مسح', done: 'تم', close: 'إغلاق',
      prevMonth: 'الشهر السابق', nextMonth: 'الشهر التالي',
      prevYear: 'السنة السابقة', nextYear: 'السنة التالية',
      prevYears: 'سنوات سابقة', nextYears: 'سنوات لاحقة',
      chooseView: 'اختر الشهر والسنة',
      from: 'من', to: 'إلى', dates: 'التواريخ', time: 'الوقت',
      pickFirst: 'اختر اليوم الأول', pickLast: 'الآن اختر اليوم الأخير',
      hour: 'الساعة', minute: 'الدقيقة',
      keys: 'الأسهم للتنقل · Enter للاختيار',
      selected: 'محدد', age: 'العمر :n',
      presets: {
        today: 'اليوم', week: 'هذا الأسبوع', month: 'هذا الشهر', last7: 'آخر 7 أيام',
        last30: 'آخر 30 يومًا', lastMonth: 'الشهر الماضي', next30: 'الـ 30 يومًا القادمة', year: 'هذه السنة'
      },
      dayCount: function (n) {
        if (n === 1) return 'يوم واحد';
        if (n === 2) return 'يومان';
        if (n <= 10) return n + ' أيام';
        return n + ' يومًا';
      }
    }
  };
  var W = WORDS[lang];
  var PRESETS = ['today', 'week', 'month', 'last7', 'last30', 'lastMonth', 'next30', 'year'];

  var ICONS = {
    prev: '<path d="m15 18-6-6 6-6"/>',
    next: '<path d="m9 18 6-6-6-6"/>',
    down: '<path d="m6 9 6 6 6-6"/>',
    close: '<path d="M18 6 6 18M6 6l12 12"/>',
    calendar: '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    arrow: '<path d="M5 12h14M13 6l6 6-6 6"/>'
  };
  function icon(name, cls) {
    return '<svg class="' + (cls || '') + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ICONS[name] + '</svg>';
  }
  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
  }

  // ---- Dates (local calendar days at midnight; Mauritania has no daylight saving) ----
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function iso(d) { return d ? d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) : ''; }
  function parse(s) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || '');
    if (!m) return null;
    var d = new Date(+m[1], +m[2] - 1, +m[3]);
    return d.getMonth() === +m[2] - 1 ? d : null;
  }
  function today() { var n = new Date(); return new Date(n.getFullYear(), n.getMonth(), n.getDate()); }
  function addDays(d, n) { return new Date(d.getFullYear(), d.getMonth(), d.getDate() + n); }
  function addMonths(d, n) {
    var first = new Date(d.getFullYear(), d.getMonth() + n, 1);
    var last = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate();
    return new Date(first.getFullYear(), first.getMonth(), Math.min(d.getDate(), last));
  }
  function monthStart(d) { return new Date(d.getFullYear(), d.getMonth(), 1); }
  function monthEnd(d) { return new Date(d.getFullYear(), d.getMonth() + 1, 0); }
  function weekday(d) { return (d.getDay() + 6) % 7; } // Monday = 0
  function same(a, b) { return !!a && !!b && a.getTime() === b.getTime(); }
  function daysBetween(a, b) { return Math.round((b - a) / 864e5); }
  function clamp(d, min, max) { if (min && d < min) return min; if (max && d > max) return max; return d; }

  function fmtDay(d) { return d.getDate() + ' ' + W.monthsShort[d.getMonth()]; }
  function fmtShort(d) { return fmtDay(d) + ' ' + d.getFullYear(); }
  function fmtFull(d) { return W.days[weekday(d)] + ' ' + d.getDate() + ' ' + W.months[d.getMonth()] + ' ' + d.getFullYear(); }
  function fmtRange(a, b) {
    if (!a && !b) return '';
    if (!b || same(a, b)) return fmtShort(a || b);
    if (!a) return '… – ' + fmtShort(b);
    if (a.getFullYear() === b.getFullYear()) {
      if (a.getMonth() === b.getMonth()) return a.getDate() + '–' + fmtShort(b);
      return fmtDay(a) + ' – ' + fmtShort(b);
    }
    return fmtShort(a) + ' – ' + fmtShort(b);
  }
  var rtf = window.Intl && Intl.RelativeTimeFormat ? new Intl.RelativeTimeFormat(lang === 'ar' ? 'ar-u-nu-latn' : 'en', { numeric: 'auto' }) : null;
  function relative(d) {
    if (!rtf || !d) return '';
    var n = daysBetween(today(), d);
    if (Math.abs(n) < 45) return rtf.format(n, 'day');
    if (Math.abs(n) < 365) return rtf.format(Math.round(n / 30.44), 'month');
    return rtf.format(Math.round(n / 365.25), 'year');
  }
  function age(d) {
    var t = today();
    var years = t.getFullYear() - d.getFullYear();
    if (t.getMonth() < d.getMonth() || (t.getMonth() === d.getMonth() && t.getDate() < d.getDate())) years--;
    return years >= 0 ? W.age.replace(':n', years) : '';
  }
  function presetRange(key) {
    var t = today();
    switch (key) {
      case 'today': return [t, t];
      case 'week': return [addDays(t, -weekday(t)), addDays(t, 6 - weekday(t))];
      case 'month': return [monthStart(t), monthEnd(t)];
      case 'last7': return [addDays(t, -6), t];
      case 'last30': return [addDays(t, -29), t];
      case 'lastMonth': var p = addMonths(monthStart(t), -1); return [p, monthEnd(p)];
      case 'next30': return [t, addDays(t, 29)];
      case 'year': return [new Date(t.getFullYear(), 0, 1), new Date(t.getFullYear(), 11, 31)];
    }
    return [null, null];
  }

  function fire(input) {
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
  }
  function make(tag, cls, html) {
    var el = doc.createElement(tag);
    if (cls) el.className = cls;
    if (html) el.innerHTML = html;
    return el;
  }
  function labelFor(id) {
    var label = id ? doc.querySelector('label[for="' + id + '"]') : null;
    if (!label) return '';
    // The label's own words, without the "optional" tag.
    var text = '';
    label.childNodes.forEach(function (n) { if (n.nodeType === 3) text += n.textContent; });
    return text.trim() || label.textContent.trim();
  }

  // ---- Fields --------------------------------------------------------------

  var controls = {}; // by the input's original id

  function enhanceField(input, mode) {
    var id = input.id;
    input.setAttribute('data-dp-type', mode);
    var wrap = make('div', 'ms-dp-wrap');
    input.parentNode.insertBefore(wrap, input);
    var btn = make('button', 'ms-input ms-dp-field');
    btn.type = 'button';
    btn.setAttribute('aria-haspopup', 'dialog');
    btn.setAttribute('aria-expanded', 'false');
    if (id) { btn.id = id; input.id = id + '__value'; }
    ['aria-invalid', 'aria-describedby'].forEach(function (a) { if (input.hasAttribute(a)) btn.setAttribute(a, input.getAttribute(a)); });
    btn.disabled = input.disabled;
    wrap.appendChild(btn);
    wrap.appendChild(input);

    var ctrl = {
      mode: mode,
      input: input,
      trigger: btn,
      anchor: btn,
      box: wrap,
      label: labelFor(id),
      required: input.required,
      min: mode === 'date' ? parse(input.min) : null,
      max: mode === 'date' ? parse(input.max) : null,
      startView: input.getAttribute('data-dp-view'),
      showAge: input.hasAttribute('data-dp-age'),
      after: input.getAttribute('data-dp-after')
    };
    input.type = 'hidden';
    input.removeAttribute('dir');

    if (!ctrl.required) {
      var clear = make('button', 'ms-dp-clear', icon('close'));
      clear.type = 'button';
      clear.setAttribute('aria-label', W.clear + (ctrl.label ? ' · ' + ctrl.label : ''));
      clear.addEventListener('click', function () {
        input.value = '';
        ctrl.paint();
        fire(input);
        afterCommit(ctrl);
        btn.focus();
      });
      wrap.appendChild(clear);
      ctrl.clearBtn = clear;
    }

    ctrl.paint = function () {
      var v = input.value;
      var html, empty = !v;
      if (mode === 'time') {
        html = '<span class="ms-dp-tile ms-dp-tile--icon" aria-hidden="true">' + icon('clock') + '</span>' +
          '<span class="ms-dp-field__text">' + (v ? esc(v.slice(0, 5)) : esc(W.pickTime)) + '</span>';
      } else {
        var d = parse(v);
        empty = !d;
        var note = '';
        if (d && ctrl.showAge) note = age(d);
        else if (d && ctrl.after && controls[ctrl.after] && parse(controls[ctrl.after].input.value)) {
          var s = parse(controls[ctrl.after].input.value);
          if (d >= s) note = W.dayCount(daysBetween(s, d) + 1);
        } else if (d) note = relative(d);
        html = (d
          ? '<span class="ms-dp-tile" aria-hidden="true"><span class="ms-dp-tile__d">' + d.getDate() + '</span></span>'
          : '<span class="ms-dp-tile ms-dp-tile--icon" aria-hidden="true">' + icon('calendar') + '</span>') +
          '<span class="ms-dp-field__text">' + esc(d ? fmtShort(d) : W.pick) + '</span>' +
          (note ? '<span class="ms-dp-field__note">' + esc(note) + '</span>' : '');
      }
      btn.innerHTML = html + icon('down', 'ms-dp-field__chev');
      btn.classList.toggle('is-empty', empty);
      wrap.classList.toggle('has-value', !empty);
      if (ctrl.clearBtn) ctrl.clearBtn.hidden = empty;
    };
    ctrl.paint();

    btn.addEventListener('click', function () { open(ctrl); });
    btn.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); open(ctrl); }
    });
    if (id) controls[id] = ctrl;
    return ctrl;
  }

  function enhanceRange(box) {
    var inputs = box.querySelectorAll('input[type="date"]');
    if (inputs.length !== 2) return;
    var from = inputs[0], to = inputs[1];
    var groupLabel = box.getAttribute('aria-label') || W.dates;
    var btn = make('button', 'ms-daterange__btn');
    btn.type = 'button';
    btn.setAttribute('aria-haspopup', 'dialog');
    btn.setAttribute('aria-expanded', 'false');
    var clear = make('button', 'ms-daterange__clear', icon('close'));
    clear.type = 'button';
    clear.setAttribute('aria-label', W.clear + ' · ' + groupLabel);
    from.type = 'hidden';
    to.type = 'hidden';
    from.setAttribute('data-dp-type', 'date');
    to.setAttribute('data-dp-type', 'date');
    from.removeAttribute('min'); from.removeAttribute('max');
    to.removeAttribute('min'); to.removeAttribute('max');
    box.insertBefore(btn, from);
    box.appendChild(clear);
    box.querySelectorAll('.ms-daterange__dash').forEach(function (d) { d.remove(); });
    box.classList.add('is-enhanced');

    var ctrl = { mode: 'range', from: from, to: to, trigger: btn, anchor: box, box: box, label: groupLabel };
    ctrl.paint = function () {
      var a = parse(from.value), b = parse(to.value);
      var text = a || b ? fmtRange(a, b) : W.any;
      btn.innerHTML = '<span class="ms-daterange__text">' + esc(text) + '</span>' + icon('down', 'ms-daterange__chev');
      btn.setAttribute('aria-label', groupLabel + ': ' + text);
      box.classList.toggle('has-value', !!(a || b));
      clear.hidden = !(a || b);
    };
    ctrl.paint();
    btn.addEventListener('click', function () { open(ctrl); });
    btn.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); open(ctrl); }
    });
    clear.addEventListener('click', function () {
      from.value = ''; to.value = '';
      ctrl.paint();
      fire(to);
    });
  }

  // A first day moved past the last day: drop the last day.
  function afterCommit(ctrl) {
    Object.keys(controls).forEach(function (k) {
      var other = controls[k];
      if (other.after && controls[other.after] === ctrl) {
        var s = parse(ctrl.input.value), e = parse(other.input.value);
        if (s && e && e < s) { other.input.value = ''; fire(other.input); }
        other.paint();
      }
    });
  }

  // ---- The pop-up -----------------------------------------------------------

  var pop, backdrop, live, st = null, hideTimer = null;

  var listening = false;
  function build() {
    if (pop && doc.body.contains(pop)) return;
    backdrop = make('div', 'ms-dp-backdrop');
    backdrop.hidden = true;
    pop = make('div', 'ms-dp');
    pop.hidden = true;
    pop.setAttribute('role', 'dialog');
    pop.setAttribute('aria-modal', 'true');
    live = make('div', 'ms-visually-hidden');
    live.setAttribute('aria-live', 'polite');
    live.setAttribute('data-ms-gen', '');
    doc.body.appendChild(backdrop);
    doc.body.appendChild(pop);
    doc.body.appendChild(live);

    pop.addEventListener('click', onClick);
    pop.addEventListener('keydown', onKey);
    pop.addEventListener('mouseover', function (e) {
      if (!st || st.ctrl.mode !== 'range' || !st.a || st.b) return;
      var b = e.target.closest('[data-act="day"]');
      if (b && !b.disabled) { st.hover = parse(b.getAttribute('data-date')); paintRange(); }
    });
    pop.addEventListener('mouseleave', function () {
      if (st && st.hover) { st.hover = null; paintRange(); }
    });
    backdrop.addEventListener('click', function () { close(true); });
    if (listening) return;
    listening = true;
    doc.addEventListener('pointerdown', function (e) {
      if (st && !pop.contains(e.target) && !st.ctrl.box.contains(e.target)) close(false);
    }, true);
    window.addEventListener('resize', function () {
      if (!st) return;
      if (st.sheet !== sheetQuery.matches) { close(false); return; }
      place();
    });
    window.addEventListener('scroll', function (e) { if (st && !pop.contains(e.target)) place(); }, true);
  }

  function bounds() {
    var c = st.ctrl, min = c.min || null, max = c.max || null;
    if (c.after && controls[c.after]) {
      var s = parse(controls[c.after].input.value);
      if (s && (!min || s > min)) min = s;
    }
    return { min: min, max: max };
  }
  function linkedStart() {
    var c = st.ctrl;
    return c.after && controls[c.after] ? parse(controls[c.after].input.value) : null;
  }
  function outOfBounds(d) {
    var b = bounds();
    return (b.min && d < b.min) || (b.max && d > b.max);
  }

  function open(ctrl) {
    build();
    if (st && st.ctrl === ctrl) { close(true); return; }
    if (st) close(false);
    clearTimeout(hideTimer);

    st = { ctrl: ctrl, view: 'days', sheet: sheetQuery.matches };
    var b;
    if (ctrl.mode === 'time') {
      var m = /^(\d{2}):(\d{2})/.exec(ctrl.input.value || '');
      st.h = m ? +m[1] : null;
      st.mi = m ? +m[2] : null;
      st.part = 'h';
    } else if (ctrl.mode === 'range') {
      st.a = parse(ctrl.from.value);
      st.b = parse(ctrl.to.value);
      if (st.a && !st.b) st.b = st.a;
      if (!st.a && st.b) st.a = st.b;
      st.cursor = st.a || today();
    } else {
      st.sel = parse(ctrl.input.value);
      b = bounds();
      st.cursor = clamp(st.sel || linkedStart() || today(), b.min, b.max);
      if (!st.sel && ctrl.startView === 'years') {
        st.view = 'years';
        st.cursor = new Date(today().getFullYear() - 30, 0, 1);
      }
    }
    st.months = ctrl.mode === 'range' && !st.sheet && window.innerWidth >= 860 ? 2 : 1;
    st.month = monthStart(st.cursor || today());
    if (st.months === 2 && st.b && st.a && (st.b.getFullYear() * 12 + st.b.getMonth()) - (st.a.getFullYear() * 12 + st.a.getMonth()) === 1) {
      st.month = monthStart(st.a);
    }

    pop.hidden = false;
    pop.classList.remove('is-open', 'is-closing');
    backdrop.hidden = !st.sheet;
    backdrop.classList.remove('is-open');
    render(null, 'cursor');
    place();
    if (st.sheet) doc.body.classList.add('ms-dp-lock');
    ctrl.trigger.setAttribute('aria-expanded', 'true');
    ctrl.box.classList.add('is-open');
    // Next frame: let the closed state paint so the opening animation runs.
    window.requestAnimationFrame(function () {
      window.requestAnimationFrame(function () {
        if (!st) return;
        pop.classList.add('is-open');
        backdrop.classList.add('is-open');
      });
    });
  }

  function close(returnFocus) {
    if (!st) return;
    var ctrl = st.ctrl;
    st = null;
    ctrl.trigger.setAttribute('aria-expanded', 'false');
    ctrl.box.classList.remove('is-open');
    doc.body.classList.remove('ms-dp-lock');
    pop.classList.remove('is-open');
    pop.classList.add('is-closing');
    backdrop.classList.remove('is-open');
    clearTimeout(hideTimer);
    hideTimer = setTimeout(function () {
      if (st) return;
      pop.hidden = true;
      backdrop.hidden = true;
      pop.innerHTML = '';
      pop.classList.remove('is-closing');
    }, reduceMotion ? 0 : 200);
    if (returnFocus) ctrl.trigger.focus();
  }

  function place() {
    if (!st) return;
    if (st.sheet) { pop.style.top = ''; pop.style.left = ''; return; }
    var r = st.ctrl.anchor.getBoundingClientRect();
    var w = pop.offsetWidth, h = pop.offsetHeight;
    var vw = doc.documentElement.clientWidth, vh = window.innerHeight, gap = 10, edge = 12;
    var top = r.bottom + gap, above = false;
    if (top + h > vh - edge && r.top - gap - h >= edge) { top = r.top - gap - h; above = true; }
    else if (top + h > vh - edge) top = Math.max(edge, vh - edge - h);
    var left = rtl ? r.right - w : r.left;
    left = Math.min(Math.max(edge, left), vw - edge - w);
    pop.style.top = Math.round(top) + 'px';
    pop.style.left = Math.round(left) + 'px';
    pop.classList.toggle('is-above', above);
  }

  // ---- Drawing --------------------------------------------------------------

  function render(anim, focus) {
    var c = st.ctrl;
    var active = doc.activeElement && pop.contains(doc.activeElement) ? doc.activeElement : null;
    var keep = active ? { act: active.getAttribute('data-act'), key: active.getAttribute('data-key') } : null;

    var cls = 'ms-dp ms-dp--' + c.mode + ' ms-dp--view-' + st.view;
    if (st.sheet) cls += ' is-sheet';
    if (st.months === 2) cls += ' ms-dp--two';
    if (pop.classList.contains('is-open')) cls += ' is-open';
    if (pop.classList.contains('is-above')) cls += ' is-above';
    pop.className = cls;
    pop.setAttribute('aria-label', c.label || (c.mode === 'time' ? W.time : W.pick));

    var html = st.sheet ? '<div class="ms-dp__grab" aria-hidden="true"></div>' : '';
    html += hero();
    html += '<div class="ms-dp__body">';
    if (c.mode === 'range') html += presets();
    html += '<div class="ms-dp__main">';
    if (c.mode === 'time') html += timeView();
    else html += nav() + '<div class="ms-dp__stage">' + (st.view === 'days' ? daysView() : st.view === 'months' ? monthsView() : yearsView()) + '</div>';
    html += '</div></div>';
    html += foot();
    pop.innerHTML = html;

    if (anim && !reduceMotion) {
      var stage = pop.querySelector('.ms-dp__stage');
      if (stage) stage.classList.add('is-' + anim);
    }
    if (st.heroKey !== st.lastHeroKey && st.lastHeroKey !== undefined && !reduceMotion) {
      var hv = pop.querySelector('.ms-dp__hero-value');
      if (hv) hv.classList.add('is-changed');
    }
    st.lastHeroKey = st.heroKey;
    if (c.mode === 'range') paintRange();

    var target = null;
    if (focus === 'cursor') target = pop.querySelector('[tabindex="0"][data-act="day"], [tabindex="0"][data-act="month"], [tabindex="0"][data-act="year"], [tabindex="0"][data-act="' + (st.part === 'm' ? 'min' : 'hour') + '"]');
    else if (focus) target = pop.querySelector(focus);
    else if (keep && keep.act) target = pop.querySelector('[data-act="' + keep.act + '"]' + (keep.key ? '[data-key="' + keep.key + '"]' : ''));
    if (!target && active) target = pop.querySelector('[tabindex="0"]');
    if (target) target.focus({ preventScroll: true });
  }

  function hero() {
    var c = st.ctrl, label = c.label, main, chip = '';
    if (c.mode === 'time') {
      var hh = st.h === null ? '--' : pad(st.h), mm = st.mi === null ? '--' : pad(st.mi);
      st.heroKey = hh + mm;
      main = '<div class="ms-dp__hero-value ms-dp__clock" dir="ltr">' +
        '<button type="button" class="ms-dp__clock-part' + (st.part === 'h' ? ' is-active' : '') + '" data-act="part" data-key="h" aria-label="' + esc(W.hour) + '">' + hh + '</button>' +
        '<span class="ms-dp__clock-sep" aria-hidden="true">:</span>' +
        '<button type="button" class="ms-dp__clock-part' + (st.part === 'm' ? ' is-active' : '') + '" data-act="part" data-key="m" aria-label="' + esc(W.minute) + '">' + mm + '</button>' +
        '</div>';
      label = label || W.time;
    } else if (c.mode === 'range') {
      var a = st.a, b = st.b, picking = !!(a && !b);
      st.heroKey = iso(a) + iso(b);
      var slot = function (word, d, activeSlot) {
        return '<div class="ms-dp__slot' + (activeSlot ? ' is-active' : '') + (d ? '' : ' is-empty') + '">' +
          '<span class="ms-dp__slot-label">' + esc(word) + '</span>' +
          '<span class="ms-dp__slot-date">' + esc(d ? fmtDay(d) : '—') + '</span>' +
          '<span class="ms-dp__slot-sub">' + esc(d ? W.daysShort[weekday(d)] + ' · ' + d.getFullYear() : ' ') + '</span>' +
          '</div>';
      };
      main = '<div class="ms-dp__hero-value ms-dp__slots">' + slot(W.from, a, !a || !!b) +
        icon('arrow', 'ms-dp__slot-arrow') + slot(W.to, picking ? null : b, picking) + '</div>';
      if (a && b) chip = W.dayCount(daysBetween(a, b) + 1);
      label = label || W.dates;
    } else {
      var d = st.sel;
      st.heroKey = iso(d);
      main = d
        ? '<div class="ms-dp__hero-value"><span class="ms-dp__hero-wd">' + esc(W.days[weekday(d)]) + '</span>' +
          '<span class="ms-dp__hero-date">' + d.getDate() + ' ' + esc(W.months[d.getMonth()]) + '</span>' +
          '<span class="ms-dp__hero-year">' + d.getFullYear() + '</span></div>'
        : '<div class="ms-dp__hero-value is-empty"><span class="ms-dp__hero-wd">&nbsp;</span><span class="ms-dp__hero-date">' + esc(W.pick) + '</span></div>';
      var s = linkedStart();
      if (d && s && d >= s) chip = W.dayCount(daysBetween(s, d) + 1);
      else if (d && c.showAge) chip = age(d);
      else if (d) chip = relative(d);
    }
    return '<div class="ms-dp__hero">' +
      '<div class="ms-dp__hero-top"><span class="ms-dp__eyebrow">' + esc(label || '') + '</span>' +
      (chip ? '<span class="ms-dp__chip">' + esc(chip) + '</span>' : '') +
      (st.sheet ? '<button type="button" class="ms-dp__x" data-act="close" aria-label="' + esc(W.close) + '">' + icon('close') + '</button>' : '') +
      '</div>' + main + '</div>';
  }

  function nav() {
    var prev, next, titles = '';
    if (st.view === 'days') {
      prev = W.prevMonth; next = W.nextMonth;
      for (var i = 0; i < st.months; i++) {
        var m = addMonths(st.month, i);
        var text = W.months[m.getMonth()] + ' ' + m.getFullYear();
        titles += i === 0
          ? '<button type="button" class="ms-dp__title" data-act="title" aria-label="' + esc(text + ' · ' + W.chooseView) + '"><span>' + esc(text) + '</span>' + icon('down') + '</button>'
          : '<span class="ms-dp__title ms-dp__title--plain">' + esc(text) + '</span>';
      }
    } else if (st.view === 'months') {
      prev = W.prevYear; next = W.nextYear;
      titles = '<button type="button" class="ms-dp__title is-up" data-act="title" aria-label="' + esc(st.month.getFullYear() + ' · ' + W.chooseView) + '"><span>' + st.month.getFullYear() + '</span>' + icon('down') + '</button>';
    } else {
      prev = W.prevYears; next = W.nextYears;
      var y0 = st.month.getFullYear() - (st.month.getFullYear() % 12);
      titles = '<span class="ms-dp__title ms-dp__title--plain" dir="ltr">' + y0 + ' – ' + (y0 + 11) + '</span>';
    }
    return '<div class="ms-dp__nav">' +
      '<button type="button" class="ms-dp__arrow" data-act="prev" aria-label="' + esc(prev) + '">' + icon(rtl ? 'next' : 'prev') + '</button>' +
      '<div class="ms-dp__titles">' + titles + '</div>' +
      '<button type="button" class="ms-dp__arrow" data-act="next" aria-label="' + esc(next) + '">' + icon(rtl ? 'prev' : 'next') + '</button>' +
      '</div>';
  }

  function daysView() {
    var html = '', t = today(), b = bounds(), cursorKey = iso(st.cursor);
    var cursorShown = false;
    for (var i = 0; i < st.months; i++) {
      var m = addMonths(st.month, i);
      if (st.cursor && st.cursor.getFullYear() === m.getFullYear() && st.cursor.getMonth() === m.getMonth()) cursorShown = true;
    }
    if (!cursorShown) { st.cursor = clamp(st.month, b.min, b.max); cursorKey = iso(st.cursor); }

    for (var k = 0; k < st.months; k++) {
      var month = addMonths(st.month, k);
      var first = addDays(month, -weekday(month));
      html += '<div class="ms-dp__month">';
      html += '<div class="ms-dp__wk" aria-hidden="true">';
      for (var w = 0; w < 7; w++) html += '<span class="' + (w >= 5 ? 'is-wkend' : '') + '">' + esc(W.daysMin[w]) + '</span>';
      html += '</div><div class="ms-dp__grid" role="grid" aria-label="' + esc(W.months[month.getMonth()] + ' ' + month.getFullYear()) + '">';
      for (var r = 0; r < 6; r++) {
        html += '<div class="ms-dp__row" role="row">';
        for (var c = 0; c < 7; c++) {
          var d = addDays(first, r * 7 + c);
          var out = d.getMonth() !== month.getMonth();
          var key = iso(d);
          var cellCls = 'ms-dp__cell' + (c === 0 ? ' is-row-start' : '') + (c === 6 ? ' is-row-end' : '');
          if (out && st.months === 2) {
            html += '<div class="' + cellCls + ' is-blank" role="gridcell"></div>';
            continue;
          }
          var dis = (b.min && d < b.min) || (b.max && d > b.max);
          var cls = 'ms-dp__day';
          if (out) cls += ' is-out';
          if (c >= 5) cls += ' is-wkend';
          if (same(d, t)) cls += ' is-today';
          var sel = st.ctrl.mode === 'range' ? false : same(d, st.sel);
          if (sel) cls += ' is-sel';
          var ls = st.ctrl.mode === 'date' ? linkedStart() : null;
          if (ls && same(d, ls)) cls += ' is-anchor';
          html += '<div class="' + cellCls + '" role="gridcell" data-cell="' + key + '"' + (sel ? ' aria-selected="true"' : '') + '>' +
            '<button type="button" class="' + cls + '" data-act="day" data-date="' + key + '" data-key="' + key + '"' +
            ' tabindex="' + (key === cursorKey ? '0' : '-1') + '"' + (dis ? ' disabled' : '') +
            (same(d, t) ? ' aria-current="date"' : '') +
            ' aria-label="' + esc(fmtFull(d)) + '"' + (sel ? ' aria-pressed="true"' : '') + '><span>' + d.getDate() + '</span></button></div>';
        }
        html += '</div>';
      }
      html += '</div></div>';
    }
    // Linked "last day": shade the span from the first day to the chosen one.
    if (st.ctrl.mode === 'date' && linkedStart() && st.sel) {
      html = html.replace(/data-cell="([\d-]+)"/g, function (all, k2) {
        var a = iso(linkedStart()), z = iso(st.sel);
        if (a === z) return all;
        var x = k2 === a ? ' is-start' : k2 === z ? ' is-end' : k2 > a && k2 < z ? ' is-in' : '';
        return x ? all + ' data-band="' + x.trim() + '"' : all;
      });
    }
    return html;
  }

  function monthsView() {
    var html = '<div class="ms-dp__picks ms-dp__picks--months" role="grid" aria-label="' + st.month.getFullYear() + '">';
    var y = st.month.getFullYear(), b = bounds(), t = today();
    var cur = st.ctrl.mode === 'range' ? st.a : st.sel;
    for (var r = 0; r < 4; r++) {
      html += '<div class="ms-dp__prow" role="row">';
      for (var c = 0; c < 3; c++) {
        var m = r * 3 + c;
        var dis = (b.min && new Date(y, m + 1, 0) < b.min) || (b.max && new Date(y, m, 1) > b.max);
        var cls = 'ms-dp__pick';
        if (cur && cur.getFullYear() === y && cur.getMonth() === m) cls += ' is-sel';
        if (t.getFullYear() === y && t.getMonth() === m) cls += ' is-today';
        html += '<div role="gridcell"><button type="button" class="' + cls + '" data-act="month" data-key="' + m + '" tabindex="' + (m === st.month.getMonth() ? '0' : '-1') + '"' + (dis ? ' disabled' : '') + ' aria-label="' + esc(W.months[m] + ' ' + y) + '">' + esc(lang === 'ar' ? W.months[m] : W.monthsShort[m]) + '</button></div>';
      }
      html += '</div>';
    }
    return html + '</div>';
  }

  function yearsView() {
    var y = st.month.getFullYear(), y0 = y - (y % 12), b = bounds(), t = today();
    var cur = st.ctrl.mode === 'range' ? st.a : st.sel;
    var html = '<div class="ms-dp__picks ms-dp__picks--years" role="grid" aria-label="' + y0 + ' – ' + (y0 + 11) + '">';
    for (var r = 0; r < 4; r++) {
      html += '<div class="ms-dp__prow" role="row">';
      for (var c = 0; c < 3; c++) {
        var yy = y0 + r * 3 + c;
        var dis = (b.min && yy < b.min.getFullYear()) || (b.max && yy > b.max.getFullYear());
        var cls = 'ms-dp__pick';
        if (cur && cur.getFullYear() === yy) cls += ' is-sel';
        if (t.getFullYear() === yy) cls += ' is-today';
        html += '<div role="gridcell"><button type="button" class="' + cls + '" data-act="year" data-key="' + yy + '" tabindex="' + (yy === y ? '0' : '-1') + '"' + (dis ? ' disabled' : '') + '>' + yy + '</button></div>';
      }
      html += '</div>';
    }
    return html + '</div>';
  }

  function timeView() {
    var html = '<div class="ms-dp__time" dir="ltr">';
    html += '<div class="ms-dp__tcol' + (st.part === 'h' ? ' is-active' : '') + '"><div class="ms-dp__tlabel">' + esc(W.hour) + '</div><div class="ms-dp__tgrid ms-dp__tgrid--h" role="grid" aria-label="' + esc(W.hour) + '">';
    var focusH = st.h === null ? 8 : st.h;
    for (var r = 0; r < 4; r++) {
      html += '<div class="ms-dp__prow" role="row">';
      for (var c = 0; c < 6; c++) {
        var h = r * 6 + c;
        html += '<div role="gridcell"><button type="button" class="ms-dp__tpick' + (h === st.h ? ' is-sel' : '') + (h < 6 || h > 20 ? ' is-dim' : '') + '" data-act="hour" data-key="' + h + '" tabindex="' + (h === focusH ? '0' : '-1') + '"' + (h === st.h ? ' aria-pressed="true"' : '') + '>' + pad(h) + '</button></div>';
      }
      html += '</div>';
    }
    html += '</div></div>';
    html += '<div class="ms-dp__tcol' + (st.part === 'm' ? ' is-active' : '') + '"><div class="ms-dp__tlabel">' + esc(W.minute) + '</div><div class="ms-dp__tgrid ms-dp__tgrid--m" role="grid" aria-label="' + esc(W.minute) + '">';
    var focusM = st.mi === null ? 0 : st.mi - (st.mi % 5);
    for (var r2 = 0; r2 < 3; r2++) {
      html += '<div class="ms-dp__prow" role="row">';
      for (var c2 = 0; c2 < 4; c2++) {
        var mm = (r2 * 4 + c2) * 5;
        html += '<div role="gridcell"><button type="button" class="ms-dp__tpick' + (mm === st.mi ? ' is-sel' : '') + '" data-act="min" data-key="' + mm + '" tabindex="' + (mm === focusM ? '0' : '-1') + '"' + (mm === st.mi ? ' aria-pressed="true"' : '') + '>:' + pad(mm) + '</button></div>';
      }
      html += '</div>';
    }
    return html + '</div></div></div>';
  }

  function presets() {
    var html = '<div class="ms-dp__presets" role="group">';
    PRESETS.forEach(function (key) {
      var r = presetRange(key);
      var on = same(r[0], st.a) && same(r[1], st.b);
      html += '<button type="button" class="ms-dp__preset' + (on ? ' is-sel' : '') + '" data-act="preset" data-key="' + key + '"' + (on ? ' aria-pressed="true"' : '') + '>' + esc(W.presets[key]) + '</button>';
    });
    return html + '</div>';
  }

  function foot() {
    var c = st.ctrl, html = '<div class="ms-dp__foot">';
    if (c.mode === 'date' && st.view === 'days') {
      if (!outOfBounds(today())) html += '<button type="button" class="ms-dp__link" data-act="today">' + esc(W.today) + '</button>';
    }
    var hint = c.mode === 'range' ? (st.a && !st.b ? W.pickLast : W.pickFirst) : (st.sheet ? '' : W.keys);
    if (c.mode === 'time' || st.view !== 'days') hint = st.sheet ? '' : hint;
    html += '<span class="ms-dp__hint' + (c.mode === 'range' && st.a && !st.b ? ' is-live' : '') + '">' + esc(hint) + '</span>';
    var hasValue = c.mode === 'range' ? !!(c.from.value || c.to.value) : !!c.input.value;
    if (hasValue && !(c.required)) html += '<button type="button" class="ms-dp__link ms-dp__link--muted" data-act="clear">' + esc(W.clear) + '</button>';
    if (st.sheet) html += '<button type="button" class="ms-btn ms-btn--primary ms-btn--sm ms-dp__done" data-act="close">' + esc(W.done) + '</button>';
    return html + '</div>';
  }

  // Range shading, repainted on hover without redrawing the grid.
  function paintRange() {
    if (!st || st.ctrl.mode !== 'range') return;
    var a = st.a, b = st.b || (st.a && st.hover ? st.hover : null);
    if (a && b && b < a) { var t = a; a = b; b = t; }
    var ka = iso(a), kb = iso(b), preview = !st.b;
    pop.querySelectorAll('[data-cell]').forEach(function (cell) {
      var k = cell.getAttribute('data-cell');
      var band = '';
      if (a && b && ka !== kb) band = k === ka ? 'is-start' : k === kb ? 'is-end' : k > ka && k < kb ? 'is-in' : '';
      if (band) cell.setAttribute('data-band', band); else cell.removeAttribute('data-band');
      cell.classList.toggle('is-preview', preview && !!band);
      var btn = cell.firstElementChild;
      var edge = (a && k === ka) || (b && k === kb);
      btn.classList.toggle('is-sel', !!edge);
      btn.classList.toggle('is-ghost', !!edge && preview && k === kb && k !== ka);
      if (edge) { cell.setAttribute('aria-selected', 'true'); } else { cell.removeAttribute('aria-selected'); }
    });
  }

  // ---- Actions --------------------------------------------------------------

  function commitSingle(d) {
    var c = st.ctrl;
    c.input.value = iso(d);
    c.paint();
    fire(c.input);
    afterCommit(c);
  }
  function commitRange(a, b) {
    var c = st.ctrl;
    c.from.value = iso(a);
    c.to.value = iso(b);
    c.paint();
    fire(c.to); // one "change" only: filter bars submit on it
  }
  function finish(delay) {
    var ctrl = st.ctrl;
    setTimeout(function () { if (st && st.ctrl === ctrl) close(true); }, reduceMotion ? 0 : delay);
  }

  function pickDay(d) {
    var c = st.ctrl;
    st.cursor = d;
    if (c.mode === 'range') {
      if (!st.a || st.b) {
        st.a = d; st.b = null; st.hover = d;
        render(null, 'cursor');
        live.textContent = fmtFull(d) + '. ' + W.pickLast;
      } else {
        var a = st.a, b = d;
        if (b < a) { var t = a; a = b; b = t; }
        st.a = a; st.b = b; st.hover = null;
        commitRange(a, b);
        render(null, 'cursor');
        live.textContent = fmtRange(a, b);
        finish(380);
      }
      return;
    }
    st.sel = d;
    commitSingle(d);
    render(null, 'cursor');
    live.textContent = fmtFull(d);
    finish(260);
  }

  function goMonth(n) {
    st.month = addMonths(st.month, n);
    var b = bounds();
    st.cursor = clamp(addMonths(st.cursor || st.month, n), b.min, b.max);
    render(n > 0 ? 'next' : 'prev');
  }

  function onClick(e) {
    var btn = e.target.closest('[data-act]');
    if (!btn || btn.disabled || !st) return;
    var act = btn.getAttribute('data-act'), key = btn.getAttribute('data-key');
    var c = st.ctrl;
    switch (act) {
      case 'day': pickDay(parse(btn.getAttribute('data-date'))); break;
      case 'prev':
      case 'next':
        var n = act === 'next' ? 1 : -1;
        if (st.view === 'days') goMonth(n);
        else if (st.view === 'months') { st.month = new Date(st.month.getFullYear() + n, st.month.getMonth(), 1); render(n > 0 ? 'next' : 'prev'); }
        else { st.month = new Date(st.month.getFullYear() + n * 12, st.month.getMonth(), 1); render(n > 0 ? 'next' : 'prev'); }
        break;
      case 'title':
        st.view = st.view === 'days' ? 'months' : 'years';
        render('zoom-out', 'cursor');
        break;
      case 'month':
        st.month = new Date(st.month.getFullYear(), +key, 1);
        st.cursor = clamp(new Date(st.month.getFullYear(), +key, Math.min((st.cursor || today()).getDate(), monthEnd(st.month).getDate())), bounds().min, bounds().max);
        st.view = 'days';
        render('zoom-in', 'cursor');
        break;
      case 'year':
        st.month = new Date(+key, st.month.getMonth(), 1);
        st.view = 'months';
        render('zoom-in', 'cursor');
        break;
      case 'today': pickDay(today()); break;
      case 'preset':
        var r = presetRange(key);
        st.a = r[0]; st.b = r[1]; st.hover = null;
        st.month = monthStart(r[0]);
        st.cursor = r[0];
        commitRange(r[0], r[1]);
        render(null, '[data-act="preset"][data-key="' + key + '"]');
        live.textContent = W.presets[key] + ': ' + fmtRange(r[0], r[1]);
        finish(380);
        break;
      case 'clear':
        if (c.mode === 'range') { c.from.value = ''; c.to.value = ''; c.paint(); fire(c.to); }
        else { c.input.value = ''; c.paint(); fire(c.input); afterCommit(c); }
        close(true);
        break;
      case 'close': close(true); break;
      case 'part':
        st.part = key;
        render(null, 'cursor');
        break;
      case 'hour':
        st.h = +key;
        if (st.mi === null) st.mi = 0;
        st.part = 'm';
        commitTime();
        render(null, 'cursor');
        break;
      case 'min':
        st.mi = +key;
        if (st.h === null) st.h = 8;
        commitTime();
        render(null, '[data-act="min"][data-key="' + key + '"]');
        finish(260);
        break;
    }
  }
  function commitTime() {
    var c = st.ctrl;
    c.input.value = pad(st.h) + ':' + pad(st.mi);
    c.paint();
    fire(c.input);
  }

  function onKey(e) {
    if (!st) return;
    var k = e.key, t = e.target, act = t.getAttribute && t.getAttribute('data-act');
    if (k === 'Escape') {
      e.preventDefault();
      e.stopPropagation();
      if (st.ctrl.mode !== 'time' && st.view !== 'days') { st.view = st.view === 'years' ? 'months' : 'days'; render('zoom-in', 'cursor'); }
      else close(true);
      return;
    }
    if (k === 'Tab') {
      var items = Array.prototype.filter.call(pop.querySelectorAll('button'), function (b) { return !b.disabled && b.getAttribute('tabindex') !== '-1' && b.offsetParent !== null; });
      if (!items.length) return;
      var i = items.indexOf(t);
      if (e.shiftKey && (i <= 0)) { e.preventDefault(); items[items.length - 1].focus(); }
      else if (!e.shiftKey && i === items.length - 1) { e.preventDefault(); items[0].focus(); }
      return;
    }
    if (act === 'day') {
      var d = parse(t.getAttribute('data-date')), next = null;
      var side = rtl ? -1 : 1;
      if (k === 'ArrowLeft') next = addDays(d, -side);
      else if (k === 'ArrowRight') next = addDays(d, side);
      else if (k === 'ArrowUp') next = addDays(d, -7);
      else if (k === 'ArrowDown') next = addDays(d, 7);
      else if (k === 'Home') next = addDays(d, -weekday(d));
      else if (k === 'End') next = addDays(d, 6 - weekday(d));
      else if (k === 'PageUp') next = addMonths(d, e.shiftKey ? -12 : -1);
      else if (k === 'PageDown') next = addMonths(d, e.shiftKey ? 12 : 1);
      if (!next) return;
      e.preventDefault();
      var b = bounds();
      next = clamp(next, b.min, b.max);
      moveCursor(next);
      return;
    }
    var grids = { month: 3, year: 3, hour: 6, min: 4 };
    if (grids[act]) {
      var cols = grids[act], list = Array.prototype.slice.call(pop.querySelectorAll('[data-act="' + act + '"]'));
      var idx = list.indexOf(t), to = null, sideX = (rtl && act !== 'hour' && act !== 'min') ? -1 : 1;
      if (k === 'ArrowLeft') to = idx - sideX;
      else if (k === 'ArrowRight') to = idx + sideX;
      else if (k === 'ArrowUp') to = idx - cols;
      else if (k === 'ArrowDown') to = idx + cols;
      else if (k === 'Home') to = 0;
      else if (k === 'End') to = list.length - 1;
      if (to === null) return;
      e.preventDefault();
      if (to >= 0 && to < list.length) {
        list.forEach(function (x) { x.setAttribute('tabindex', '-1'); });
        list[to].setAttribute('tabindex', '0');
        list[to].focus();
      }
    }
  }

  function moveCursor(d) {
    var first = st.month, last = monthEnd(addMonths(st.month, st.months - 1));
    st.cursor = d;
    if (st.ctrl.mode === 'range' && st.a && !st.b) st.hover = d;
    if (d < first || d > last) {
      var forward = d > last;
      st.month = forward ? monthStart(addMonths(monthStart(d), -(st.months - 1))) : monthStart(d);
      render(forward ? 'next' : 'prev', 'cursor');
      return;
    }
    var key = iso(d);
    pop.querySelectorAll('[data-act="day"]').forEach(function (b) {
      b.setAttribute('tabindex', b.getAttribute('data-date') === key ? '0' : '-1');
    });
    var target = pop.querySelector('[data-act="day"][data-date="' + key + '"]');
    if (target) target.focus();
    paintRange();
  }

  // ---- Start ----------------------------------------------------------------

  // A page restored from memory (Back) still shows fields set up on its first visit,
  // without their listeners: put them back as they came from the server first.
  function undo() {
    doc.querySelectorAll('.ms-dp-wrap').forEach(function (wrap) {
      var input = wrap.querySelector('input[data-dp-type]');
      if (input) {
        var btn = wrap.querySelector('.ms-dp-field');
        if (btn && btn.id) input.id = btn.id;
        input.type = input.getAttribute('data-dp-type');
        input.removeAttribute('data-dp-type');
        wrap.parentNode.insertBefore(input, wrap);
      }
      wrap.remove();
    });
    doc.querySelectorAll('.ms-daterange.is-enhanced').forEach(function (box) {
      box.querySelectorAll('.ms-daterange__btn, .ms-daterange__clear').forEach(function (b) { b.remove(); });
      box.querySelectorAll('input[data-dp-type]').forEach(function (i) { i.type = 'date'; i.removeAttribute('data-dp-type'); });
      box.classList.remove('is-enhanced', 'has-value', 'is-open');
    });
    doc.querySelectorAll('.ms-dp, .ms-dp-backdrop').forEach(function (el) { el.remove(); });
    doc.body.classList.remove('ms-dp-lock');
  }

  function setUp() {
    // A pop-up left open on the page before belongs to that page.
    st = null;
    clearTimeout(hideTimer);
    pop = null;
    controls = {};
    undo();
    doc.querySelectorAll('.ms-daterange').forEach(enhanceRange);
    doc.querySelectorAll('input[type="date"]').forEach(function (i) { enhanceField(i, 'date'); });
    doc.querySelectorAll('input[type="time"]').forEach(function (i) { enhanceField(i, 'time'); });
    // Labels for the "last day" fields need their first day painted first.
    Object.keys(controls).forEach(function (k) { controls[k].paint(); });
  }

  // Close the pop-up before a page is kept in memory, so Back shows it closed.
  doc.addEventListener('ms:before-cache', function () { if (st) close(false); });

  if (window.MS && window.MS.onPage) window.MS.onPage(setUp); else setUp();
})();
