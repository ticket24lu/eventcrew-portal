// EventCrew-Family Team-Portal
document.addEventListener('click', function (e) {
  var el = e.target.closest('[data-confirm]');
  if (el && !confirm(el.getAttribute('data-confirm'))) { e.preventDefault(); e.stopPropagation(); }
});

// Text kopieren: <button data-copy="#id">
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-copy]'); if (!b) return;
  var el = document.querySelector(b.getAttribute('data-copy')); if (!el) return;
  var done = function () { var t = b.textContent; b.textContent = b.getAttribute('data-done') || '✓'; setTimeout(function () { b.textContent = t; }, 1800); };
  if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(el.value).then(done, function () { el.select(); document.execCommand('copy'); done(); }); }
  else { el.select(); document.execCommand('copy'); done(); }
});

// ---------- App (PWA) ----------
if ('serviceWorker' in navigator) {
  window.addEventListener('load', function () { navigator.serviceWorker.register('index.php?p=sw', { scope: './' }).catch(function () {}); });
}
(function () {
  var bar = document.getElementById('installBar'); if (!bar) return;
  var standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
  if (standalone) return;
  function store(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } }
  var until = parseInt(store('ec-install-dismiss') || '0', 10);
  if (until > Date.now()) return;
  var btn = document.getElementById('installBtn'), txt = document.getElementById('installText');
  var ua = navigator.userAgent || '';
  var isIOS = /iPhone|iPad|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  var deferred = null;

  window.addEventListener('beforeinstallprompt', function (e) {   // Android / Chrome / Edge
    e.preventDefault(); deferred = e; bar.hidden = false;
  });
  if (isIOS) {   // iPhone / iPad: Installation nur ueber das Teilen-Menue
    var safari = /Safari/.test(ua) && !/CriOS|FxiOS|EdgiOS/.test(ua);
    txt.innerHTML = safari ? bar.getAttribute('data-ios-safari') : bar.getAttribute('data-ios-other');
    btn.hidden = true; bar.hidden = false;
  }
  btn.addEventListener('click', function () {
    if (!deferred) return;
    deferred.prompt();
    deferred.userChoice.finally(function () { deferred = null; bar.hidden = true; });
  });
  document.getElementById('installClose').addEventListener('click', function () {
    bar.hidden = true; store('ec-install-dismiss', String(Date.now() + 14 * 864e5));
  });
  window.addEventListener('appinstalled', function () { bar.hidden = true; });
})();

// ---------- Datum/Uhrzeit im Luxemburger Format (TT.MM.JJJJ, 24 Std.) ----------
(function () {
  function pad(n) { n = String(n); return n.length < 2 ? '0' + n : n; }
  function fixDate(v) {
    var m = v.replace(/[^\d.\/-]/g, '').split(/[.\/-]/).filter(Boolean);
    if (m.length === 1 && /^\d{6,8}$/.test(m[0])) { var d = m[0]; m = [d.slice(0, 2), d.slice(2, 4), d.slice(4)]; }
    if (m.length < 2) return v;
    var y = m[2] ? parseInt(m[2], 10) : new Date().getFullYear();
    if (y < 100) y += 2000;
    var dd = parseInt(m[0], 10), mm = parseInt(m[1], 10), dt = new Date(y, mm - 1, dd);
    if (dt.getFullYear() !== y || dt.getMonth() !== mm - 1 || dt.getDate() !== dd) return v;
    return pad(dd) + '.' + pad(mm) + '.' + y;
  }
  function fixTime(v) {
    var s = v.replace(/[^\d:.h]/gi, '').replace(/[.h]/gi, ':'), h, mi;
    if (s.indexOf(':') >= 0) { var p = s.split(':'); h = parseInt(p[0] || '0', 10); mi = parseInt(p[1] || '0', 10); }
    else if (s.length <= 2) { h = parseInt(s, 10); mi = 0; }
    else { h = parseInt(s.slice(0, s.length - 2), 10); mi = parseInt(s.slice(-2), 10); }
    if (isNaN(h) || isNaN(mi) || h > 23 || mi > 59) return v;
    return pad(h) + ':' + pad(mi);
  }
  document.querySelectorAll('input[data-mask]').forEach(function (inp) {
    var isDate = inp.dataset.mask === 'date';
    inp.setAttribute('autocomplete', 'off');
    inp.maxLength = isDate ? 10 : 5;
    inp.pattern = isDate ? '\\d{2}\\.\\d{2}\\.\\d{4}' : '([01]\\d|2[0-3]):[0-5]\\d';
    inp.title = isDate ? 'TT.MM.JJJJ' : 'HH:MM';
    inp.addEventListener('input', function (e) {   // Punkt / Doppelpunkt automatisch einfuegen
      if (e.inputType && e.inputType.indexOf('delete') === 0) return;
      var v = inp.value;
      if (isDate) {
        if (/^\d{2}$/.test(v) || /^\d{1,2}\.\d{2}$/.test(v)) inp.value = v + '.';
        else if (/^\d{8}$/.test(v)) inp.value = v.slice(0, 2) + '.' + v.slice(2, 4) + '.' + v.slice(4);
      } else if (/^\d{4}$/.test(v)) inp.value = v.slice(0, 2) + ':' + v.slice(2);
    });
    inp.addEventListener('blur', function () { if (inp.value.trim()) inp.value = isDate ? fixDate(inp.value) : fixTime(inp.value); });
  });
})();

// ---------- Menue: Profil-Menue schliessen, "Mehr"-Blatt auf dem Handy ----------
(function () {
  // Dropdowns (Profil, Sprache): nur eins offen, schliessen bei Klick daneben
  var dds = Array.prototype.slice.call(document.querySelectorAll('details.dd')), um = null;
  document.addEventListener('click', function (e) { dds.forEach(function (d) { if (d.open && !d.contains(e.target)) d.open = false; }); });
  dds.forEach(function (d) { d.addEventListener('toggle', function () { if (d.open) dds.forEach(function (o) { if (o !== d) o.open = false; }); }); });
  var sheet = document.getElementById('moreSheet');
  function show(v) { if (!sheet) return; sheet.hidden = !v; document.body.style.overflow = v ? 'hidden' : ''; }
  document.querySelectorAll('[data-sheet-open]').forEach(function (b) { b.addEventListener('click', function () { show(true); }); });
  document.querySelectorAll('[data-sheet-close]').forEach(function (b) { b.addEventListener('click', function () { show(false); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { show(false); dds.forEach(function (d) { d.open = false; }); } });
})();

// ---------- Ort-Auswahl im Event-Formular ----------
document.querySelectorAll('[data-locsel]').forEach(function (sel) {
  var form = sel.closest('form'), box = form.querySelector('[data-locnew]'), info = form.querySelector('[data-locaddr]');
  function upd() {
    var isNew = sel.value === 'new', opt = sel.options[sel.selectedIndex];
    box.hidden = !isNew;
    box.querySelectorAll('input').forEach(function (i) { i.disabled = !isNew; });
    info.textContent = isNew ? '' : (opt.getAttribute('data-addr') || '');
  }
  sel.addEventListener('change', upd); upd();
});
