<?php
// Password awal. Setelah login, ganti lewat form "Ganti password" di dashboard.
const PASSWORD_AWAL = 'Dani123';
const PW_FILE = __DIR__.'/pw.php';
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>!empty($_SERVER['HTTPS'])]);
session_start();
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function pw_hash(){ $h = trim(substr(@file_get_contents(PW_FILE) ?: '', 15)); return $h !== '' ? $h : null; }
function pw_cek($pw){ $h = pw_hash(); return $h ? password_verify($pw, $h) : hash_equals(PASSWORD_AWAL, $pw); }
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
$fields = ['wa'=>'Nomor WhatsApp (62…)','nama'=>'Nama di tombol chat','judul'=>'Judul utama','sub'=>'Teks pembuka','harga1'=>'Harga Mulai','harga2'=>'Harga Usaha','harga3'=>'Harga Khusus'];
for ($i=1;$i<=3;$i++) $fields += ["nama$i"=>"Ulasan $i: nama","bid$i"=>"Ulasan $i: bidang","isi$i"=>"Ulasan $i: isi"];
for ($i=1;$i<=6;$i++) $fields += ["web$i"=>"Karya $i: nama website","url$i"=>"Karya $i: link (https://…)"];
for ($i=1;$i<=6;$i++) $fields += ["tn$i"=>"Template $i: nama","tu$i"=>"Template $i: link contoh website"];
$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
  if (isset($_POST['login'])) {
    if (pw_cek((string)($_POST['pw'] ?? ''))) { session_regenerate_id(true); $_SESSION['ok']=true; }
    else { sleep(3); $msg = 'Password salah.'; }
  } elseif (isset($_POST['logout'])) { session_destroy(); header('Location: admin.php'); exit; }
  elseif (!empty($_SESSION['ok']) && isset($_POST['gantipw'])) {
    $lama = (string)($_POST['pw_lama'] ?? ''); $baru = (string)($_POST['pw_baru'] ?? '');
    if (!pw_cek($lama)) $msg = 'Password lama salah.';
    elseif (strlen($baru) < 8) $msg = 'Password baru minimal 8 karakter.';
    else $msg = file_put_contents(PW_FILE, "<?php exit; ?>\n".password_hash($baru, PASSWORD_DEFAULT), LOCK_EX) === false ? 'Gagal menyimpan password. Cek izin folder.' : 'Password diganti.';
  }
  elseif (!empty($_SESSION['ok']) && isset($_POST['d']) && is_array($_POST['d'])) {
    $baru = [];
    foreach ($fields as $k=>$_) $baru[$k] = trim(mb_substr((string)($_POST['d'][$k] ?? ''), 0, 500));
    $baru['wa'] = preg_replace('/\D/', '', $baru['wa']);
    if (str_starts_with($baru['wa'], '0')) $baru['wa'] = '62'.substr($baru['wa'], 1);
    $ok = file_put_contents(__DIR__.'/data.json', json_encode($baru), LOCK_EX);
    $msg = $ok === false ? 'Gagal menyimpan. Cek izin folder.' : 'Tersimpan.';
  }
}
$d = json_decode(@file_get_contents(__DIR__.'/data.json') ?: '{}', true) ?: [];
$s = json_decode(substr(@file_get_contents(__DIR__.'/stats.php') ?: '', 15), true) ?: [];
?><!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Admin Tampilin</title>
<style>body{font:16px system-ui;background:#03140f;color:#fff;max-width:640px;margin:auto;padding:20px}input,button{font:inherit;width:100%;box-sizing:border-box;padding:12px;border-radius:12px;border:0;margin:4px 0 12px}button{background:#34d399;color:#032017;font-weight:700;cursor:pointer}.out{background:#ffffff20;color:#fff}table{width:100%;text-align:left;margin-bottom:24px}meter{width:100%}.msg{background:#34d39933;padding:10px 14px;border-radius:12px}</style>
<h1>Admin Tampilin</h1><?php if ($msg): ?><p class="msg"><?=e($msg)?></p><?php endif ?>
<?php if (empty($_SESSION['ok'])): ?>
<form method="post"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
<input type="password" name="pw" placeholder="Password" required autofocus><button name="login">Masuk</button></form>
<?php else: ?>
<h2>Trafik 14 hari</h2><table><tr><th>Tanggal<th>Kunjungan<th>Klik chat<th>
<?php $last = array_slice($s,-14,null,true); $max = max([1, ...array_values(array_map(fn($x)=>$x['view']??0,$last))]);
foreach (array_reverse($last,true) as $tgl=>$x): ?><tr><td><?=e($tgl)?><td><?=(int)($x['view']??0)?><td><?=(int)($x['chat']??0)?><td><meter max="<?=$max?>" value="<?=(int)($x['view']??0)?>"></meter><?php endforeach ?>
</table>
<form method="post"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
<h2>Edit isi</h2><p>Kolom kosong memakai teks bawaan.</p>
<?php foreach ($fields as $k=>$label): ?><label><?=e($label)?><input name="d[<?=$k?>]" value="<?=e($d[$k]??'')?>"<?= $k==='wa' ? ' inputmode="tel" placeholder="6289654619822"' : '' ?>></label><?php endforeach ?>
<button>Simpan</button></form>
<form method="post"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
<h2>Ganti password</h2>
<input type="password" name="pw_lama" placeholder="Password lama" required>
<input type="password" name="pw_baru" placeholder="Password baru (min. 8 karakter)" required minlength="8">
<button name="gantipw">Ganti password</button></form>
<form method="post"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><button name="logout" class="out">Keluar</button></form>
<?php endif ?>
