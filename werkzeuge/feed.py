#!/usr/bin/env python3
"""beyond-decay.org – RSS-Feeds aus den Listen „Aktuell“ und „Nachträge und Korrekturen“.

Erzeugt feed_de.xml (aus index.html) und feed_en.xml (aus index-en.html).
Nach jeder Änderung an Aktuell oder Nachträgen neu ausführen:  python3 werkzeuge/feed.py
"""
import html, re, sys
from datetime import datetime, timezone
from email.utils import format_datetime
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
BASE = 'https://beyond-decay.org/'
MAX = 40
MONATE = {'januar': 1, 'februar': 2, 'märz': 3, 'maerz': 3, 'april': 4, 'mai': 5, 'juni': 6, 'juli': 7,
          'august': 8, 'september': 9, 'oktober': 10, 'november': 11, 'dezember': 12,
          'january': 1, 'february': 2, 'march': 3, 'may': 5, 'june': 6, 'july': 7, 'october': 10, 'december': 12}

ITEM = re.compile(r'<a class="aktuell-item" href="([^"]+)">\s*<div class="aktuell-date">(.*?)</div>\s*'
                  r'<div class="aktuell-title">(.*?)</div>\s*(?:<p class="aktuell-desc">(.*?)</p>)?', re.S)


def text(s):
    return html.unescape(re.sub(r'<[^>]+>', '', s or '')).strip()


def verfasser(url):
    # Verfasser aus der Zeile unter dem Titel der verlinkten Seite
    beide = 'Hans Ley & Claude Dedo (Anthropic)'
    if not url.startswith(BASE):
        return beide
    p = ROOT / url[len(BASE):].split('#')[0]
    try:
        m = re.search(r'<span class="essay-label">(.*?)</span>', p.read_text(encoding='utf-8'), re.S)
    except OSError:
        return beide
    if m and 'Claude' in m.group(1) and 'Hans Ley' not in m.group(1):
        return 'Claude Dedo (Anthropic)'
    return beide


def mit_kennung(url, von='rss'):
    # Kennzeichen für den Seitenzähler: ?von=rss vor einem eventuellen #Anker
    teil, _, anker = url.partition('#')
    teil += ('&' if '?' in teil else '?') + 'von=' + von
    return teil + ('#' + anker if anker else '')


def datum(s):
    m = re.search(r'(\d{1,2})\.?\s+([A-Za-zÄÖÜäöü]+)\s+(\d{4})', s)
    if not m:
        return None
    mon = MONATE.get(m.group(2).lower())
    if not mon:
        return None
    return datetime(int(m.group(3)), mon, int(m.group(1)), 12, 0, tzinfo=timezone.utc)


def liste(seite, list_id):
    i = seite.find(f'id="{list_id}"')
    if i < 0:
        return []
    j = seite.find('</a>\n    </div>', i)  # Ende der Liste
    teil = seite[i:j + 4 if j > i else None]
    return ITEM.findall(teil)


