#!/usr/bin/env python3
"""Baut suche/daten/index.tsv aus allen veröffentlichten Seiten (ohne noindex, Weiterleitungen, Bücher, Werkzeugseiten).
Aufruf: python3 werkzeuge/suchindex.py  (im Wurzelverzeichnis des Repos)"""
import re, glob, os, html, sys
R = os.path.dirname(os.path.dirname(os.path.abspath(__file__))) + '/'
AUSGESCHLOSSEN_ORDNER = ('buecher/', 'polygon-pdf/', 'zaehler/', 'suche/', 'werkzeuge/', '.git/')
AUSGESCHLOSSEN_DATEI = {'index.html', 'index-en.html', 'home-neu.html', 'buecher.html', 'suche_de.html', 'suche_en.html', 'impressum.html'}
zeilen = []
for f in sorted(glob.glob(R + '**/*.html', recursive=True)):
    rel = os.path.relpath(f, R)
    if rel.startswith(AUSGESCHLOSSEN_ORDNER) or os.path.basename(rel) in AUSGESCHLOSSEN_DATEI and '/' not in rel:
        continue
    s = open(f, encoding='utf-8', errors='ignore').read()
    kopf = s[:6000].lower()
    if re.search(r'<meta[^>]+name="robots"[^>]+noindex', kopf) or re.search(r'http-equiv="refresh"', kopf):
        continue
    m = re.search(r'<title>(.*?)</title>', s, re.S)
    if not m: continue
    titel = html.unescape(re.sub(r'\s+', ' ', m.group(1))).strip()
    titel = re.sub(r'\s*[—|·–-]\s*beyond-decay(\.org)?\s*$', '', titel, flags=re.I).strip() or rel
    sprache = 'en' if (re.search(r'<html[^>]+lang="en', s[:600]) or rel.endswith('_en.html')) else 'de'
    k = re.search(r'<main.*?</main>', s, re.S) or re.search(r'<body.*?</body>', s, re.S)
    t = k.group(0) if k else s
    t = re.sub(r'<(script|style|nav)\b.*?</\1>', ' ', t, flags=re.S | re.I)
    t = html.unescape(re.sub(r'<[^>]+>', ' ', t))
    t = re.sub(r'\s+', ' ', t).strip()
    if len(t) < 200: continue
    zeilen.append('\t'.join(['/' + rel, sprache, titel.replace('\t', ' '), t.replace('\t', ' ')]))
# Doppelte Fassungen (Archivkopien in Unterordnern) entfernen: gleicher Titel und gleiche Sprache -> Seite im Hauptordner bevorzugen
zeilen.sort(key=lambda z: (z.split('\t')[0].count('/'), z.split('\t')[0]))
gesehen = set(); eindeutig = []
for z in zeilen:
    u, l, ti = z.split('\t')[:3]
    if (l, ti.lower()) in gesehen: continue
    gesehen.add((l, ti.lower())); eindeutig.append(z)
zeilen = sorted(eindeutig)
open(R + 'suche/daten/index.tsv', 'w', encoding='utf-8').write('\n'.join(zeilen) + '\n')
print(len(zeilen), 'Seiten,', round(os.path.getsize(R + 'suche/daten/index.tsv') / 1e6, 1), 'MB', file=sys.stderr)
