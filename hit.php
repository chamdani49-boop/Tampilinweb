<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;
$t = ($_GET['t'] ?? '') === 'chat' ? 'chat' : 'view';
$f = fopen(__DIR__.'/stats.php', 'c+');
if (!$f || !flock($f, LOCK_EX)) exit;
$d = json_decode(substr(stream_get_contents($f), 15), true) ?: [];
date_default_timezone_set('Asia/Jakarta');
$h = date('Y-m-d');
$d[$h][$t] = ($d[$h][$t] ?? 0) + 1;
$d = array_slice($d, -90, null, true);
ftruncate($f, 0); rewind($f);
fwrite($f, "<?php exit; ?>\n" . json_encode($d));
fclose($f);
