<?php
// beyond-decay.org – Auswertung des Seitenzählers (nur mit Schlüssel)
$sf = __DIR__ . '/daten/schluessel.txt';
$schluessel = is_file($sf) ? trim(file_get_contents($sf)) : '';
$k = isset($_GET['k']) ? (string)$_GET['k'] : '';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
if ($schluessel === '' || !hash_equals($schluessel, $k)) { http_response_code(404); echo 'Not found'; exit; }
require __DIR__ . '/uebersicht.php';

$tage = isset($_GET['t']) ? (int)$_GET['t'] : 30;          // 0 = alles
$ab = $tage > 0 ? gmdate('Y-m-d', time() - ($tage - 1) * 86400) : '0000-00-00';

$proTag = array(); $proSeite = array(); $herkunft = array();
$gelTag = array(); $gelSeite = array(); $quellen = array(); $quellenSeite = array();
$kurzTag = array(); $kurzSeite = array(); $besucher = array(); $hilfen = array();
foreach (glob(__DIR__ . '/daten/*.json') as $f) {
  $d = json_decode(file_get_contents($f), true);
  if (!is_array($d) || !isset($d['tage']) || !isset($d['herkunft'])) continue;   // Tageskennungen (besucher-*.json) überspringen
  foreach ($d['tage'] as $tag => $seiten) {
    if ($tag < $ab) continue;
    foreach ($seiten as $p => $n) {
      $proTag[$tag] = (isset($proTag[$tag]) ? $proTag[$tag] : 0) + $n;
      $proSeite[$p] = (isset($proSeite[$p]) ? $proSeite[$p] : 0) + $n;
    }
  }
  if (isset($d['gelesen'])) foreach ($d['gelesen'] as $tag => $seiten) {
    if ($tag < $ab) continue;
    foreach ($seiten as $p => $n) {
      $gelTag[$tag] = (isset($gelTag[$tag]) ? $gelTag[$tag] : 0) + $n;
      $gelSeite[$p] = (isset($gelSeite[$p]) ? $gelSeite[$p] : 0) + $n;
    }
  }
  if (isset($d['kurz'])) foreach ($d['kurz'] as $tag => $seiten) {
    if ($tag < $ab) continue;
    foreach ($seiten as $p => $n) {
      $kurzTag[$tag] = (isset($kurzTag[$tag]) ? $kurzTag[$tag] : 0) + $n;
      $kurzSeite[$p] = (isset($kurzSeite[$p]) ? $kurzSeite[$p] : 0) + $n;
    }
  }
  if (isset($d['hilfen'])) foreach ($d['hilfen'] as $tag => $seiten) {
    if ($tag < $ab) continue;
    foreach ($seiten as $p => $arten) foreach ($arten as $art => $n) {
      if (!isset($hilfen[$tag])) $hilfen[$tag] = array('r' => 0, 'n' => 0, 's' => 0, 'o' => 0, 'seite' => 0, 'z' => 0);
      if (isset($hilfen[$tag][$art])) $hilfen[$tag][$art] += $n;
    }
  }
  foreach (isset($d['tage']) ? $d['tage'] : array() as $tag => $seiten) {
    if ($tag < $ab) continue;
    foreach (array('/suche_de.html', '/suche_en.html') as $p) if (isset($seiten[$p])) {
      if (!isset($hilfen[$tag])) $hilfen[$tag] = array('r' => 0, 'n' => 0, 's' => 0, 'o' => 0, 'seite' => 0, 'z' => 0);
      $hilfen[$tag]['seite'] += $seiten[$p];
    }
  }
  if (isset($d['besucher'])) foreach ($d['besucher'] as $tag => $z) { if ($tag >= $ab) $besucher[$tag] = $z; }
  // Herkunft und Quellen werden monatsweise gezählt
  $monat = basename($f, '.json');
  if ($tage == 0 || $monat >= substr($ab, 0, 7)) {
    foreach ($d['herkunft'] as $h => $n) $herkunft[$h] = (isset($herkunft[$h]) ? $herkunft[$h] : 0) + $n;
    if (isset($d['quellen'])) foreach ($d['quellen'] as $p => $qs) foreach ($qs as $q => $n) {
      $quellen[$q] = (isset($quellen[$q]) ? $quellen[$q] : 0) + $n;
      $quellenSeite[$p][$q] = (isset($quellenSeite[$p][$q]) ? $quellenSeite[$p][$q] : 0) + $n;
    }
  }
}
// heutige (und noch nicht zusammengefasste) Tageskennungen
foreach (glob(__DIR__ . '/daten/besucher-*.json') as $bf) {
  $btag = substr(basename($bf, '.json'), 9);
  if ($btag >= $ab) $besucher[$btag] = besucher_zusammenfassen(json_decode(file_get_contents($bf), true));
}
krsort($besucher); krsort($hilfen);
$hSumme = array('r' => 0, 'n' => 0, 's' => 0, 'o' => 0, 'seite' => 0, 'z' => 0);
foreach ($hilfen as $z) foreach ($hSumme as $art => $x) $hSumme[$art] += $z[$art];
ksort($proTag); arsort($proSeite); arsort($herkunft); arsort($quellen);
foreach ($quellenSeite as $p => $qs) { arsort($qs); $quellenSeite[$p] = $qs; }
$summe = array_sum($proTag); $summeGel = array_sum($gelTag); $summeKurz = array_sum($kurzTag);
$texte = array(); $uebers = array();
foreach ($proSeite as $p => $n) { if (ist_uebersicht($p)) $uebers[$p] = $n; else $texte[$p] = $n; }
$summeTexte = array_sum($texte); $summeUebers = array_sum($uebers);
$summeBesucher = 0; $bekannt = 0; $summeFluechtig = 0; $summeLeser = 0;
foreach ($besucher as $z) {
  $summeBesucher += $z['n'];
  if (isset($z['fluechtig'])) { $bekannt += $z['n']; $summeFluechtig += $z['fluechtig']; $summeLeser += $z['leser']; }   // erst ab 29.12.2026 erfasst
}
function quellenText($qs, $max) { $t = array(); foreach (array_slice($qs, 0, $max, true) as $q => $n) $t[] = $q . ' ' . $n; return implode(', ', $t); }

