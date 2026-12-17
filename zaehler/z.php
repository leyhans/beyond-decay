<?php
// beyond-decay.org – Seitenzähler. Speichert nur Seite, Tag, Herkunftsdomain bzw. Kennzeichen (?von=)
// und ob die Seite zu Ende gelesen wurde. Keine IP-Adressen, keine Cookies, keine Browserkennung.
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(204); exit; }
$ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
if ($ua === '' || preg_match('/bot|crawl|spider|slurp|headless|lighthouse|preview|python|curl|wget|scrapy|phantom|facebookexternalhit/i', $ua)) { http_response_code(204); exit; }
$p = isset($_POST['p']) ? (string)$_POST['p'] : '';
$r = isset($_POST['r']) ? strtolower((string)$_POST['r']) : '';
$v = isset($_POST['v']) ? strtolower((string)$_POST['v']) : '';
$gelesen = isset($_POST['e']) && $_POST['e'] === '1';
if ($p === '/' ) $p = '/index.html';
if (strlen($p) > 200 || !preg_match('#^/[A-Za-z0-9._/\-]*\.html$#', $p) || strpos($p, '..') !== false) { http_response_code(204); exit; }
if (strlen($r) > 100 || !preg_match('/^[a-z0-9.\-]*$/', $r)) $r = '';
if (!preg_match('/^[a-z0-9_\-]{0,30}$/', $v)) $v = '';
if (!is_file(__DIR__ . '/..' . $p)) { http_response_code(204); exit; }
// Quelle: Kennzeichen vor Herkunftsdomain; "intern" = Klick innerhalb der Seite; "direkt" = ohne erkennbare Herkunft
if ($v !== '') $q = 'von:' . $v; elseif ($r === 'intern') $q = 'intern'; elseif ($r !== '') $q = $r; else $q = 'direkt';
$tag = gmdate('Y-m-d');
$datei = __DIR__ . '/daten/' . gmdate('Y-m') . '.json';
$fh = fopen($datei, 'c+');
if ($fh && flock($fh, LOCK_EX)) {
  $inhalt = stream_get_contents($fh);
  $d = $inhalt ? json_decode($inhalt, true) : null;
  if (!is_array($d)) $d = array();
  foreach (array('tage', 'herkunft', 'gelesen', 'quellen') as $schl) if (!isset($d[$schl]) || !is_array($d[$schl])) $d[$schl] = array();
  if ($gelesen) {
    if (!isset($d['gelesen'][$tag][$p])) $d['gelesen'][$tag][$p] = 0;
    $d['gelesen'][$tag][$p]++;
  } else {
    if (!isset($d['tage'][$tag][$p])) $d['tage'][$tag][$p] = 0;
    $d['tage'][$tag][$p]++;
    // Herkunft (wie bisher, monatsweise): nur echte Herkunft von außen und Kennzeichen
    if ($q !== 'intern' && $q !== 'direkt') { if (!isset($d['herkunft'][$q])) $d['herkunft'][$q] = 0; $d['herkunft'][$q]++; }
    // Quellen je Seite (monatsweise), einschließlich intern und direkt
    if (!isset($d['quellen'][$p][$q])) $d['quellen'][$p][$q] = 0;
    $d['quellen'][$p][$q]++;
  }
  ftruncate($fh, 0); rewind($fh);
  fwrite($fh, json_encode($d, JSON_UNESCAPED_SLASHES));
  fflush($fh); flock($fh, LOCK_UN);
}
if ($fh) fclose($fh);
http_response_code(204);
