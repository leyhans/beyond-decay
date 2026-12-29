<?php
// beyond-decay.org – gemeinsame Hilfsfunktionen für z.php und auswertung.php
if (basename($_SERVER['SCRIPT_FILENAME']) === 'uebersicht.php') { http_response_code(404); exit; }

// Übersichts- und Wegweiserseiten: dienen zum Weiterklicken, nicht zum Lesen
function ist_uebersicht($p) {
  return (bool)preg_match('#^/(index|index-en|home|home-neu|alle-essays(_en)?|beyond-decay-themen|themenpakete(_en)?|reihen(_en)?|maschinenraum_(de|en)|suche_(de|en)|impressum|zuschriften_(de|en)|uebersicht-[a-z]+|overview-[a-z]+|[a-z0-9\-]*-wegweiser(_en)?|Wegweiser_beyond-decay)\.html$#', $p);
}

// Tageskennungen eines Tages zu reinen Zahlen zusammenfassen
function besucher_zusammenfassen($b) {
  $z = array('n' => 0, 'nur_uebersicht' => 0, 't1' => 0, 't2_3' => 0, 't4_9' => 0, 't10' => 0, 'mit_kurz' => 0, 'mit_gelesen' => 0, 'fluechtig' => 0, 'leser' => 0);
  if (!is_array($b)) return $z;
  foreach ($b as $x) {
    $z['n']++;
    $a = isset($x['a']) ? $x['a'] : 0;
    if ($a == 0) $z['nur_uebersicht']++; elseif ($a == 1) $z['t1']++; elseif ($a <= 3) $z['t2_3']++; elseif ($a <= 9) $z['t4_9']++; else $z['t10']++;
    if (!empty($x['k'])) $z['mit_kurz']++;
    if (!empty($x['g'])) $z['mit_gelesen']++;
    // Leser: Kurzfassung oder Text gelesen; flüchtig: höchstens ein Aufruf, nichts gelesen, weder Register noch Suche benutzt
    if (!empty($x['k']) || !empty($x['g'])) $z['leser']++;
    elseif ($a + (isset($x['u']) ? $x['u'] : 0) <= 1 && empty($x['h'])) $z['fluechtig']++;
  }
  return $z;
}
