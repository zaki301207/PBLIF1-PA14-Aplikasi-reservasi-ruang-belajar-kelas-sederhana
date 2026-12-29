<?php
require_once 'koneksi.php';
require_admin();

$a = $_GET['a'] ?? date('Y-m-d', strtotime('-30 days'));
$b = $_GET['b'] ?? date('Y-m-d', strtotime('+30 days'));
$rFilter = isset($_GET['r']) && $_GET['r'] !== '' ? (int)$_GET['r'] : 0;

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $a)) $a = date('Y-m-d', strtotime('-30 days'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $b)) $b = date('Y-m-d', strtotime('+30 days'));
if ($a > $b) {
    set_flash('Periode tidak valid. Tanggal awal harus sebelum tanggal akhir.', false);
    $a = date('Y-m-d', strtotime('-30 days'));
    $b = date('Y-m-d', strtotime('+30 days'));
}

$rooms = [];
$resRooms = mysqli_query($conn, 'SELECT id, nama FROM rooms ORDER BY id ASC');
while ($rm = mysqli_fetch_assoc($resRooms)) {
    $rooms[] = $rm;
}

$sql = "SELECT rm.id, rm.nama,
        COUNT(res.id) AS jumlah_reservasi,
        COALESCE(SUM(CASE WHEN res.status = 'Disetujui' THEN 1 ELSE 0 END), 0) AS disetujui,
        COALESCE(SUM(CASE WHEN res.status = 'Ditolak' THEN 1 ELSE 0 END), 0) AS ditolak,
        COALESCE(ROUND(SUM(CASE WHEN res.status = 'Disetujui' THEN TIME_TO_SEC(TIMEDIFF(res.selesai, res.mulai)) / 3600 ELSE 0 END), 1), 0) AS total_jam
        FROM rooms rm
        LEFT JOIN reservations res ON res.ruang_id = rm.id AND res.tanggal BETWEEN ? AND ? ";
if ($rFilter > 0) {
    $sql .= "WHERE rm.id = ? ";
}
$sql .= "GROUP BY rm.id, rm.nama ORDER BY rm.id ASC";

$stmt = mysqli_prepare($conn, $sql);
if ($rFilter > 0) {
    mysqli_stmt_bind_param($stmt, 'ssi', $a, $b, $rFilter);
} else {
    mysqli_stmt_bind_param($stmt, 'ss', $a, $b);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$lapRows = [];
$totJ = 0; $totS = 0; $totT = 0; $totH = 0.0;
while ($row = mysqli_fetch_assoc($result)) {
    $row['jumlah_reservasi'] = (int)$row['jumlah_reservasi'];
    $row['disetujui']        = (int)$row['disetujui'];
    $row['ditolak']          = (int)$row['ditolak'];
    $row['total_jam']        = (float)$row['total_jam'];
    $lapRows[] = $row;
    $totJ += $row['jumlah_reservasi'];
    $totS += $row['disetujui'];
    $totT += $row['ditolak'];
    $totH += $row['total_jam'];
}
mysqli_stmt_close($stmt);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rekap-pemakaian-ruang.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['No', 'Nama Ruang', 'Jumlah Reservasi', 'Disetujui', 'Ditolak', 'Total Jam']);
    foreach ($lapRows as $i => $row) {
        fputcsv($out, [$i + 1, $row['nama'], $row['jumlah_reservasi'], $row['disetujui'], $row['ditolak'], $row['total_jam']]);
    }
    fclose($out);
    exit;
}

$exportUrl = 'laporan.php?' . http_build_query(['a' => $a, 'b' => $b, 'r' => $rFilter ?: '', 'export' => 'csv']);

$page = 'laporan';
$page_title = 'Laporan - Aplikasi Reservasi Ruang Belajar Kelas';
require '_layout_top.php';
?>
<h1>Laporan</h1>
<form class="row noprint" method="get" action="laporan.php">
  <input type="date" name="a" value="<?= e($a) ?>" aria-label="Tanggal awal" required>
  <input type="date" name="b" value="<?= e($b) ?>" aria-label="Tanggal akhir" required>
  <select name="r" aria-label="Ruang">
    <option value="">Semua ruang</option>
    <?php foreach ($rooms as $rm): ?>
      <option value="<?= (int)$rm['id'] ?>" <?= $rFilter === (int)$rm['id'] ? 'selected' : '' ?>><?= e($rm['nama']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="box" type="submit">Tampilkan</button>
  <button class="box teal" type="button" onclick="window.print()">Cetak</button>
  <a class="box teal" style="text-decoration:none" href="<?= e($exportUrl) ?>">Ekspor</a>
</form>

<p class="note">Rekap pemakaian ruang periode <?= e(fmt_tgl($a)) ?> sampai <?= e(fmt_tgl($b)) ?>. Total jam dihitung dari reservasi yang disetujui.</p>

<div class="tw">
  <table>
    <tr><th>No</th><th>Nama Ruang</th><th>Jumlah Reservasi</th><th>Disetujui</th><th>Ditolak</th><th>Total Jam</th></tr>
    <?php foreach ($lapRows as $i => $row): ?>
      <tr data-s="<?= e(strtolower($row['nama'])) ?>">
        <td><?= $i + 1 ?></td>
        <td><?= e($row['nama']) ?></td>
        <td><?= $row['jumlah_reservasi'] ?></td>
        <td><?= $row['disetujui'] ?></td>
        <td><?= $row['ditolak'] ?></td>
        <td><?= $row['total_jam'] ?></td>
      </tr>
    <?php endforeach; ?>
    <tfoot>
      <tr>
        <td colspan="2">Total</td>
        <td><?= $totJ ?></td>
        <td><?= $totS ?></td>
        <td><?= $totT ?></td>
        <td><?= round($totH, 1) ?></td>
      </tr>
    </tfoot>
  </table>
</div>
<?php require '_layout_bottom.php'; ?>
