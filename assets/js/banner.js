/* Bandeau de consentement : affichage, choix par catégorie, lien « Gérer mes cookies ».
 * Le stockage du choix et Google Consent Mode sont dans consent-head.js (window.kscm).
 * Accessibilité : vrais boutons, cases avec libellés, aria-expanded sur « Choisir par
 * catégorie », Échap pour refermer un bandeau rouvert, focus rendu au bouton d'origine. */
(function (w, d) {
  'use strict';
  var k = w.kscm;
  var box = d.getElementById('kscm-banner');
  if (!k || !box) { return; }
  var cats = (k.config.cats || []);
  var manage = d.getElementById('kscm-manage');
  var panel = box.querySelector('.kscm__choices');
  var more = box.querySelector('.kscm__more');
  var close = box.querySelector('.kscm__close');
  var boxes = { a: box.querySelector('[name="kscm_analytics"]'), m: box.querySelector('[name="kscm_ads"]') };
  var opener = null;

  var fire = function (name, detail) {
    var ev;
    try { ev = new CustomEvent(name, { detail: detail }); } catch (e) { ev = d.createEvent('CustomEvent'); ev.initCustomEvent(name, false, false, detail); }
    d.dispatchEvent(ev);
  };
  var expand = function (open) {
    panel.hidden = !open;
    more.setAttribute('aria-expanded', String(open));
  };
  var show = function (from) {
    opener = from || null;
    var ch = k.choice();
    // Jamais de case cochée d'avance : seulement le choix déjà fait par le visiteur.
    if (boxes.a) { boxes.a.checked = !!(ch && ch.a); }
    if (boxes.m) { boxes.m.checked = !!(ch && ch.m); }
    expand(false);
    close.hidden = !ch;
    box.hidden = false;
    if (manage) { manage.hidden = true; }
    fire('kscm:show', { choice: ch });
    if (from) { box.querySelector('[data-kscm-choice]').focus(); }
  };
  var hide = function () {
    var hadFocus = box.contains(d.activeElement);
    box.hidden = true;
    if (manage) { manage.hidden = false; }
    if (opener && opener !== manage && d.body.contains(opener)) {
      opener.focus();
    } else if (hadFocus && manage) {
      manage.focus();
    }
    opener = null;
  };
  var choose = function (kind) {
    var all = kind === 'accept';
    var a = kind === 'custom' ? !!(boxes.a && boxes.a.checked) : all && cats.indexOf('analytics') >= 0;
    var m = kind === 'custom' ? !!(boxes.m && boxes.m.checked) : all && cats.indexOf('ads') >= 0;
    k.save(a, m, kind === 'accept' ? 'accept_all' : kind === 'refuse' ? 'refuse_all' : 'custom');
    hide();
  };

  Array.prototype.forEach.call(box.querySelectorAll('[data-kscm-choice]'), function (b) {
    b.addEventListener('click', function () { choose(b.getAttribute('data-kscm-choice')); });
  });
  more.addEventListener('click', function () {
    expand(panel.hidden);
    if (!panel.hidden) { panel.querySelector('input').focus(); }
  });
  close.addEventListener('click', hide);
  box.addEventListener('keydown', function (e) {
    if ((e.key === 'Escape' || e.key === 'Esc') && k.choice()) { e.preventDefault(); hide(); }
  });
  // Lien permanent : bouton flottant, code court [kscm_manage_link], ou tout lien vers #kscm-manage.
  d.addEventListener('click', function (e) {
    var t = e.target.closest && e.target.closest('[data-kscm-open], a[href$="#kscm-manage"], .kscm-open');
    if (t) { e.preventDefault(); show(t); }
  });

  k.open = show;
  if (!k.choice() || /[?&]kscm_preview=1\b/.test(w.location.search)) {
    show();
  } else if (manage) {
    manage.hidden = false;
  }
})(window, document);
