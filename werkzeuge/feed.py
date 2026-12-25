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
              '<dc:creator>Hans Ley &amp; Claude Dedo (Anthropic)</dc:creator>']
        if art:
            x.append(f'<category>{html.escape(art)}</category>')
        if desc:
            x.append(f'<description>{html.escape(desc)}</description>')
        x.append('</item>')
    x += ['</channel>', '</rss>', '']
    (ROOT / ausgabe).write_text('\n'.join(x), encoding='utf-8')
    print(f'{ausgabe}: {len(eintraege)} Einträge')


feed('index.html', 'feed_de.xml', 'de', 'beyond-decay.org – Aktuell',
     'Neue Essays, Nachträge und Korrekturen von Hans Ley & Claude Dedo (Anthropic)')
feed('index-en.html', 'feed_en.xml', 'en', 'beyond-decay.org – Latest',
     'New essays, addenda and corrections by Hans Ley & Claude Dedo (Anthropic)')
