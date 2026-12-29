<?php
require_once 'koneksi.php';
require_admin();

$tab = ($_GET['tab'] ?? 'ruang') === 'pengguna' ? 'pengguna' : 'ruang';
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'save_ruang') {
        $id        = (int)($_POST['id'] ?? 0);
        $nama      = trim($_POST['nama'] ?? '');
        $lokasi    = trim($_POST['lokasi'] ?? '');
        $kapasitas = (int)($_POST['kapasitas'] ?? 0);
        $aktif     = ($_POST['aktif'] ?? '1') === '1' ? 1 : 0;
        $resetFoto = isset($_POST['reset_foto']);

        if ($nama === '' || $lokasi === '' || $kapasitas <= 0) {
            set_flash('Lengkapi nama, lokasi, dan kapasitas ruang.', false);
            header('Location: master.php?tab=ruang' . ($id ? '&edit=' . $id : ''));
            exit;
        }

        $stmtDup = mysqli_prepare($conn, 'SELECT id FROM rooms WHERE LOWER(nama) = LOWER(?) AND id != ? LIMIT 1');
        mysqli_stmt_bind_param($stmtDup, 'si', $nama, $id);
        mysqli_stmt_execute($stmtDup);
        mysqli_stmt_store_result($stmtDup);
        if (mysqli_stmt_num_rows($stmtDup) > 0) {
            mysqli_stmt_close($stmtDup);
            set_flash('Nama ruang sudah dipakai.', false);
            header('Location: master.php?tab=ruang' . ($id ? '&edit=' . $id : ''));
            exit;
        }
        mysqli_stmt_close($stmtDup);

        $fotoPath = null;
        $hasNewFoto = false;
        if (!empty($_FILES['foto']['name'])) {
            $tmp = $_FILES['foto']['tmp_name'];
            $info = @getimagesize($tmp);
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            if (!$info || !in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                set_flash('File harus berupa gambar (JPG, PNG, atau WEBP).', false);
                header('Location: master.php?tab=ruang' . ($id ? '&edit=' . $id : ''));
                exit;
            }
            $uploadDir = __DIR__ . '/uploads/rooms';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $filename = 'room_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($tmp, $uploadDir . '/' . $filename)) {
                $fotoPath = 'uploads/rooms/' . $filename;
                $hasNewFoto = true;
            }
        }

        if ($id > 0) {
            $oldFoto = null;
            $qOld = mysqli_prepare($conn, 'SELECT foto FROM rooms WHERE id = ?');
            mysqli_stmt_bind_param($qOld, 'i', $id);
            mysqli_stmt_execute($qOld);
            mysqli_stmt_bind_result($qOld, $oldFoto);
            mysqli_stmt_fetch($qOld);
            mysqli_stmt_close($qOld);

            if ($hasNewFoto) {
                if ($oldFoto && file_exists(__DIR__ . '/' . $oldFoto)) @unlink(__DIR__ . '/' . $oldFoto);
                $stmt = mysqli_prepare($conn, 'UPDATE rooms SET nama=?, lokasi=?, kapasitas=?, aktif=?, foto=? WHERE id=?');
                mysqli_stmt_bind_param($stmt, 'ssiisi', $nama, $lokasi, $kapasitas, $aktif, $fotoPath, $id);
            } elseif ($resetFoto) {
                if ($oldFoto && file_exists(__DIR__ . '/' . $oldFoto)) @unlink(__DIR__ . '/' . $oldFoto);
                $stmt = mysqli_prepare($conn, 'UPDATE rooms SET nama=?, lokasi=?, kapasitas=?, aktif=?, foto=NULL WHERE id=?');
                mysqli_stmt_bind_param($stmt, 'ssiii', $nama, $lokasi, $kapasitas, $aktif, $id);
            } else {
                $stmt = mysqli_prepare($conn, 'UPDATE rooms SET nama=?, lokasi=?, kapasitas=?, aktif=? WHERE id=?');
                mysqli_stmt_bind_param($stmt, 'ssiii', $nama, $lokasi, $kapasitas, $aktif, $id);
            }
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } else {
            $stmt = mysqli_prepare($conn, 'INSERT INTO rooms (nama, lokasi, kapasitas, aktif, foto) VALUES (?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'ssiis', $nama, $lokasi, $kapasitas, $aktif, $fotoPath);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        set_flash('Data ruang disimpan.');
        header('Location: master.php?tab=ruang');
        exit;
    }

    if ($aksi === 'del_ruang') {
        $id = (int)($_POST['id'] ?? 0);
        $chk = mysqli_prepare($conn, 'SELECT 1 FROM reservations WHERE ruang_id = ? LIMIT 1');
        mysqli_stmt_bind_param($chk, 'i', $id);
        mysqli_stmt_execute($chk);
        mysqli_stmt_store_result($chk);
        if (mysqli_stmt_num_rows($chk) > 0) {
            mysqli_stmt_close($chk);
            set_flash('Ruang masih dipakai pada data reservasi.', false);
            header('Location: master.php?tab=ruang');
            exit;
        }
        mysqli_stmt_close($chk);

        $stmt = mysqli_prepare($conn, 'DELETE FROM rooms WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        set_flash('Data ruang dihapus.');
        header('Location: master.php?tab=ruang');
        exit;
    }

    if ($aksi === 'save_user') {
        $nim   = trim($_POST['nim'] ?? '');
        $nama  = trim($_POST['nama'] ?? '');
        $kelas = trim($_POST['kelas'] ?? '');
        $pass  = $_POST['password'] ?? '';

        if ($nim === '' || $nama === '' || $kelas === '' || strlen($pass) < 6) {
            set_flash('Lengkapi NIM, nama, kelas, dan password minimal 6 karakter.', false);
            header('Location: master.php?tab=pengguna');
            exit;
        }
        if (!preg_match('/^\d+$/', $nim)) {
            set_flash('NIM hanya boleh berisi angka.', false);
            header('Location: master.php?tab=pengguna');
            exit;
        }

        $chk = mysqli_prepare($conn, 'SELECT 1 FROM users WHERE nim = ? LIMIT 1');
        mysqli_stmt_bind_param($chk, 's', $nim);
        mysqli_stmt_execute($chk);
        mysqli_stmt_store_result($chk);
        if (mysqli_stmt_num_rows($chk) > 0) {
            mysqli_stmt_close($chk);
            set_flash('NIM sudah terdaftar.', false);
            header('Location: master.php?tab=pengguna');
            exit;
        }
        mysqli_stmt_close($chk);

        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $role = 'Ketua/Anggota';
        $stmt = mysqli_prepare($conn, 'INSERT INTO users (nim, nama, kelas, role, password) VALUES (?, ?, ?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'sssss', $nim, $nama, $kelas, $role, $hash);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        set_flash('Pengguna ditambahkan.');
        header('Location: master.php?tab=pengguna');
        exit;
    }

    if ($aksi === 'del_user') {
        $nim = trim($_POST['nim'] ?? '');
        if ($nim === $_SESSION['user']['nim']) {
            set_flash('Tidak dapat menghapus akun sendiri.', false);
            header('Location: master.php?tab=pengguna');
            exit;
        }
        $chk = mysqli_prepare($conn, 'SELECT 1 FROM reservations WHERE nim = ? LIMIT 1');
        mysqli_stmt_bind_param($chk, 's', $nim);
        mysqli_stmt_execute($chk);
        mysqli_stmt_store_result($chk);
        if (mysqli_stmt_num_rows($chk) > 0) {
            mysqli_stmt_close($chk);
            set_flash('Pengguna masih punya data reservasi.', false);
            header('Location: master.php?tab=pengguna');
            exit;
        }
        mysqli_stmt_close($chk);

        $stmt = mysqli_prepare($conn, 'DELETE FROM users WHERE nim = ?');
        mysqli_stmt_bind_param($stmt, 's', $nim);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        set_flash('Pengguna dihapus.');
        header('Location: master.php?tab=pengguna');
        exit;
    }
}

$page = 'master';
$page_title = 'Data Master - Aplikasi Reservasi Ruang Belajar Kelas';
require '_layout_top.php';
?>
<h1>Data Master</h1>
<div class="tabs">
  <a class="box <?= $tab === 'ruang' ? 'on' : '' ?>" style="text-decoration:none" href="master.php?tab=ruang">Ruang</a>
  <a class="box <?= $tab === 'pengguna' ? 'on' : '' ?>" style="text-decoration:none" href="master.php?tab=pengguna">Pengguna</a>
</div>

<?php if ($tab === 'ruang'):
    $rooms = [];
    $res = mysqli_query($conn, 'SELECT * FROM rooms ORDER BY id ASC');
    while ($r = mysqli_fetch_assoc($res)) $rooms[] = $r;

    $editRow = ['id' => 0, 'nama' => '', 'lokasi' => '', 'kapasitas' => '', 'aktif' => 1, 'foto' => ''];
    if ($editId > 0) {
        foreach ($rooms as $r) {
            if ((int)$r['id'] === $editId) {
                $editRow = $r;
                break;
            }
        }
    }
?>
<div class="tw">
  <table>
    <tr><th>No</th><th>Foto</th><th>Nama Ruang</th><th>Lokasi</th><th>Kapasitas</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($rooms as $i => $r): ?>
      <tr data-s="<?= e(strtolower($r['nama'] . ' ' . $r['lokasi'])) ?>">
        <td><?= $i + 1 ?></td>
        <td><img class="th" src="<?= e(room_img($r)) ?>" alt="Foto <?= e($r['nama']) ?>" onclick="zoomImg(this.src, '<?= e($r['nama'] . ' - ' . $r['lokasi']) ?>')"></td>
        <td><?= e($r['nama']) ?></td>
        <td><?= e($r['lokasi']) ?></td>
        <td><?= (int)$r['kapasitas'] ?></td>
        <td><span class="bd <?= $r['aktif'] ? 'ok' : 'off' ?>"><?= $r['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
        <td>
          <a class="box sm edit" style="text-decoration:none;display:inline-block" href="master.php?tab=ruang&edit=<?= (int)$r['id'] ?>">Ubah</a>
          <form method="post" action="master.php?tab=ruang" style="display:inline" onsubmit="return confirm('Ruang ini akan dihapus dari data master. Lanjutkan?')">
            <input type="hidden" name="aksi" value="del_ruang">
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="box sm danger" type="submit">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

<form class="form" method="post" action="master.php?tab=ruang" enctype="multipart/form-data">
  <input type="hidden" name="aksi" value="save_ruang">
  <input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>">
  <b>Form <?= $editRow['id'] ? 'ubah' : 'tambah' ?> ruang</b>
  <div class="fg">
    <div><label for="rn">Nama ruang</label><input id="rn" name="nama" value="<?= e($editRow['nama']) ?>" placeholder="Contoh: Ruang 101" required></div>
    <div><label for="rl">Lokasi</label><input id="rl" name="lokasi" value="<?= e($editRow['lokasi']) ?>" placeholder="Contoh: Gedung A Lt. 1" required></div>
    <div><label for="rk">Kapasitas</label><input id="rk" name="kapasitas" type="number" min="1" value="<?= e($editRow['kapasitas']) ?>" placeholder="Contoh: 30" required></div>
    <div><label for="ra">Status</label>
      <select id="ra" name="aktif">
        <option value="1" <?= $editRow['aktif'] ? 'selected' : '' ?>>Aktif</option>
        <option value="0" <?= !$editRow['aktif'] ? 'selected' : '' ?>>Nonaktif</option>
      </select>
    </div>
  </div>
  <div class="fg">
    <div>
      <label for="rf">Foto ruang (opsional, JPG atau PNG)</label>
      <input id="rf" name="foto" type="file" accept="image/*" onchange="if(this.files[0]) document.getElementById('rp').src = URL.createObjectURL(this.files[0])">
      <?php if (!empty($editRow['foto'])): ?>
        <label style="margin-top:8px"><input type="checkbox" name="reset_foto" value="1" style="width:auto"> Kembalikan ke gambar bawaan</label>
      <?php endif; ?>
    </div>
    <div class="pv">
      <img id="rp" src="<?= e(room_img($editRow['id'] ? $editRow : ['id' => count($rooms) + 1, 'kapasitas' => 30])) ?>" alt="Pratinjau foto ruang">
      <span class="note">Pratinjau. Jika tidak mengunggah foto, dipakai gambar bawaan.</span>
    </div>
  </div>
  <button class="box" type="submit">Simpan</button>
  <a class="box gray" style="text-decoration:none;display:inline-block" href="master.php?tab=ruang">Batal</a>
</form>

<?php else:
    $users = [];
    $res = mysqli_query($conn, 'SELECT nim, nama, kelas, role FROM users ORDER BY role ASC, nim ASC');
    while ($u = mysqli_fetch_assoc($res)) $users[] = $u;
?>
<div class="tw">
  <table>
    <tr><th>No</th><th>NIM / Username</th><th>Nama</th><th>Kelas</th><th>Peran</th><th>Aksi</th></tr>
    <?php foreach ($users as $i => $u): ?>
      <tr data-s="<?= e(strtolower($u['nim'] . ' ' . $u['nama'] . ' ' . $u['kelas'])) ?>">
        <td><?= $i + 1 ?></td>
        <td><?= e($u['nim']) ?></td>
        <td><?= e($u['nama']) ?></td>
        <td><?= e($u['kelas']) ?></td>
        <td><?= e($u['role']) ?></td>
        <td>
          <?php if ($u['nim'] === $_SESSION['user']['nim']): ?>
            -
          <?php else: ?>
            <form method="post" action="master.php?tab=pengguna" style="display:inline" onsubmit="return confirm('Pengguna ini akan dihapus dari data master. Lanjutkan?')">
              <input type="hidden" name="aksi" value="del_user">
              <input type="hidden" name="nim" value="<?= e($u['nim']) ?>">
              <button class="box sm danger" type="submit">Hapus</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

<form class="form" method="post" action="master.php?tab=pengguna">
  <input type="hidden" name="aksi" value="save_user">
  <b>Form tambah pengguna</b>
  <div class="fg">
    <div><label for="un">NIM</label><input id="un" name="nim" inputmode="numeric" placeholder="Contoh: 3312601028" oninput="this.value=this.value.replace(/\D/g,'')" required></div>
    <div><label for="um">Nama</label><input id="um" name="nama" placeholder="Nama lengkap" required></div>
    <div><label for="uk">Kelas</label><input id="uk" name="kelas" placeholder="Contoh: IF 1A" required></div>
    <div><label for="up">Password awal</label><input id="up" name="password" type="password" minlength="6" placeholder="Minimal 6 karakter" required></div>
  </div>
  <button class="box" type="submit">Simpan</button>
</form>
<?php endif; ?>
<?php require '_layout_bottom.php'; ?>
