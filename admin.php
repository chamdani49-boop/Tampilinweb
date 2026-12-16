<?php
// WAJIB GANTI: minimal 12 karakter
const PASSWORD = 'GANTI-PASSWORD-INI';
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>!empty($_SERVER['HTTPS'])]);
session_start();
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
  if (isset($_POST['login'])) {
    if (PASSWORD !== 'GANTI-PASSWORD-INI' && hash_equals(PASSWORD, (string)$_POST['pw'])) { session_regenerate_id(true); $_SESSION['ok']=true; }
    else { sleep(3); $msg = PASSWORD==='GANTI-PASSWORD-INI' ? 'Ganti dulu PASSWORD di admin.php.' : 'Password salah.'; }
  } elseif (isset($_POST['logout'])) { session_destroy(); header('Location: admin.php'); exit; }
  elseif (!empty($_SESSION['ok']) && isset($_POST['d'])) {
    $ok = file_put_contents(__DIR__.'/data.json', json_encode($_POST['d']), LOCK_EX);
    $msg = $ok === false ? 'Gagal menyimpan. Cek izin folder.' : 'Tersimpan.';
  }
}
$d = json_decode(@file_get_contents(__DIR__.'/data.json') ?: '{}', true) ?: [];
$s = json_decode(substr(@file_get_contents(__DIR__.'/stats.php') ?: '', 15), true) ?: [];
$fields = ['wa'=>'Nomor WhatsApp (62…)','judul'=>'Judul utama','sub'=>'Teks pembuka','harga1'=>'Harga Mulai','harga2'=>'Harga Usaha','harga3'=>'Harga Khusus'];
for ($i=1;$i<=3;$i++) $fields += ["nama$i"=>"Ulasan $i: nama","bid$i"=>"Ulasan $i: bidang","isi$i"=>"Ulasan $i: isi"];
?><!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Admin Tampilin</title>
<style>body{font:16px system-ui;background:#03140f;color:#fff;max-width:640px;margin:auto;padding:20px}input,button{font:inherit;width:100%;box-sizing:border-box;padding:12px;border-radius:12px;border:0;margin:4px 0 12px}button{background:#34d399;color:#032017;font-weight:700}table{width:100%;text-align:left;margin-bottom:24px}meter{width:100%}</style>
<h1>Admin Tampilin</h1><p><?=e($msg)?></p>
<form method="post"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
<?php if (empty($_SESSION['ok'])): ?>
<input type="password" name="pw" placeholder="Password" required><button name="login">Masuk</button>
<?php else: ?>
<h2>Trafik 14 hari</h2><table><tr><th>Tanggal<th>Kunjungan<th>Klik chat<th>
<?php $last = array_slice($s,-14,null,true); $max = max([1, ...array_values(array_map(fn($x)=>$x['view']??0,$last))]);
foreach (array_reverse($last,true) as $tgl=>$x): ?><tr><td><?=e($tgl)?><td><?=(int)($x['view']??0)?><td><?=(int)($x['chat']??0)?><td><meter max="<?=$max?>" value="<?=(int)($x['view']??0)?>"></meter><?php endforeach ?>
</table><h2>Edit isi</h2><p>Kolom kosong memakai teks bawaan.</p>
<?php foreach ($fields as $k=>$label): ?><label><?=e($label)?><input name="d[<?=$k?>]" value="<?=e($d[$k]??'')?>"></label><?php endforeach ?>
<button>Simpan</button><button name="logout">Keluar</button>
<?php endif ?></form>
