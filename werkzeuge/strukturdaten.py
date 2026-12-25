#!/usr/bin/env python3
"""beyond-decay.org – Feed-Hinweis und strukturierte Daten (schema.org) in die Seiten schreiben.

Für jede Seite aus sitemap.xml wird vor </head> ein verwalteter Block eingesetzt bzw. erneuert:
  - <link rel="alternate" type="application/rss+xml"> auf feed_de.xml bzw. feed_en.xml (alle Seiten)
  - <script type="application/ld+json"> mit Article-Angaben (nur Texte von Hans Ley & Claude Dedo,
    keine Übersichtsseiten, keine noindex-Seiten)
Der Block steht zwischen <!-- bd-meta:start --> und <!-- bd-meta:end --> und wird bei jedem Lauf ersetzt.
Aufruf: python3 werkzeuge/strukturdaten.py [datei.html ...]   (ohne Argumente: alle Seiten der Sitemap)
"""
import html, json, re, subprocess, sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
BASE = 'https://beyond-decay.org/'
START, ENDE = '<!-- bd-meta:start -->', '<!-- bd-meta:end -->'
UEBERSICHT = re.compile(r'^(index|index-en|home|home-neu|alle-essays(_en)?|beyond-decay-themen|themenpakete(_en)?|reihen(_en)?|'
                        r'maschinenraum_(de|en)|suche_(de|en)|impressum|zuschriften_(de|en)|uebersicht-[a-z]+|overview-[a-z]+|'
                        r'[a-z0-9\-]*-wegweiser(_en)?|Wegweiser_beyond-decay|register[a-z_\-]*|offene-briefe_(de|en)|'
                        r'buchbesprechungen[a-z_\-]*|die-leiter-der-leitenden|club-der-toten-philosophen[a-z_\-]*)\.html$')
MON = {'januar': 1, 'februar': 2, 'märz': 3, 'april': 4, 'mai': 5, 'juni': 6, 'juli': 7, 'august': 8,
       'september': 9, 'oktober': 10, 'november': 11, 'dezember': 12, 'january': 1, 'february': 2, 'march': 3,
       'may': 5, 'june': 6, 'july': 7, 'october': 10, 'december': 12}
D1 = re.compile(r'(\d{1,2})\.?\s+(' + '|'.join(MON) + r')\s+(20\d\d)', re.I)        # 25. Dezember 2026 / 25 December 2026
D2 = re.compile(r'(' + '|'.join(MON) + r')\s+(\d{1,2}),\s+(20\d\d)', re.I)            # December 25, 2026


def text(s):
    return html.unescape(re.sub(r'<[^>]+>', '', s or '')).strip()


def finde_datum(s):
    kand = []
    for m in D1.finditer(s):
        kand.append((m.start(), f'{m.group(3)}-{MON[m.group(2).lower()]:02d}-{int(m.group(1)):02d}'))
    for m in D2.finditer(s):
        kand.append((m.start(), f'{m.group(3)}-{MON[m.group(1).lower()]:02d}-{int(m.group(2)):02d}'))
    return min(kand)[1] if kand else None


def sitemap():
    s = (ROOT / 'sitemap.xml').read_text(encoding='utf-8')
    out = {}
    for blk in re.findall(r'<url>(.*?)</url>', s, re.S):
        loc = re.search(r'<loc>(.*?)</loc>', blk)
        lm = re.search(r'<lastmod>(.*?)</lastmod>', blk)
        if loc and loc.group(1).startswith(BASE):
            out[loc.group(1)[len(BASE):]] = lm.group(1)[:10] if lm else None
    return out


def git_erstdatum():
    try:
        r = subprocess.run(['git', '-C', str(ROOT), 'log', '--diff-filter=A', '--name-only', '--format=@%as'],
                           capture_output=True, text=True, check=True).stdout
    except Exception:
        return {}
    d, cur = {}, None
    for z in r.splitlines():
        if z.startswith('@'):
            cur = z[1:]
        elif z.strip():
            d[z.strip()] = cur          # log ist absteigend: der letzte Treffer ist der früheste
    return d


