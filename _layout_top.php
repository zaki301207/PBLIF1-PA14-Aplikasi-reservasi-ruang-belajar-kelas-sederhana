<?php
// Dipanggil setelah require_login() dan set $page ('dashboard' | 'master' | 'reservasi' | 'laporan') and $page_title
$me = $_SESSION['user'];
$ad = is_admin();
$flash = get_flash();
$menu = [
    ['dashboard', 'Dashboard', 'dashboard.php'],
];
if ($ad) {
    $menu[] = ['master', 'Data Master', 'master.php'];
}
$menu[] = ['reservasi', 'Reservasi', 'reservasi.php'];
if ($ad) {
    $menu[] = ['laporan', 'Laporan', 'laporan.php'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($page_title ?? 'Aplikasi Reservasi Ruang Belajar Kelas') ?></title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header class="top">
  <div class="box logo">RESERVASI RUANG BELAJAR KELAS</div>
  <button class="box" type="button" onclick="confirmLogout()" title="Keluar dari aplikasi"><?= e($me['nama']) ?> (Keluar)</button>
</header>
<div class="wrap">
  <nav>
    <b>MENU</b>
    <?php foreach ($menu as $m): ?>
      <a class="box <?= ($page ?? '') === $m[0] ? 'on' : '' ?>" style="text-decoration:none" href="<?= $m[2] ?>"><?= $m[1] ?></a>
    <?php endforeach; ?>
  </nav>
  <main>
    <div class="sbar noprint">
      <input id="q" class="search" type="search" placeholder="Pencarian" aria-label="Pencarian">
    </div>
    <?php if ($flash): ?>
      <div id="toast" aria-live="polite">
        <div class="t<?= $flash['ok'] ? '' : ' bad' ?>"><?= e($flash['msg']) ?></div>
      </div>
    <?php endif; ?>
