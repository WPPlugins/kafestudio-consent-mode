/* Consent Mode v2 — inséré en ligne en haut du <head>, avant toute balise Google.
 * Aucune requête vers Google tant que le visiteur n'a pas accepté :
 * 1. valeurs par défaut « denied » poussées dans le dataLayer (aucun réseau) ;
 * 2. si un choix valide est enregistré (cookie kscm_consent, 6 mois), mise à jour
 *    du consentement puis chargement de gtag.js pour les seules catégories acceptées ;
 * 3. les balises Google ajoutées par le thème ou une autre extension, neutralisées
 *    côté serveur (type="text/plain" data-kscm="…"), ne sont réactivées qu'après accord.
 * Cookie : « analytics.ads.révision.horodatage », ex. 1.0.1.1731580000 (aucun identifiant du visiteur). */
(function (w, d) {
  'use strict';
  var c = w.kscmConfig || {};
  var NAME = c.cookie || 'kscm_consent';
  var dl = w.dataLayer = w.dataLayer || [];
  if (typeof w.gtag !== 'function') {
    w.gtag = function () { dl.push(arguments); };
  }
  var g = function () { w.gtag.apply(w, arguments); };
  var grant = function (on) { return on ? 'granted' : 'denied'; };
  var state = function (ch) {
    return { analytics_storage: grant(ch.a), ad_storage: grant(ch.m), ad_user_data: grant(ch.m), ad_personalization: grant(ch.m) };
  };
  var def = state({ a: false, m: false });
  def.wait_for_update = 500;
  g('consent', 'default', def);
  g('set', 'ads_data_redaction', true);

  var parse = function () {
    var m = d.cookie.match(new RegExp('(?:^|; )' + NAME + '=([^;]*)'));
    if (!m) { return null; }
    var p = decodeURIComponent(m[1]).split('.');
    if (p.length !== 4 || !/^\d+$/.test(p[2]) || !/^\d+$/.test(p[3])) { return null; }
    return { a: p[0] === '1', m: p[1] === '1', r: +p[2], t: +p[3] };
  };
  // Choix valable : même révision du bandeau et moins de 6 mois (c.days).
  var read = function () {
    var ch = parse();
    return ch && ch.r === +c.rev && ch.t > 0 && Date.now() / 1000 - ch.t < c.days * 86400 ? ch : null;
  };
  var configured = {};
  var tagLoaded = false;
  var loadTags = function (ch) {
    var ids = [ch.a && c.ga, ch.m && c.ads].filter(Boolean);
    if (!ids.length) { return; }
    if (!tagLoaded) {
      tagLoaded = true;
      g('js', new Date());
      var s = d.createElement('script');
      s.async = true;
      s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(ids[0]);
      (d.head || d.documentElement).appendChild(s);
    }
    ids.forEach(function (id) {
      w['ga-disable-' + id] = false;
      // Cookies de mesure d'audience limités à 13 mois (CNIL) ; Google met 2 ans par défaut.
      if (!configured[id]) { configured[id] = true; g('config', id, id === c.ga ? { cookie_expires: 34128000 } : {}); }
    });
  };

  // Efface les cookies Google des catégories refusées, sur tous les niveaux de domaine.
  var erase = function (ch) {
    var names = [!ch.a && /^(_ga|_gid$|_gat)/, !ch.m && /^(_gcl|_gac|__gads|__gpi)/].filter(Boolean);
    if (!names.length) { return; }
    var parts = location.hostname.split('.');
    var domains = [''].concat(parts.map(function (_, i) { return '; domain=.' + parts.slice(i).join('.'); }));
    d.cookie.split(';').map(function (x) { return x.split('=')[0].trim(); })
      .filter(function (n) { return names.some(function (re) { return re.test(n); }); })
      .forEach(function (n) {
        domains.forEach(function (dom) { d.cookie = n + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + dom; });
      });
  };

  // Réactive, dans l'ordre de la page, les balises neutralisées dont la catégorie est acceptée.
  var release = function (ch) {
    var list = d.querySelectorAll('script[type="text/plain"][data-kscm]');
    Array.prototype.forEach.call(list, function (el) {
      var ok = el.getAttribute('data-kscm').split(' ').some(function (k) {
        return (k === 'analytics' && ch.a) || (k === 'ads' && ch.m);
      });
      if (!ok) { return; }
      var s = d.createElement('script');
      Array.prototype.forEach.call(el.attributes, function (at) {
        if (['type', 'data-kscm', 'data-kscm-type'].indexOf(at.name) < 0) { s.setAttribute(at.name, at.value); }
      });
      if (el.getAttribute('data-kscm-type')) { s.type = el.getAttribute('data-kscm-type'); }
      if (el.hasAttribute('src')) { s.async = el.hasAttribute('async'); } else { s.text = el.text; }
      el.parentNode.replaceChild(s, el);
    });
    // Extension « WP Consent API » (Site Kit, WooCommerce…) : même choix.
    if (typeof w.wp_set_consent === 'function') {
      w.wp_set_consent('statistics', ch.a ? 'allow' : 'deny');
      w.wp_set_consent('marketing', ch.m ? 'allow' : 'deny');
    }
  };

  var apply = function (ch) {
    g('consent', 'update', state(ch));
    [!ch.a && c.ga, !ch.m && c.ads].filter(Boolean).forEach(function (id) { w['ga-disable-' + id] = true; });
    erase(ch);
    loadTags(ch);
    if (d.readyState === 'loading') {
      d.addEventListener('DOMContentLoaded', function () { release(ch); });
    } else {
      release(ch);
    }
  };

  var current = read();
  w.wp_consent_type = 'optin';

  // method : accept_all, refuse_all ou custom.
  var save = function (a, m, method) {
    var ch = { a: !!a, m: !!m, r: +c.rev, t: Math.floor(Date.now() / 1000) };
    d.cookie = NAME + '=' + [ch.a ? 1 : 0, ch.m ? 1 : 0, ch.r, ch.t].join('.') +
      '; path=/; max-age=' + (c.days * 86400) + '; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
    current = ch;
    apply(ch);
    var detail = { choice: ch, method: method || 'custom' };
    var ev;
    try {
      ev = new CustomEvent('kscm:consent', { detail: detail });
    } catch (e) {
      ev = d.createEvent('CustomEvent');
      ev.initCustomEvent('kscm:consent', false, false, detail);
    }
    d.dispatchEvent(ev);
    return ch;
  };

  if (current) { apply(current); }
  w.kscm = { config: c, choice: function () { return current; }, save: save };
})(window, document);
