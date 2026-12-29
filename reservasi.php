<?php
require_once 'koneksi.php';
require_login();

$me = $_SESSION['user'];
$ad = is_admin();
$today = date('Y-m-d');
define('JAM_BUKA', '06:00');
define('JAM_TUTUP', '22:00');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'ajukan') {
        $ruangId = (int)($_POST['ruang'] ?? 0);
        $tanggal = trim($_POST['tanggal'] ?? '');
        $mulai   = trim($_POST['mulai'] ?? '');
        $selesai = trim($_POST['selesai'] ?? '');
        $perlu   = trim($_POST['perlu'] ?? '');

        if ($ruangId <= 0 || $tanggal === '' || $mulai === '' || $selesai === '' || $perlu === '') {
            set_flash('Lengkapi ruang, tanggal, jam, dan keperluan.', false);
            header('Location: reservasi.php');
            exit;
        }
        if ($tanggal < $today) {
            set_flash('Tanggal tidak boleh sebelum hari ini.', false);
            header('Location: reservasi.php');
            exit;
        }
        if ($mulai >= $selesai) {
            set_flash('Jam mulai harus sebelum jam selesai.', false);
            header('Location: reservasi.php');
            exit;
        }
        if ($mulai < JAM_BUKA || $selesai > JAM_TUTUP) {
            set_flash('Reservasi hanya bisa pukul ' . JAM_BUKA . ' sampai ' . JAM_TUTUP . '. Pukul 22:00 sampai 06:00 ruang tidak bisa direservasi.', false);
            header('Location: reservasi.php');
            exit;
        }

        // Pastikan ruang aktif
        $qRoom = mysqli_prepare($conn, 'SELECT aktif FROM rooms WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($qRoom, 'i', $ruangId);
        mysqli_stmt_execute($qRoom);
        mysqli_stmt_bind_result($qRoom, $aktif);
        $found = mysqli_stmt_fetch($qRoom);
        mysqli_stmt_close($qRoom);
        if (!$found || !$aktif) {
            set_flash('Ruang tidak ditemukan atau sedang nonaktif.', false);
            header('Location: reservasi.php');
            exit;
        }

        // Cek bentrok
        $mTime = $mulai . ':00';
        $sTime = $selesai . ':00';
        $qBusy = mysqli_prepare(
            $conn,
            "SELECT 1 FROM reservations
             WHERE ruang_id = ? AND tanggal = ? AND status != 'Ditolak' AND mulai < ? AND ? < selesai
             LIMIT 1"
        );
        mysqli_stmt_bind_param($qBusy, 'isss', $ruangId, $tanggal, $sTime, $mTime);
        mysqli_stmt_execute($qBusy);
        mysqli_stmt_store_result($qBusy);
        if (mysqli_stmt_num_rows($qBusy) > 0) {
            mysqli_stmt_close($qBusy);
            set_flash('Jadwal bentrok dengan reservasi lain. Pilih jam atau ruang lain.', false);
            header('Location: reservasi.php');
            exit;
        }
        mysqli_stmt_close($qBusy);

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO reservations (ruang_id, nim, tanggal, mulai, selesai, perlu, status)
             VALUES (?, ?, ?, ?, ?, ?, 'Pending')"
        );
        mysqli_stmt_bind_param($stmt, 'isssss', $ruangId, $me['nim'], $tanggal, $mTime, $sTime, $perlu);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        set_flash('Reservasi diajukan dengan status Pending.');
        header('Location: reservasi.php');
        exit;
    }

    if ($aksi === 'set_status' && $ad) {
        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (in_array($status, ['Disetujui', 'Ditolak'], true)) {
            $stmt = mysqli_prepare($conn, 'UPDATE reservations SET status = ? WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'si', $status, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            set_flash('Reservasi ' . strtolower($status) . '.');
        }
        header('Location: reservasi.php');
        exit;
    }

    if ($aksi === 'del_res') {
        $id = (int)($_POST['id'] ?? 0);
        if ($ad) {
            $stmt = mysqli_prepare($conn, 'DELETE FROM reservations WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            set_flash('Reservasi dihapus.');
        } else {
            $stmt = mysqli_prepare($conn, "DELETE FROM reservations WHERE id = ? AND nim = ? AND status = 'Pending'");
            mysqli_stmt_bind_param($stmt, 'is', $id, $me['nim']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            set_flash('Reservasi dibatalkan.');
        }
        header('Location: reservasi.php');
        exit;
    }
}

$activeRooms = [];
$resRooms = mysqli_query($conn, 'SELECT * FROM rooms WHERE aktif = 1 ORDER BY id ASC');
while ($r = mysqli_fetch_assoc($resRooms)) {
    $activeRooms[] = $r;
}

$preRuang   = isset($_GET['ruang']) ? (int)$_GET['ruang'] : ($activeRooms[0]['id'] ?? 0);
$preTanggal = $_GET['tanggal'] ?? $today;
$preMulai   = $_GET['mulai'] ?? '08:00';
$preSelesai = $_GET['selesai'] ?? '10:00';

$selRoom = $activeRooms[0] ?? null;
foreach ($activeRooms as $r) {
    if ((int)$r['id'] === $preRuang) {
        $selRoom = $r;
        break;
    }
}

$sql = "SELECT r.*, rm.nama AS room_nama, rm.lokasi AS room_lokasi, rm.kapasitas AS room_kapasitas, rm.foto AS room_foto, u.nama AS user_nama
        FROM reservations r
        JOIN rooms rm ON rm.id = r.ruang_id
        JOIN users u ON u.nim = r.nim ";
if (!$ad) {
    $sql .= "WHERE r.nim = ? ";
}
$sql .= "ORDER BY r.tanggal ASC, r.mulai ASC";

$stmtList = mysqli_prepare($conn, $sql);
if (!$ad) {
    mysqli_stmt_bind_param($stmtList, 's', $me['nim']);
}
mysqli_stmt_execute($stmtList);
$resList = mysqli_stmt_get_result($stmtList);
$rows = [];
while ($row = mysqli_fetch_assoc($resList)) {
    $rows[] = $row;
}
mysqli_stmt_close($stmtList);

$page = 'reservasi';
$page_title = 'Reservasi - Aplikasi Reservasi Ruang Belajar Kelas';
require '_layout_top.php';
?>
<h1>Reservasi</h1>
<form class="form" style="margin:0 0 18px" method="post" action="reservasi.php">
  <input type="hidden" name="aksi" value="ajukan">
  <b>Form reservasi</b>
  <div class="pv">
    <img id="fp" src="<?= $selRoom ? e(room_img($selRoom)) : '' ?>" alt="Foto ruang terpilih">
    <span id="fpn"><?= $selRoom ? e($selRoom['nama'] . ' - ' . $selRoom['lokasi'] . ', kapasitas ' . $selRoom['kapasitas'] . ' orang') : 'Tidak ada ruang aktif' ?></span>
  </div>
  <div class="fg">
    <div>
      <label for="fr">Ruang</label>
      <select id="fr" name="ruang" onchange="prevRoom()" required>
        <?php foreach ($activeRooms as $r): ?>
          <option value="<?= (int)$r['id'] ?>"
                  data-img="<?= e(room_img($r)) ?>"
                  data-info="<?= e($r['nama'] . ' - ' . $r['lokasi'] . ', kapasitas ' . $r['kapasitas'] . ' orang') ?>"
                  <?= (int)$r['id'] === $preRuang ? 'selected' : '' ?>>
            <?= e($r['nama']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div><label for="ft">Tanggal</label><input type="date" id="ft" name="tanggal" min="<?= e($today) ?>" value="<?= e($preTanggal) ?>" required></div>
    <div><label for="fm">Jam mulai</label><input type="time" id="fm" name="mulai" min="<?= JAM_BUKA ?>" max="<?= JAM_TUTUP ?>" value="<?= e($preMulai) ?>" required></div>
    <div><label for="fs">Jam selesai</label><input type="time" id="fs" name="selesai" min="<?= JAM_BUKA ?>" max="<?= JAM_TUTUP ?>" value="<?= e($preSelesai) ?>" required></div>
  </div>
  <div class="fg">
    <div style="flex:3"><label for="fk">Keperluan</label><input id="fk" name="perlu" maxlength="100" placeholder="Contoh: Diskusi kelompok" required></div>
  </div>
  <button class="box" type="submit">Ajukan</button>
  <a class="box gray" style="text-decoration:none;display:inline-block" href="reservasi.php">Batal</a>
</form>

<p class="note" style="margin:-8px 0 14px">Jam reservasi: <?= JAM_BUKA ?> sampai <?= JAM_TUTUP ?>. Di luar jam itu reservasi ditolak.</p>

<b>Daftar reservasi</b>
<div class="tw">
  <table>
    <tr>
      <th>No</th><th>Ruang</th><th>Tanggal</th><th>Jam</th>
      <?= $ad ? '<th>Pemohon</th>' : '' ?>
      <th>Keperluan</th><th>Status</th><th>Aksi</th>
    </tr>
    <?php if (empty($rows)): ?>
      <tr><td colspan="<?= $ad ? 8 : 7 ?>">Belum ada reservasi. Isi form di atas untuk mengajukan.</td></tr>
    <?php else: foreach ($rows as $i => $r):
        $m = substr($r['mulai'], 0, 5);
        $s = substr($r['selesai'], 0, 5);
        $bd = $r['status'] === 'Disetujui' ? 'ok' : ($r['status'] === 'Ditolak' ? 'bad' : 'wait');
        $roomImg = room_img(['id' => $r['ruang_id'], 'kapasitas' => $r['room_kapasitas'], 'foto' => $r['room_foto']]);
        $searchKey = strtolower($r['room_nama'] . ' ' . $r['user_nama'] . ' ' . $r['perlu'] . ' ' . $r['status']);
    ?>
      <tr data-s="<?= e($searchKey) ?>">
        <td><?= $i + 1 ?></td>
        <td><img class="th" src="<?= e($roomImg) ?>" alt="" onclick="zoomImg(this.src, '<?= e($r['room_nama']) ?>')"> <?= e($r['room_nama']) ?></td>
        <td><?= e(fmt_tgl($r['tanggal'])) ?></td>
        <td><?= e($m . '-' . $s) ?></td>
        <?php if ($ad): ?><td><?= e($r['user_nama']) ?></td><?php endif; ?>
        <td><?= e($r['perlu']) ?></td>
        <td><span class="bd <?= $bd ?>"><?= e($r['status']) ?></span></td>
        <td>
          <?php if ($ad && $r['status'] === 'Pending'): ?>
            <form method="post" action="reservasi.php" style="display:inline">
              <input type="hidden" name="aksi" value="set_status">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="status" value="Disetujui">
              <button class="box sm ok" type="submit">Setuju</button>
            </form>
            <form method="post" action="reservasi.php" style="display:inline">
              <input type="hidden" name="aksi" value="set_status">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="status" value="Ditolak">
              <button class="box sm danger" type="submit">Tolak</button>
            </form>
          <?php endif; ?>
          <?php if ($ad || $r['status'] === 'Pending'): ?>
            <form method="post" action="reservasi.php" style="display:inline" onsubmit="return confirm('<?= $ad ? 'Reservasi ini akan dihapus.' : 'Reservasi ini akan dibatalkan.' ?> Lanjutkan?')">
              <input type="hidden" name="aksi" value="del_res">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="box sm danger" type="submit"><?= $ad ? 'Hapus' : 'Batalkan' ?></button>
            </form>
          <?php elseif (!$ad): ?>
            -
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
  </table>
</div>

<p class="note"><?= $ad ? 'Tombol Setuju dan Tolak hanya tampil untuk Admin/Petugas.' : 'Anda hanya melihat reservasi milik Anda. Reservasi berstatus Pending masih bisa dibatalkan.' ?></p>

<script>
function prevRoom() {
  const sel = document.getElementById('fr');
  const opt = sel.options[sel.selectedIndex];
  if (!opt) return;
  document.getElementById('fp').src = opt.dataset.img || '';
  document.getElementById('fpn').textContent = opt.dataset.info || '';
}
</script>
<?php require '_layout_bottom.php'; ?>
