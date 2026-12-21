#!/usr/bin/env python3
"""Baut /schriften/schriften.css und kopiert die woff2-Dateien aus Fontsource-Paketen.
Aufruf: schriften_bauen.py <node_modules> <zielordner>"""
import re, sys, shutil, os

NM, ZIEL = sys.argv[1], sys.argv[2]
os.makedirs(ZIEL, exist_ok=True)

SUBSETS = {"latin", "latin-ext", "cyrillic", "cyrillic-ext"}

# (Paketpfad, CSS-Dateien, erlaubte Subsets, Familienname neu oder None)
PLAN = [
    ("@fontsource/ibm-plex-serif", ["300", "400", "500", "600", "300-italic", "400-italic"], SUBSETS, None),
    ("@fontsource/ibm-plex-sans", ["300", "400", "500", "600", "300-italic", "400-italic"], SUBSETS, None),
    ("@fontsource/ibm-plex-mono", ["300", "400", "500"], SUBSETS, None),
    ("@fontsource/libre-baskerville", ["400", "700", "400-italic"], SUBSETS, None),
    ("@fontsource/jetbrains-mono", ["400", "500"], SUBSETS, None),
    ("@fontsource/noto-naskh-arabic", ["400", "500", "600", "700"], {"arabic", "latin", "latin-ext"}, None),
    ("@fontsource-variable/source-serif-4", ["opsz", "opsz-italic"], SUBSETS, "Source Serif 4"),
    ("@fontsource-variable/literata", ["opsz"], SUBSETS, "Literata"),
]

blockre = re.compile(r"/\*\s*([^*]+?)\s*\*/\s*(@font-face\s*\{.*?\})", re.S)
out = ["/* Selbst gehostete Schriften (SIL Open Font License), aus Fontsource. Keine Verbindung zu Google. */"]
n = 0
for pkg, files, subsets, rename in PLAN:
    for f in files:
        css = open(f"{NM}/{pkg}/{f}.css", encoding="utf-8").read()
        for name, block in blockre.findall(css):
            urls = re.findall(r"url\(\./files/([^)]+?\.woff2)\)\s*format\('([^']+)'\)", block)
            if not urls:
                continue
            fname, fmt = urls[0]
            sub = next((s for s in sorted(subsets, key=len, reverse=True) if f"-{s}-" in fname), None)
            if sub is None:
                continue
            shutil.copy(f"{NM}/{pkg}/files/{fname}", f"{ZIEL}/{fname}")
            block = re.sub(r"src:[^;]+;", f"src: url(/schriften/{fname}) format('{fmt}');", block)
            if rename:
                block = re.sub(r"font-family:\s*'[^']+';", f"font-family: '{rename}';", block)
            out.append(block)
            n += 1
open(f"{ZIEL}/schriften.css", "w", encoding="utf-8").write("\n".join(out) + "\n")
print(n, "font-face")
