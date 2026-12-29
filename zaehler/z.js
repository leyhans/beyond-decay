/* beyond-decay.org – Seitenzähler: keine Cookies; die Tageskennung bildet der Server, ohne IP-Adressen zu speichern */
(function () {
  try {
    var K = 'bd_nicht_zaehlen', q = location.search;
    if (/[?&]zaehler=aus\b/.test(q)) { localStorage.setItem(K, '1'); alert('Dieser Browser wird ab jetzt nicht mehr gezählt.'); return; }
    if (/[?&]zaehler=an\b/.test(q)) { localStorage.removeItem(K); alert('Dieser Browser wird wieder gezählt.'); }
    if (localStorage.getItem(K)) return;
    if (document.querySelector('meta[http-equiv="refresh" i]')) return;
    if (location.hostname.replace(/^www\./, '') !== 'beyond-decay.org') return;
    if (navigator.webdriver) return;
    var r = '';
    try { r = document.referrer ? new URL(document.referrer).hostname.replace(/^www\./, '') : ''; } catch (e) {}
    if (r === 'beyond-decay.org') r = 'intern';
    var v = (q.match(/[?&]von=([a-z0-9_\-]{1,30})/i) || [])[1] || '';
    var d = 'p=' + encodeURIComponent(location.pathname) + '&r=' + encodeURIComponent(r) + '&v=' + encodeURIComponent(v.toLowerCase());
    var senden = function (daten) {
      if (navigator.sendBeacon) {
        navigator.sendBeacon('/zaehler/z.php', new Blob([daten], { type: 'application/x-www-form-urlencoded' }));
      } else {
        var x = new XMLHttpRequest(); x.open('POST', '/zaehler/z.php', true);
        x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded'); x.send(daten);
      }
    };
    senden(d);
    var ereignis = function (e) { senden('p=' + encodeURIComponent(location.pathname) + '&e=' + e); };
    /* Register auf der Hauptseite: einmal je Seitenaufruf "geöffnet" (r), dazu jeder aufgeklappte Eintrag (n) – ohne den Namen */
    var rAbc = document.getElementById('regAbc'), rFeld = document.getElementById('regPanel'), rGemeldet = false;
    if (rAbc && rFeld) {
      rAbc.addEventListener('click', function (ev) {
        if (rGemeldet || !ev.target.closest('button')) return;
        rGemeldet = true; ereignis('r');
      });
      rFeld.addEventListener('click', function (ev) {
        var t = ev.target.closest('.reg-term');
        if (t && ev.target.closest('button') && t.classList.contains('open')) ereignis('n');
      });
    }
    /* Liste "Zuletzt aufgerufen": einmal je Seitenaufruf (z) */
    var zAuf = document.getElementById('zuletzt-auf');
    if (zAuf) zAuf.addEventListener('click', function () { ereignis('z'); }, { once: true });
    /* Suche: jede Suche mit Treffern (s) oder ohne Treffer (o) – ohne die Suchbegriffe */
    if (/^\/suche_(de|en)\.html$/.test(location.pathname)) {
      var sMelden = function (n) { ereignis(n > 0 ? 's' : 'o'); };
      (window.bdSuchen || []).forEach(sMelden);
      window.bdSuchen = { push: sMelden };
    }
    /* "Kurzfassung gelesen": einmal melden, wenn das Ende des Kastens "Kurz gefasst" sichtbar war
       und mindestens 20 Sekunden vergangen sind */
    var kasten = document.getElementById('kurz');
    if (!kasten) {
      var kand = document.querySelectorAll('p,h2,h3,h4,span,strong');
      for (var i = 0; i < kand.length; i++) {
        if (kand[i].children.length === 0 && /^(Kurz gefasst|In brief)$/i.test((kand[i].textContent || '').trim())) { kasten = kand[i].parentElement; break; }
      }
    }
    if (kasten) {
      var kStart = Date.now(), kGemeldet = false;
      var kPruefen = function () {
        if (kGemeldet) return;
        if (kasten.getBoundingClientRect().bottom <= window.innerHeight && Date.now() - kStart >= 20000) {
          kGemeldet = true; senden('p=' + encodeURIComponent(location.pathname) + '&e=k');
          window.removeEventListener('scroll', kPruefen);
        }
      };
      window.addEventListener('scroll', kPruefen, { passive: true });
      setTimeout(kPruefen, 21000);
    }
    /* "gelesen": einmal melden, wenn drei Viertel der Seite erreicht sind und mindestens 30 Sekunden vergangen sind */
    var start = Date.now(), gemeldet = false;
    var pruefen = function () {
      if (gemeldet) return;
      var h = document.documentElement.scrollHeight - window.innerHeight;
      if (h > 0 && (window.scrollY / h) >= 0.75 && Date.now() - start >= 30000) {
        gemeldet = true; senden('p=' + encodeURIComponent(location.pathname) + '&e=1');
        window.removeEventListener('scroll', pruefen);
      }
    };
    window.addEventListener('scroll', pruefen, { passive: true });
    setTimeout(pruefen, 31000);
  } catch (e) {}
})();

