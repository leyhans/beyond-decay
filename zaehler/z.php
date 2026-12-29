<?php
// beyond-decay.org – Seitenzähler.
// Gespeichert werden Seite, Tag, Herkunftsdomain bzw. Kennzeichen (?von=), ob die Kurzfassung bzw. die Seite
// zu Ende gelesen wurde, wie oft das Register geöffnet und gesucht wurde (ohne Namen und Suchbegriffe), und eine Tageskennung. Die Tageskennung ist eine Prüfsumme aus IP-Adresse, Browserkennung
// und einem Zufallswert, der jeden Tag neu erzeugt und danach gelöscht wird. IP-Adresse und Browserkennung selbst
// werden nie gespeichert. Am Folgetag werden die Tageskennungen zu reinen Zahlen zusammengefasst und gelöscht.
// Keine Cookies. Läuft mit PHP 7.4.
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(204); exit; }
$ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
if ($ua === '' || preg_match('/bot|crawl|spider|slurp|headless|lighthouse|preview|python|curl|wget|scrapy|phantom|facebookexternalhit/i', $ua)) { http_response_code(204); exit; }
$p = isset($_POST['p']) ? (string)$_POST['p'] : '';
$r = isset($_POST['r']) ? strtolower((string)$_POST['r']) : '';
$v = isset($_POST['v']) ? strtolower((string)$_POST['v']) : '';
$ereignis = isset($_POST['e']) ? (string)$_POST['e'] : '';      // '' = Aufruf, '1' = zu Ende gelesen, 'k' = Kurzfassung gelesen,
// 'r' = Register geöffnet, 'n' = Registereintrag aufgeklappt, 's' = Suche mit Treffern, 'o' = Suche ohne Treffer, 'z' = Liste „Zuletzt aufgerufen“ geöffnet
if (!in_array($ereignis, array('', '1', 'k', 'r', 'n', 's', 'o', 'z'), true)) { http_response_code(204); exit; }
if ($p === '/' ) $p = '/index.html';
if (($ereignis === 'r' || $ereignis === 'n' || $ereignis === 'z') && !preg_match('#^/index(-en)?\.html$#', $p)) { http_response_code(204); exit; }
if (($ereignis === 's' || $ereignis === 'o') && !preg_match('#^/suche_(de|en)\.html$#', $p)) { http_response_code(204); exit; }
if (strlen($p) > 200 || !preg_match('#^/[A-Za-z0-9._/\-]*\.html$#', $p) || strpos($p, '..') !== false) { http_response_code(204); exit; }
if (strlen($r) > 100 || !preg_match('/^[a-z0-9.\-]*$/', $r)) $r = '';
if (!preg_match('/^[a-z0-9_\-]{0,30}$/', $v)) $v = '';
if (!is_file(__DIR__ . '/..' . $p)) { http_response_code(204); exit; }
// Quelle: Kennzeichen vor Herkunftsdomain; "intern" = Klick innerhalb der Seite; "direkt" = ohne erkennbare Herkunft
if ($v !== '') $q = 'von:' . $v; elseif ($r === 'intern') $q = 'intern'; elseif ($r !== '') $q = $r; else $q = 'direkt';

require __DIR__ . '/uebersicht.php';

$tag = gmdate('Y-m-d');
$dir = __DIR__ . '/daten';
$sperre = fopen($dir . '/.sperre', 'c');
if (!$sperre || !flock($sperre, LOCK_EX)) { http_response_code(204); exit; }

// --- Tageskennung -------------------------------------------------------------
$salzdatei = $dir . '/salz.txt';
$salz = is_file($salzdatei) ? trim(file_get_contents($salzdatei)) : '';
if (substr($salz, 0, 10) !== $tag) {                       // neuer Tag: neuer Zufallswert, der alte ist damit weg
  $salz = $tag . ':' . bin2hex(random_bytes(16));
  file_put_contents($salzdatei, $salz);
}
$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
$kennung = substr(hash('sha256', $salz . '|' . $ip . '|' . $ua), 0, 16);
unset($ip);

