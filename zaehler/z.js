/* beyond-decay.org – Seitenzähler: nur Aufrufe, keine IP, keine Cookies */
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