def seite_html(ausgabe, sprache, titel, beschreibung, eintraege):
    # Lesbare Seite zum Feed für Besucher im Browser (Browser zeigen RSS sonst nur als Code)
    en = sprache == 'en'
    adresse = BASE + ausgabe
    haupt = 'index-en.html' if en else 'index.html'
    hinweis = (f'This is the page for our <strong>RSS feed</strong>. To be notified of new texts, copy this address into your feed reader '
               f'(e.g. Feedly, Inoreader, Thunderbird or NetNewsWire): <code>{adresse}</code>') if en else (
               f'Das ist die Seite zu unserem <strong>RSS-Feed</strong>. Wer über neue Texte benachrichtigt werden möchte, kopiert diese Adresse '
               f'in seinen Feedreader (zum Beispiel Feedly, Inoreader, Thunderbird oder NetNewsWire): <code>{adresse}</code>')
    zur = '&larr; beyond-decay.org main page' if en else '&larr; Zur Hauptseite von beyond-decay.org'
    monat = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'] if en else \
            ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember']
    z = []
    for d, url, tit, desc, art in eintraege:
        dat = f'{d.day} {monat[d.month - 1]} {d.year}' if en else f'{d.day}. {monat[d.month - 1]} {d.year}'
        z.append(f'<div class="item"><div class="meta">{dat}{" · " + html.escape(art) if art else ""}</div>'
                 f'<a href="{html.escape(mit_kennung(url))}">{html.escape(tit)}</a>'
                 + (f'<p>{html.escape(desc)}</p>' if desc else '') + '</div>')
    name = ausgabe.replace('.xml', '.html')
    seite = f'''<!DOCTYPE html>
<html lang="{sprache}">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>{html.escape(titel)}</title>
<link rel="alternate" type="application/rss+xml" title="{html.escape(titel)}" href="/{ausgabe}">
<style>
  body {{ margin: 0; background: #fafaf8; color: #1a1a1a; font: 17px/1.55 Georgia, "Times New Roman", serif; }}
  .wrap {{ max-width: 760px; margin: 0 auto; padding: 28px 20px 60px; }}
  .hinweis {{ background: #f0f0ed; border-left: 3px solid #8a6d2f; padding: 12px 16px; font-size: 15px; margin-bottom: 26px; }}
  .hinweis code {{ background: #fff; padding: 1px 5px; border: 1px solid #ddd; user-select: all; word-break: break-all; }}
  h1 {{ font-size: 26px; margin: 0 0 4px; }}
  .sub {{ color: #555; font-size: 15px; margin: 0 0 22px; }}
  .item {{ padding: 12px 0; border-top: 1px solid rgba(138,109,47,.3); }}
  .meta {{ font: 12px/1.4 ui-monospace, Menlo, Consolas, monospace; color: #8a6d2f; text-transform: uppercase; letter-spacing: .04em; }}
  .item a {{ color: #1a1a1a; font-size: 19px; text-decoration: none; border-bottom: 1px solid rgba(138,109,47,.4); }}
  .item a:hover {{ color: #8a6d2f; }}
  .item p {{ margin: 4px 0 0; color: #444; font-size: 15px; }}
  .zurueck {{ font-size: 15px; }} .zurueck a {{ color: #8a6d2f; }}
</style>
</head>
<body><div class="wrap">
<p class="zurueck"><a href="/{haupt}">{zur}</a></p>
<div class="hinweis">{hinweis}</div>
<h1>{html.escape(titel)}</h1>
<p class="sub">{html.escape(beschreibung)}</p>
{chr(10).join(z)}
</div>
<script src="/zaehler/z.js" defer></script>
</body>
</html>
'''
    (ROOT / name).write_text(seite, encoding='utf-8')
    print(f'{name}: Seite zum Feed')


def feed(index, ausgabe, sprache, titel, beschreibung):
    seite = (ROOT / index).read_text(encoding='utf-8')
    eintraege, gesehen = [], set()
    for list_id in ('aktuellList', 'nachtraegeList'):
        for href, dat, tit, desc in liste(seite, list_id):
            d = datum(text(dat))
            if not d:
                continue
            art = text(dat).split('·')[-1].strip() if '·' in dat else ''
            url = href if href.startswith('http') else BASE + href.lstrip('/')
            if url in gesehen:
                continue
            gesehen.add(url)
            eintraege.append((d, url, text(tit), text(desc), art))
    eintraege.sort(key=lambda e: e[0], reverse=True)
    eintraege = eintraege[:MAX]
    jetzt = eintraege[0][0] if eintraege else datetime.now(timezone.utc)
    x = ['<?xml version="1.0" encoding="UTF-8"?>',
         '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/">',
         '<channel>',
         f'<title>{html.escape(titel)}</title>',
         f'<link>{BASE}{"index.html" if sprache == "de" else "index-en.html"}</link>',
         f'<atom:link href="{BASE}{ausgabe}" rel="self" type="application/rss+xml"/>',
         f'<description>{html.escape(beschreibung)}</description>',
         f'<language>{sprache}</language>',
         f'<lastBuildDate>{format_datetime(jetzt)}</lastBuildDate>']
    for d, url, tit, desc, art in eintraege:
        x += ['<item>',
              f'<title>{html.escape(tit)}</title>',
              f'<link>{html.escape(mit_kennung(url))}</link>',
              f'<guid isPermaLink="true">{html.escape(url)}</guid>',
              f'<pubDate>{format_datetime(d)}</pubDate>',
              f'<dc:creator>{html.escape(verfasser(url))}</dc:creator>']
        if art:
            x.append(f'<category>{html.escape(art)}</category>')
        if desc:
            x.append(f'<description>{html.escape(desc)}</description>')
        x.append('</item>')
    x += ['</channel>', '</rss>', '']
    (ROOT / ausgabe).write_text('\n'.join(x), encoding='utf-8')
    seite_html(ausgabe, sprache, titel, beschreibung, eintraege)
    print(f'{ausgabe}: {len(eintraege)} Einträge')


feed('index.html', 'feed_de.xml', 'de', 'beyond-decay.org – Aktuell',
     'Neue Essays, Nachträge und Korrekturen von Hans Ley & Claude Dedo (Anthropic)')
feed('index-en.html', 'feed_en.xml', 'en', 'beyond-decay.org – Latest',
     'New essays, addenda and corrections by Hans Ley & Claude Dedo (Anthropic)')
