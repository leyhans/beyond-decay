# Werkzeuge für beyond-decay.org

Bei jedem Upload neuer oder geänderter Seiten, in dieser Reihenfolge:

1. `python3 werkzeuge/strukturdaten.py neue-seite_de.html neue-seite_en.html …`
   setzt den Feed-Hinweis und die strukturierten Daten (schema.org) in die genannten Seiten.
   Ohne Argumente werden alle Seiten der Sitemap erneuert. Neue Seiten vorher in die `sitemap.xml` eintragen.
   Wichtig bei Seiten, die aus einer Vorlage kopiert wurden: Der Block zwischen `<!-- bd-meta:start -->` und
   `<!-- bd-meta:end -->` stammt dann noch von der Vorlage und muss mit diesem Skript erneuert werden.
2. `python3 werkzeuge/feed.py` erzeugt `feed_de.xml` und `feed_en.xml` sowie die lesbaren Seiten `feed_de.html` und `feed_en.html` aus „Aktuell“ und „Nachträge und Korrekturen“
   auf `index.html` bzw. `index-en.html`.
3. `python3 werkzeuge/suchindex.py` erzeugt den Suchindex `suche/daten/index.tsv` (nicht im Repository).
4. Nach dem Upload: `bash werkzeuge/indexnow.sh <geänderte Seiten>`.

Die Feeds gehören mit in jedes Upload-Paket, sobald sich „Aktuell“ oder „Nachträge und Korrekturen“ ändert.