function titel($p) {
  $f = __DIR__ . '/..' . $p;
  if (!is_file($f)) return $p;
  $h = file_get_contents($f, false, null, 0, 4000);
  if (preg_match('#<title>(.*?)</title>#s', $h, $m)) {
    $t = preg_split('/ [—|·–] /u', trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8')));
    return $t[0];
  }
  return $p;
}

if (isset($_GET['csv'])) {
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="aufrufe-' . ($tage ?: 'alle') . '-tage.csv"');
  echo "\xEF\xBB\xBF" . "Aufrufe;Kurzfassung;Gelesen;Art;Seite;Titel;Quellen\n";
  foreach ($proSeite as $p => $n) echo $n . ';' . (isset($kurzSeite[$p]) ? $kurzSeite[$p] : 0) . ';' . (isset($gelSeite[$p]) ? $gelSeite[$p] : 0) . ';' . (ist_uebersicht($p) ? 'Übersicht' : 'Text') . ';' . $p . ';"' . str_replace('"', '""', titel($p)) . '";"' . (isset($quellenSeite[$p]) ? quellenText($quellenSeite[$p], 50) : '') . "\"\n";
  echo "\nTag;Aufrufe;Kurzfassung;Gelesen\n";
  foreach ($proTag as $t => $n) echo $t . ';' . $n . ';' . (isset($kurzTag[$t]) ? $kurzTag[$t] : 0) . ';' . (isset($gelTag[$t]) ? $gelTag[$t] : 0) . "\n";
  echo "\nTag;Besucher;nur Übersichten;1 Text;2-3 Texte;4-9 Texte;10+ Texte;mit Kurzfassung;mit ganzem Text;Leser;flüchtig\n";
  foreach ($besucher as $t => $z) echo $t . ';' . $z['n'] . ';' . $z['nur_uebersicht'] . ';' . $z['t1'] . ';' . $z['t2_3'] . ';' . $z['t4_9'] . ';' . $z['t10'] . ';' . $z['mit_kurz'] . ';' . $z['mit_gelesen'] . ';' . (isset($z['fluechtig']) ? $z['leser'] . ';' . $z['fluechtig'] : ';') . "\n";
  echo "\nTag;Register geöffnet;Einträge aufgeklappt;Suchseite aufgerufen;Suchen mit Treffern;Suchen ohne Treffer;Zuletzt-Liste geöffnet\n";
  foreach ($hilfen as $t => $z) echo $t . ';' . $z['r'] . ';' . $z['n'] . ';' . $z['seite'] . ';' . $z['s'] . ';' . $z['o'] . ';' . $z['z'] . "\n";
  echo "\nQuelle;Aufrufe\n";
  foreach ($quellen as $q => $n) echo $q . ';' . $n . "\n";
  exit;
}
$max = $proTag ? max($proTag) : 1;
$e = function ($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); };
$link = function ($t) use ($k) { return '?k=' . urlencode($k) . '&t=' . $t; };
?><!DOCTYPE html>
<html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><title>Aufrufe — beyond-decay.org</title>
<style>
body{background:#0d0d0f;color:#e8e6e3;font:15px/1.5 Georgia,serif;margin:0;padding:1.2rem;max-width:1100px}
h1{font-size:1.3rem;margin:0 0 .3rem;color:#c9a962}h2{font-size:1rem;color:#c9a962;margin:1.2rem 0 .4rem}
a{color:#c9a962}.nav a{margin-right:.8rem;font-family:monospace;font-size:.85rem}.nav a.on{text-decoration:none;font-weight:bold}
.spalten{display:grid;grid-template-columns:2fr 1fr;gap:1.5rem}@media(max-width:800px){.spalten{grid-template-columns:1fr}}
table{border-collapse:collapse;width:100%;font-size:.9rem}td{padding:.15rem .4rem;border-bottom:1px solid #222;vertical-align:top}
td.n{text-align:right;font-family:monospace;color:#c9a962;width:4em}.bar{background:#c9a962;height:.7rem;display:inline-block;vertical-align:middle}
.klein{color:#9a9a9a;font-size:.8rem}
</style></head><body>
<h1>Seitenaufrufe beyond-decay.org</h1>
<div class="nav"><?php foreach (array(1 => 'heute', 7 => '7 Tage', 30 => '30 Tage', 90 => '90 Tage', 0 => 'alles') as $t => $l): ?>
<a href="<?= $e($link($t)) ?>" class="<?= $t === $tage ? 'on' : '' ?>"><?= $l ?></a><?php endforeach; ?>
<a href="<?= $e($link($tage) . '&csv=1') ?>">CSV herunterladen</a></div>
<p><strong><?= $summeBesucher ?></strong> Besucher · <strong><?= $summeTexte ?></strong> Aufrufe von Texten · <?= $summeUebers ?> Aufrufe von Übersichtsseiten · <strong><?= $summeKurz ?></strong> Kurzfassungen gelesen · <strong><?= $summeGel ?></strong> Texte zu Ende gelesen
<span class="klein">· ohne eigene Aufrufe und Bots · Zeiten in UTC · Besucher und Kurzfassungen werden seit 21.12.2026 gezählt</span></p>
<?php if ($bekannt > 0): ?><p>Von <strong><?= $bekannt ?></strong> Besuchern<?= $bekannt < $summeBesucher ? ' seit dem 29.12.2026' : '' ?>: <strong><?= $summeLeser ?></strong> haben gelesen · <?= $bekannt - $summeLeser - $summeFluechtig ?> haben sich umgesehen · <?= $summeFluechtig ?> waren nur flüchtig da
<span class="klein">· gelesen = eine Kurzfassung oder einen Text zu Ende gelesen · umgesehen = mehr als ein Aufruf oder Register/Suche benutzt · flüchtig = ein einziger Aufruf, nichts gelesen; darunter sind vermutlich viele Programme, die sich als Browser ausgeben, aber auch Menschen, die gleich wieder gegangen sind</span></p><?php endif; ?>
<h2>Besucher pro Tag</h2>
<p class="klein">Ein Besucher = eine Tageskennung (am nächsten Tag ist derselbe Mensch ein neuer Besucher). Spalten: Besucher · nur Übersichtsseiten · so viele Texte aufgerufen: 1 · 2–3 · 4–9 · 10 und mehr · davon mindestens eine Kurzfassung gelesen · mindestens einen Text zu Ende gelesen · Leser insgesamt · nur flüchtig da (Tage vor dem 29.12.2026: nicht erfasst, –)</p>
<table><tr class="klein"><td>Tag</td><td class="n">Besucher</td><td class="n">nur Übers.</td><td class="n">1</td><td class="n">2–3</td><td class="n">4–9</td><td class="n">10+</td><td class="n">Kurzf.</td><td class="n">ganz</td><td class="n">Leser</td><td class="n">flüchtig</td></tr>
<?php foreach ($besucher as $t => $z): ?>
<tr><td><?= $e($t) ?></td><td class="n"><?= $z['n'] ?></td><td class="n"><?= $z['nur_uebersicht'] ?></td><td class="n"><?= $z['t1'] ?></td><td class="n"><?= $z['t2_3'] ?></td><td class="n"><?= $z['t4_9'] ?></td><td class="n"><?= $z['t10'] ?></td><td class="n"><?= $z['mit_kurz'] ?></td><td class="n"><?= $z['mit_gelesen'] ?></td><td class="n"><?= isset($z['leser']) ? $z['leser'] : '–' ?></td><td class="n"><?= isset($z['fluechtig']) ? $z['fluechtig'] : '–' ?></td></tr>
<?php endforeach; ?>
<?php if (!$besucher): ?><tr><td class="klein" colspan="11">noch keine</td></tr><?php endif; ?></table>
<h2>Register, Suche und Liste</h2>
<p class="klein">Das Register ist keine eigene Seite, sondern ein Feld auf der Hauptseite. „Geöffnet“ zählt höchstens einmal je Aufruf der Hauptseite. Welche Namen und Suchwörter benutzt werden, wird nicht gespeichert. Register und Suchen werden seit 29.12.2026 gezählt, Aufrufe der Suchseite schon länger. „Liste geöffnet“ meint „Zuletzt aufgerufen“; Texte, die von dort angeklickt wurden, tragen die Quelle „von:liste“.</p>
<table><tr class="klein"><td>Tag</td><td class="n">Register geöffnet</td><td class="n">Einträge aufgekl.</td><td class="n">Suchseite</td><td class="n">Suchen mit Treffern</td><td class="n">ohne Treffer</td><td class="n">Liste geöffnet</td></tr>
<?php foreach ($hilfen as $t => $z): ?>
<tr><td><?= $e($t) ?></td><td class="n"><?= $z['r'] ?></td><td class="n"><?= $z['n'] ?></td><td class="n"><?= $z['seite'] ?></td><td class="n"><?= $z['s'] ?></td><td class="n"><?= $z['o'] ?></td><td class="n"><?= $z['z'] ?></td></tr>
<?php endforeach; ?>
<?php if (count($hilfen) > 1): ?><tr><td><strong>zusammen</strong></td><td class="n"><?= $hSumme['r'] ?></td><td class="n"><?= $hSumme['n'] ?></td><td class="n"><?= $hSumme['seite'] ?></td><td class="n"><?= $hSumme['s'] ?></td><td class="n"><?= $hSumme['o'] ?></td><td class="n"><?= $hSumme['z'] ?></td></tr><?php endif; ?>
<?php if (!$hilfen): ?><tr><td class="klein" colspan="7">noch keine</td></tr><?php endif; ?></table>
<div class="spalten"><div>
<h2>Texte</h2><p class="klein">Spalten: Aufrufe · Kurzfassung gelesen (Ende des Kastens sichtbar, mindestens 20 Sekunden) · zu Ende gelesen (drei Viertel der Seite und mindestens 30 Sekunden)</p><table>
<?php foreach (array_slice($texte, 0, 200, true) as $p => $n): ?>
<tr><td class="n"><?= $n ?></td><td class="n" title="Kurzfassung gelesen"><?= isset($kurzSeite[$p]) ? $kurzSeite[$p] : '' ?></td><td class="n" title="zu Ende gelesen"><?= isset($gelSeite[$p]) ? $gelSeite[$p] : '' ?></td><td><a href="<?= $e($p) ?>"><?= $e(titel($p)) ?></a> <span class="klein"><?= $e($p) ?></span><?php if (isset($quellenSeite[$p])): ?><br><span class="klein">über: <?= $e(quellenText($quellenSeite[$p], 4)) ?></span><?php endif; ?></td></tr>
<?php endforeach; ?></table>
<?php if (count($texte) > 200): ?><p class="klein">… vollständige Liste in der CSV-Datei</p><?php endif; ?>
<h2>Übersichtsseiten</h2><table>
<?php foreach ($uebers as $p => $n): ?>
<tr><td class="n"><?= $n ?></td><td><a href="<?= $e($p) ?>"><?= $e(titel($p)) ?></a> <span class="klein"><?= $e($p) ?></span><?php if (isset($quellenSeite[$p])): ?><br><span class="klein">über: <?= $e(quellenText($quellenSeite[$p], 4)) ?></span><?php endif; ?></td></tr>
<?php endforeach; ?></table>
</div><div>
<h2>Pro Tag</h2><table>
<?php foreach (array_reverse($proTag, true) as $t => $n): ?>
<tr><td><?= $e($t) ?></td><td class="n"><?= $n ?></td><td class="n" title="Kurzfassung gelesen"><?= isset($kurzTag[$t]) ? $kurzTag[$t] : '' ?></td><td class="n" title="zu Ende gelesen"><?= isset($gelTag[$t]) ? $gelTag[$t] : '' ?></td><td><span class="bar" style="width:<?= round(80 * $n / $max) ?>px"></span></td></tr>
<?php endforeach; ?></table>
<h2>Woher (ganze Monate)</h2><table>
<?php foreach (array_slice($quellen, 0, 40, true) as $q => $n): ?>
<tr><td><?= $e($q) ?></td><td class="n"><?= $n ?></td></tr>
<?php endforeach; ?>
<?php if (!$quellen): ?><tr><td class="klein">noch keine</td></tr><?php endif; ?></table>
<p class="klein">direkt = ohne erkennbare Herkunft (Lesezeichen, eingetippt, Mail-Programm) · intern = Klick auf einer unserer Seiten · von:… = Kennzeichen im Link (?von=…), z. B. von:newsletter, von:linkedin · sonst die Website, von der jemand kam. Monatsweise gezählt, ab Dezember 2026.</p>
<h2>Herkunft (ganze Monate)</h2><table>
<?php foreach (array_slice($herkunft, 0, 40, true) as $h => $n): ?>
<tr><td><?= $e($h) ?></td><td class="n"><?= $n ?></td></tr>
<?php endforeach; ?>
<?php if (!$herkunft): ?><tr><td class="klein">noch keine</td></tr><?php endif; ?></table>
<p class="klein">Herkunft = Website, von der jemand auf einen Link zu uns geklickt hat (monatsweise gezählt). Direkte Aufrufe und Wechsel innerhalb der Seite fehlen hier.</p>
</div></div></body></html>
