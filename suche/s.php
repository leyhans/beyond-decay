<?php
// beyond-decay.org – Volltextsuche über suche/daten/index.tsv. Suchbegriffe werden nicht gespeichert.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
mb_internal_encoding('UTF-8');
$q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$l = isset($_GET['l']) ? (string)$_GET['l'] : '';
if (!in_array($l, array('de', 'en'), true)) $l = '';
if (mb_strlen($q) < 2 || mb_strlen($q) > 120) { echo json_encode(array('treffer' => array(), 'anzahl' => 0)); exit; }
// Begriffe: "Phrasen in Anführungszeichen" bleiben zusammen, sonst nach Leerzeichen getrennt; alle müssen vorkommen
preg_match_all('/"([^"]+)"|(\S+)/u', mb_strtolower($q), $m, PREG_SET_ORDER);
$begriffe = array();
foreach ($m as $x) { $b = isset($x[2]) && $x[2] !== '' ? $x[2] : $x[1]; $b = trim($b, " \t\"'.,;:!?()"); if (mb_strlen($b) >= 2) $begriffe[] = $b; }
$begriffe = array_slice(array_unique($begriffe), 0, 8);
if (!$begriffe) { echo json_encode(array('treffer' => array(), 'anzahl' => 0)); exit; }
$fh = fopen(__DIR__ . '/daten/index.tsv', 'r');
if (!$fh) { http_response_code(500); echo json_encode(array('fehler' => 'Index fehlt')); exit; }
$treffer = array();
while (($zeile = fgets($fh)) !== false) {
  $teile = explode("\t", rtrim($zeile, "\n"), 4);
  if (count($teile) < 4) continue;
  list($url, $sprache, $titel, $text) = $teile;
  if ($l !== '' && $sprache !== $l) continue;
  $tl = mb_strtolower($titel); $xl = mb_strtolower($text);
  $punkte = 0; $erste = -1; $ok = true;
  foreach ($begriffe as $b) {
    $imTitel = mb_strpos($tl, $b) !== false;
    $pos = mb_strpos($xl, $b, min(300, max(0, mb_strlen($xl) - 1)));
    if ($pos === false) $pos = mb_strpos($xl, $b);
    if (!$imTitel && $pos === false) { $ok = false; break; }
    if ($imTitel) $punkte += 20;
    if ($pos !== false) { $punkte += min(substr_count($xl, $b), 40); if ($erste < 0 || $pos < $erste) $erste = $pos; }
  }
  if (!$ok) continue;
  $auszug = '';
  if ($erste >= 0) {
    $start = max(0, $erste - 90);
    $auszug = ($start > 0 ? '… ' : '') . trim(mb_substr($text, $start, 240)) . ' …';
  } else {
    $auszug = trim(mb_substr($text, 0, 200)) . ' …';
  }
  $treffer[] = array('u' => $url, 'l' => $sprache, 't' => $titel, 'a' => $auszug, 'p' => $punkte);
}
fclose($fh);
usort($treffer, function ($a, $b) { return $b['p'] - $a['p']; });
$anzahl = count($treffer);
$treffer = array_slice($treffer, 0, 60);
foreach ($treffer as &$t) unset($t['p']);
echo json_encode(array('treffer' => $treffer, 'anzahl' => $anzahl, 'begriffe' => $begriffe), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
