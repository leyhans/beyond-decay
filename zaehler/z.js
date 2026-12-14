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
    if (r === 'beyond-decay.org') r = '';
    var d = 'p=' + encodeURIComponent(location.pathname) + '&r=' + encodeURIComponent(r);
    if (navigator.sendBeacon) {
      navigator.sendBeacon('/zaehler/z.php', new Blob([d], { type: 'application/x-www-form-urlencoded' }));
    } else {
      var x = new XMLHttpRequest(); x.open('POST', '/zaehler/z.php', true);
      x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded'); x.send(d);
    }
  } catch (e) {}
})();
