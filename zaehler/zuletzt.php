<?php
// beyond-decay.org – Liste „Zuletzt aufgerufen“ für die Hauptseite (öffentlich, ohne Zahlen).
// Gestern zuerst; ergibt das weniger als 10 Texte, kommen die Tage davor hinzu (höchstens 14 Tage, höchstens 20 Texte).
// Nur Texte, die in „Alle Essays“ stehen. Aufrufe aus dieser Liste (?von=liste) zählen dafür nicht mit. Läuft mit PHP 7.4.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$l = (isset($_GET['l']) && $_GET['l'] === 'en') ? 'en' : 'de';
$o = $l === 'en' ? 'de' : 'en';
$dir = __DIR__ . '/daten';
$wurzel = dirname(__DIR__);
$heute = gmdate('Y-m-d');
$zwischen = $dir . '/zuletzt-' . $l . '.txt';                 // .txt, damit z.php und auswertung.php sie nicht als Monatsdatei lesen
if (is_file($zwischen) && time() - filemtime($zwischen) < 900) {
  $c = explode("\n", (string)file_get_contents($zwischen), 2);
  if (count($c) === 2 && $c[0] === $heute) { echo $c[1]; exit; }
}

function texte($datei) {                                      // href => array(Titel, Kurzbeschreibung)
  $aus = array();
  $t = is_file($datei) ? file_get_contents($datei) : '';
  foreach (explode('<li class="e"', $t) as $i => $x) {
    if ($i === 0 || !preg_match('#<a class="t" href="([^"]+)"[^>]*>(.*?)</a>#s', $x, $m)) continue;
    $k = preg_match('#<p class="k">(.*?)</p>#s', $x, $n) ? $n[1] : '';
    $rein = function ($s) { return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8'))); };
    $aus[html_entity_decode($m[1], ENT_QUOTES, 'UTF-8')] = array($rein($m[2]), $rein($k));
  }
  return $aus;
}
$T = array('de' => texte($wurzel . '/alle-essays.html'), 'en' => texte($wurzel . '/alle-essays_en.html'));

$liste = array(); $schon = array(); $monate = array();
for ($i = 1; $i <= 14 && count($liste) < 10; $i++) {
  $tag = gmdate('Y-m-d', time() - $i * 86400);
  $mon = substr($tag, 0, 7);
  if (!isset($monate[$mon])) {
    $f = $dir . '/' . $mon . '.json';
    $d = is_file($f) ? json_decode(file_get_contents($f), true) : null;
    $monate[$mon] = is_array($d) ? $d : array();
  }
  $d = $monate[$mon];
  if (!isset($d['tage'][$tag]) || !is_array($d['tage'][$tag])) continue;
  $tagesliste = array();
  foreach ($d['tage'][$tag] as $p => $n) {
    if ($n - (isset($d['liste'][$tag][$p]) ? $d['liste'][$tag][$p] : 0) <= 0) continue;   // nur aus der Liste selbst aufgerufen
    $h = ltrim($p, '/'); $spr = $l;
    if (!isset($T[$l][$h])) {
      if (!isset($T[$o][$h])) continue;                       // Übersicht, unverlinkt oder Klartext-Seite
      $spr = $o;
      $kopf = is_file($wurzel . '/' . $h) ? (string)file_get_contents($wurzel . '/' . $h, false, null, 0, 12000) : '';
      if (preg_match('#<link[^>]*hreflang="' . $l . '"[^>]*href="https://beyond-decay\.org/([^"]+)"#', $kopf, $m) && isset($T[$l][$m[1]])) { $h = $m[1]; $spr = $l; }
    }
    if (isset($schon[$h])) continue;
    $schon[$h] = true;
    $tagesliste[] = array('h' => $h, 't' => $T[$spr][$h][0], 'k' => $T[$spr][$h][1], 's' => $spr, 'd' => $tag);
  }
  // Auswahl ohne Rangfolge: gemischt nach Prüfsumme (den Tag über gleich), nicht nach Häufigkeit
  usort($tagesliste, function ($a, $b) { return strcmp(md5($a['d'] . $a['h']), md5($b['d'] . $b['h'])); });
  $liste = array_merge($liste, array_slice($tagesliste, 0, 20 - count($liste)));
}
$j = json_encode(array('gestern' => gmdate('Y-m-d', time() - 86400), 'texte' => $liste), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
@file_put_contents($zwischen, $heute . "\n" . $j, LOCK_EX);
echo $j;