// --- Monatsdatei ----------------------------------------------------------------
$datei = $dir . '/' . gmdate('Y-m') . '.json';
$d = is_file($datei) ? json_decode(file_get_contents($datei), true) : null;
if (!is_array($d)) $d = array();
foreach (array('tage', 'herkunft', 'gelesen', 'kurz', 'quellen', 'besucher', 'hilfen', 'liste') as $schl) if (!isset($d[$schl]) || !is_array($d[$schl])) $d[$schl] = array();

// --- Tageskennungen früherer Tage zu Zahlen zusammenfassen und löschen -----------
foreach (glob($dir . '/besucher-*.json') as $bf) {
  $btag = substr(basename($bf, '.json'), 9);
  if ($btag >= $tag) continue;
  $z = besucher_zusammenfassen(json_decode(file_get_contents($bf), true));
  $mdatei = $dir . '/' . substr($btag, 0, 7) . '.json';
  if ($mdatei === $datei) {
    $d['besucher'][$btag] = $z;
  } else {
    $m = is_file($mdatei) ? json_decode(file_get_contents($mdatei), true) : array();
    if (!is_array($m)) $m = array();
    if (!isset($m['besucher']) || !is_array($m['besucher'])) $m['besucher'] = array();
    $m['besucher'][$btag] = $z;
    file_put_contents($mdatei, json_encode($m, JSON_UNESCAPED_SLASHES), LOCK_EX);
  }
  unlink($bf);
}

// --- Ereignis zählen ------------------------------------------------------------
if ($ereignis === '1') {
  if (!isset($d['gelesen'][$tag][$p])) $d['gelesen'][$tag][$p] = 0;
  $d['gelesen'][$tag][$p]++;
} elseif ($ereignis === 'k') {
  if (!isset($d['kurz'][$tag][$p])) $d['kurz'][$tag][$p] = 0;
  $d['kurz'][$tag][$p]++;
} elseif ($ereignis !== '') {                              // Register und Suche, je Tag und Seite (deutsch/englisch)
  if (!isset($d['hilfen'][$tag][$p][$ereignis])) $d['hilfen'][$tag][$p][$ereignis] = 0;
  $d['hilfen'][$tag][$p][$ereignis]++;
} else {
  if (!isset($d['tage'][$tag][$p])) $d['tage'][$tag][$p] = 0;
  $d['tage'][$tag][$p]++;
  if ($v === 'liste') {                                      // aus „Zuletzt aufgerufen“ angeklickt: getrennt mitzählen, damit die Liste sich nicht selbst füttert
    if (!isset($d['liste'][$tag][$p])) $d['liste'][$tag][$p] = 0;
    $d['liste'][$tag][$p]++;
  }
  if ($q !== 'intern' && $q !== 'direkt') { if (!isset($d['herkunft'][$q])) $d['herkunft'][$q] = 0; $d['herkunft'][$q]++; }
  if (!isset($d['quellen'][$p][$q])) $d['quellen'][$p][$q] = 0;
  $d['quellen'][$p][$q]++;
}
file_put_contents($datei, json_encode($d, JSON_UNESCAPED_SLASHES), LOCK_EX);

// --- Besucher des heutigen Tages -----------------------------------------------
$bdatei = $dir . '/besucher-' . $tag . '.json';
$b = is_file($bdatei) ? json_decode(file_get_contents($bdatei), true) : array();
if (!is_array($b)) $b = array();
if (!isset($b[$kennung])) $b[$kennung] = array('a' => 0, 'u' => 0, 'k' => 0, 'g' => 0);
if ($ereignis === '1') $b[$kennung]['g']++;
elseif ($ereignis === 'k') $b[$kennung]['k']++;
elseif ($ereignis !== '') $b[$kennung]['h'] = 1;           // Register oder Suche benutzt
elseif (ist_uebersicht($p)) $b[$kennung]['u']++;
else $b[$kennung]['a']++;
file_put_contents($bdatei, json_encode($b), LOCK_EX);

flock($sperre, LOCK_UN); fclose($sperre);
http_response_code(204);