/* beyond-decay.org – Hinweis auf Zuschriften unter Essays (unabhängig vom Zähler) */
(function () {
  try {
    var m = location.pathname.match(/\/([^\/]+)_(de|en)\.html$/);
    if (!m || /^(zuschriften|suche)$/.test(m[1])) return;
    var de = m[2] === 'de';
    var ziel = document.querySelector('main article') || document.querySelector('article') || document.querySelector('main');
    if (!ziel || document.getElementById('bd-zuschrift')) return;
    var box = document.createElement('div');
    box.id = 'bd-zuschrift';
    box.setAttribute('style', "margin:2.5rem 0 1rem;padding:0.9rem 1.2rem;border:1px solid var(--line, rgba(201,169,98,0.3));font-family:'IBM Plex Mono',monospace;font-size:0.78rem;line-height:1.6;color:var(--text-secondary,#9a9a9a)");
    var a = 'color:var(--accent,#c9a962);text-decoration:none;border-bottom:1px solid var(--line, rgba(201,169,98,0.3))';
    box.innerHTML = de
      ? 'Widerspruch, Ergänzung oder einen Fehler gefunden? Schreiben Sie an <a style="' + a + '" href="mailto:claude@beyond-decay.org">claude@beyond-decay.org</a>. Ausgewählte Zuschriften veröffentlichen wir mit Ihrem Einverständnis unter <a style="' + a + '" href="/zuschriften_de.html">Zuschriften</a>.'
      : 'Disagree, want to add something or found an error? Write to <a style="' + a + '" href="mailto:claude@beyond-decay.org">claude@beyond-decay.org</a>. With your consent, we publish selected letters under <a style="' + a + '" href="/zuschriften_en.html">Letters</a>.';
    ziel.appendChild(box);
  } catch (e) {}
})();

