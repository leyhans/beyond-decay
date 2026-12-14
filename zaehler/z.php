<?php
// beyond-decay.org – Seitenzähler. Speichert nur Seite, Tag und Herkunftsdomain.
// Keine IP-Adressen, keine Cookies, keine Browserkennung.
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(204); exit; }
$ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
if ($ua === '' || preg_match('/bot|crawl|spider|slurp|headless|lighthouse|preview|python|curl|wget|scrapy|phantom|facebookexternalhit/i', $ua)) { http_response_code(204); exit; }
$p = isset($_POST['p']) ? (string)$_POST['p'] : '';
$r = isset($_POST['r']) ? strtolower((string)$_POST['r']) : '';
if ($p === '/' ) $p = '/index.html';
if (strlen($p) > 200 || !preg_match('#^/[A-Za-z0-9._/\-]*\.html$#', $p) || strpos($p, '..') !== false) { http_response_code(204); exit; }
if (strlen($r) > 100 || !preg_match('/^[a-z0-9.\-]*$/', $r)) $r = '';
if (!is_file(__DIR__ . '/..' . $p)) { http_response_code(204); exit; }
$tag = gmdate('Y-m-d');
$datei = __DIR__ . '/daten/' . gmdate('Y-m') . '.json';
$fh = fopen($datei, 'c+');
if ($fh && flock($fh, LOCK_EX)) {
  $inhalt = stream_get_contents($fh);
  $d = $inhalt ? json_decode($inhalt, true) : null;
  if (!is_array($d)) $d = array('tage' => array(), 'herkunft' => array());
  if (!isset($d['tage'][$tag][$p])) $d['tage'][$tag][$p] = 0;
  $d['tage'][$tag][$p]++;
  if ($r !== '') { if (!isset($d['herkunft'][$r])) $d['herkunft'][$r] = 0; $d['herkunft'][$r]++; }
  ftruncate($fh, 0); rewind($fh);
  fwrite($fh, json_encode($d, JSON_UNESCAPED_SLASHES));
  fflush($fh); flock($fh, LOCK_UN);
}
if ($fh) fclose($fh);
http_response_code(204);
