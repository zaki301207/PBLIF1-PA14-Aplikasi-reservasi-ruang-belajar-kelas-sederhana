<?php
require_once 'koneksi.php';
require_login();

$tgl     = $_GET['tgl'] ?? date('Y-m-d');
$mulai   = $_GET['mulai'] ?? '08:00';
$selesai = $_GET['selesai'] ?? '10:00';

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) $tgl = date('Y-m-d');
if (!preg_match('/^\d{2}:\d{2}$/', $mulai)) $mulai = '08:00';
if (!preg_match('/^\d{2}:\d{2}$/', $selesai)) $selesai = '10:00';

if ($mulai >= $selesai) {
    set_flash('Jam mulai harus sebelum jam selesai.', false);
    $mulai = '08:00';
    $selesai = '10:00';
}

$rooms = [];
$resRooms = mysqli_query($conn, 'SELECT * FROM rooms ORDER BY id ASC');
while ($r = mysqli_fetch_assoc($resRooms)) {
    $rooms[] = $r;
}

$stmtBusy = mysqli_prepare(
    $conn,
    "SELECT 1 FROM reservations
     WHERE ruang_id = ? AND tanggal = ? AND status != 'Ditolak' AND mulai < ? AND ? < selesai
     LIMIT 1"
);

$page = 'dashboard';
$page_title = 'Dashboard - Aplikasi Reservasi Ruang Belajar Kelas';
require '_layout_top.php';
?>
<h1>Dashboard</h1>
<form class="row" method="get" action="dashboard.php">
  <input type="date" name="tgl" value="<?= e($tgl) ?>" aria-label="Tanggal" required>
  <input type="time" name="mulai" value="<?= e($mulai) ?>" aria-label="Jam mulai" required>
  <input type="time" name="selesai" value="<?= e($selesai) ?>" aria-label="Jam selesai" required>
  <button class="box" type="submit">Cek</button>
</form>
<p class="note">Status ruang untuk <?= e(fmt_tgl($tgl)) ?>, pukul <?= e($mulai) ?> sampai <?= e($selesai) ?>.</p>

<div class="cards">
<?php foreach ($rooms as $r):
    $isBusy = false;
    if ($r['aktif']) {
        $mTime = $mulai . ':00';
        $sTime = $selesai . ':00';
        mysqli_stmt_bind_param($stmtBusy, 'isss', $r['id'], $tgl, $sTime, $mTime);
        mysqli_stmt_execute($stmtBusy);
        mysqli_stmt_store_result($stmtBusy);
        $isBusy = mysqli_stmt_num_rows($stmtBusy) > 0;
    }

    if (!$r['aktif']) {
        $st = 'Nonaktif';
        $cl = ' off';
        $bd = 'off';
    } elseif ($isBusy) {
        $st = 'Terpakai';
        $cl = ' bad';
        $bd = 'bad';
    } else {
        $st = 'Tersedia';
        $cl = '';
        $bd = 'ok';
    }
    $imgSrc = room_img($r);
    $searchKey = strtolower($r['nama'] . ' ' . $r['lokasi'] . ' ' . $st);
    $resUrl = 'reservasi.php?' . http_build_query([
        'ruang'   => $r['id'],
        'tanggal' => $tgl,
        'mulai'   => $mulai,
        'selesai' => $selesai,
    ]);
?>
  <div class="card<?= $cl ?>" data-s="<?= e($searchKey) ?>">
    <img class="photo" src="<?= e($imgSrc) ?>" alt="Foto <?= e($r['nama']) ?>" title="Klik untuk memperbesar"
         onclick="zoomImg(this.src, '<?= e($r['nama'] . ' - ' . $r['lokasi']) ?>')">
    <b><?= e($r['nama']) ?></b>
    <p>Lokasi : <?= e($r['lokasi']) ?></p>
    <p>Kapasitas : <?= (int)$r['kapasitas'] ?> orang</p>
    <p>Status : <span class="bd <?= $bd ?>"><?= $st ?></span></p>
    <?php if ($st === 'Tersedia'): ?>
      <a class="box btn ok" style="text-decoration:none" href="<?= e($resUrl) ?>">Reservasi</a>
    <?php else: ?>
      <button class="box btn dis" type="button" disabled><?= $st === 'Terpakai' ? 'Sudah Terpakai' : 'Tidak Aktif' ?></button>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</div>
<?php
mysqli_stmt_close($stmtBusy);
require '_layout_bottom.php';