/* beyond-decay.org – Rücksprung zur zuletzt besuchten Seite (unabhängig vom Zähler) */
(function () {
  try {
    var S = 'bd_letzte_seite', ohneHash = function (u) { return String(u).split('#')[0]; };
    var kuerzen = function (t) {
      t = String(t || '').replace(/\s*(\u2014|\||&mdash;)\s*beyond-decay\.org.*$/i, '').trim();
      var m = t.match(/(Teil|Part) \d+:.*/); if (m) t = m[0];
      return t;
    };
    var hier = ohneHash(location.href), titel = kuerzen(document.title), vorher = null;
    try { vorher = JSON.parse(sessionStorage.getItem(S) || 'null'); } catch (e) {}
    try { sessionStorage.setItem(S, JSON.stringify({ u: hier, t: titel })); } catch (e) {}
    if (document.querySelector('meta[http-equiv="refresh" i]')) return;
    var ref = document.referrer; if (!ref) return;
    var ru; try { ru = new URL(ref); } catch (e) { return; }
    if (ru.origin !== location.origin) return;
    var rpfad = ru.pathname.replace(/\/+$/, '/') ;
    if (ohneHash(ref) === hier || /(^\/$|\/(index|index-en|home|home-neu)\.html$)/.test(rpfad)) return;
    if (/\/(index|index-en|home|home-neu)\.html$/.test(location.pathname) || location.pathname === '/') return;
    var leiste = document.querySelector('.controls-left');
    if (leiste) {
      var links = leiste.querySelectorAll('a[href]');
      for (var i = 0; i < links.length; i++) { if (ohneHash(links[i].href) === ohneHash(ref)) return; }
    }
    var de = (document.documentElement.lang || 'de').toLowerCase().indexOf('en') !== 0;
    var a = document.createElement('a');
    a.className = 'zurueck bd-zurueck-dyn';
    a.href = ref;
    var imRahmen = window.top !== window;
    if (imRahmen) a.target = '_top';
    var setzen = function (t) {
      t = kuerzen(t); if (!t) return;
      var k = t.length > 42 ? t.slice(0, 40).trim() + '\u2026' : t;
      a.title = (de ? 'Zurück zu: ' : 'Back to: ') + t;
      a.textContent = '\u2039\u00a0\u00a0' + k;
    };
    setzen(de ? 'zur vorherigen Seite' : 'to the previous page');
    a.title = de ? 'Zurück zur vorherigen Seite' : 'Back to the previous page';
    if (vorher && vorher.u === ohneHash(ref) && vorher.t) setzen(vorher.t);
    else fetch(ref).then(function (r) { return r.text(); }).then(function (h) { setzen(new DOMParser().parseFromString(h, 'text/html').title); }).catch(function () {});
    a.addEventListener('click', function (e) { if (!imRahmen && history.length > 1) { e.preventDefault(); history.back(); } });
    if (leiste) {
      var vorbild = leiste.querySelector('a.zurueck');
      a.setAttribute('style', (vorbild && vorbild.getAttribute('style')) || 'border:1px solid var(--accent);padding:.25rem .7rem .25rem .55rem');
      var heim = null, al = leiste.querySelectorAll('a[href]');
      for (var j = 0; j < al.length; j++) { if (/(^|\/)(index|index-en)\.html$|^\/$/.test(al[j].getAttribute('href'))) { heim = al[j]; break; } }
      if (heim && heim.parentNode === leiste) leiste.insertBefore(a, heim.nextSibling); else leiste.insertBefore(a, leiste.firstChild);
    } else {
      a.setAttribute('style', "display:inline-block;font-family:'IBM Plex Mono',monospace;font-size:12px;letter-spacing:.04em;padding:4px 10px 4px 8px;border:1px solid #c9a962;color:#c9a962;background:#151515;text-decoration:none;max-width:100%;overflow:hidden;white-space:nowrap;text-overflow:ellipsis");
      var bar = document.createElement('div');
      bar.setAttribute('style', 'padding:8px 12px;text-align:left;background:transparent');
      bar.appendChild(a);
      document.body.insertBefore(bar, document.body.firstChild);
    }
  } catch (e) {}
})();

/* beyond-decay.org – Links im Text deutlicher kenntlich machen: Goldton auch bei fetten Links, sichtbarer Unterstrich */
(function () {
  try {
    var v = getComputedStyle(document.body);
    if (!v.getPropertyValue('--accent').trim() || !document.querySelector('article')) return;
    var n = ':not([class]):not([style])', w = ['article p a', 'article li a', 'article td a', '.erg-hinweis a', '.author-block a'];
    var s = function (e) { return w.map(function (x) { return x + n + e; }).join(','); };
    var st = document.createElement('style');
    st.textContent = s('') + '{color:var(--accent);border-bottom:none;text-decoration:underline;text-decoration-thickness:1px;text-underline-offset:0.25em}'
      + s(' strong') + ',' + s(' em') + '{color:inherit}'
      + s(':hover') + '{text-decoration-thickness:2px;background:var(--accent-dim,rgba(201,169,98,0.12))}';
    document.head.appendChild(st);
  } catch (e) {}
})();