def autoren(body):
    # Verfasser nach der Zeile unter dem Titel: Texte, die Claude allein geschrieben hat, nennen nur Claude
    claude = {'@type': 'Organization', 'name': 'Claude Dedo (Anthropic)', 'url': 'https://www.anthropic.com/'}
    hans = {'@type': 'Person', 'name': 'Hans Ley', 'url': BASE}
    m = re.search(r'<span class="essay-label">(.*?)</span>', body, re.S)
    if m and 'Claude' in m.group(1) and 'Hans Ley' not in m.group(1):
        return [claude]
    return [hans, claude]


def block(rel, s, lastmod, erst):
    lang = (re.search(r'<html[^>]*\blang="([a-z]{2})', s) or [None, 'de'])[1]
    feed = 'feed_en.xml' if lang == 'en' else 'feed_de.xml'
    ftitel = 'beyond-decay.org – Latest' if lang == 'en' else 'beyond-decay.org – Aktuell'
    teile = [START, f'<link rel="alternate" type="application/rss+xml" title="{ftitel}" href="/{feed}">']
    name = Path(rel).name
    kopf = s[:s.find('</head>')]
    artikel = (not UEBERSICHT.match(name) and ('Hans Ley' in s or 'Claude Dedo' in s) and not re.search(r'name="robots"[^>]*noindex', kopf, re.I))
    if artikel:
        titel = text((re.search(r'<title>(.*?)</title>', s, re.S) or [None, ''])[1])
        titel = re.sub(r'\s*[—–-]\s*beyond-decay\.org\s*$', '', titel)
        h1 = re.search(r'<h1[^>]*>(.*?)</h1>', s, re.S)
        if not titel and h1:
            titel = text(h1.group(1))
        desc = (re.search(r'<meta name="description" content="([^"]*)"', s) or [None, ''])[1]
        canon = (re.search(r'<link rel="canonical" href="([^"]+)"', s) or [None, BASE + rel])[1]
        body = s[s.find('<body'):]
        kand = []
        for rx in (r'<span class="essay-label">(.*?)</span>', r'<div class="author-block"[^>]*>(.*?)</div>'):
            m = re.search(rx, body, re.S)
            kand.append(finde_datum(m.group(1)) if m else None)
        i = body.find('Hans Ley')
        kand.append(finde_datum(body[max(0, i - 400):i + 400]) if i >= 0 else None)
        kand.append(finde_datum(body[:6000]))
        # Datumsangaben vor 2025 sind fast immer Ereignisse im Text, nicht das Erscheinungsdatum
        pub = next((k for k in kand if k and k >= '2025-01-01'), None) or erst
        mod = lastmod if (lastmod and (not pub or lastmod >= pub)) else pub
        d = {'@context': 'https://schema.org', '@type': 'Article',
             'headline': titel[:110], 'inLanguage': lang, 'url': canon, 'mainEntityOfPage': canon,
             'author': autoren(body),
             'publisher': {'@type': 'Organization', 'name': 'beyond-decay.org', 'url': BASE}}
        if desc:
            d['description'] = html.unescape(desc)
        if pub:
            d['datePublished'] = pub
        if mod:
            d['dateModified'] = mod
        img = re.search(r'<meta property="og:image" content="([^"]+)"', s)
        if img:
            d['image'] = img.group(1)
        if titel:
            teile.append('<script type="application/ld+json">' +
                         json.dumps(d, ensure_ascii=False, separators=(',', ':')).replace('</', '<\\/') + '</script>')
    teile.append(ENDE)
    return '\n'.join(teile), artikel


def bearbeite(rel, lastmod, erst):
    p = ROOT / rel
    if not p.is_file() or p.suffix != '.html':
        return None
    s = p.read_text(encoding='utf-8')
    if '</head>' not in s:
        return None
    s = re.sub(r'\n?[ \t]*' + re.escape(START) + r'.*?' + re.escape(ENDE), '', s, flags=re.S)
    b, artikel = block(rel, s, lastmod, erst)
    neu = s.replace('</head>', b + '\n</head>', 1)
    if neu != p.read_text(encoding='utf-8'):
        p.write_text(neu, encoding='utf-8')
    return artikel


def main():
    sm = sitemap()
    erst = git_erstdatum()
    ziel = sys.argv[1:] or list(sm)
    n = a = 0
    for rel in ziel:
        r = bearbeite(rel, sm.get(rel), erst.get(rel))
        if r is None:
            continue
        n += 1
        a += bool(r)
    print(f'{n} Seiten mit Feed-Hinweis, davon {a} mit Article-Daten')


if __name__ == '__main__':
    main()
