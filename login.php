<?php
require_once 'koneksi.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$nim_val = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim_val = strtolower(trim($_POST['nim'] ?? ''));
    $pw = $_POST['pw'] ?? '';

    if ($nim_val !== '' && $pw !== '') {
        $stmt = mysqli_prepare($conn, 'SELECT nim, nama, kelas, role, password FROM users WHERE nim = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 's', $nim_val);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        $valid = false;
        if ($user) {
            if (password_verify($pw, $user['password']) || hash_equals($user['password'], $pw)) {
                $valid = true;
            }
        }

        if ($valid) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'nim'   => $user['nim'],
                'nama'  => $user['nama'],
                'kelas' => $user['kelas'],
                'role'  => $user['role'],
            ];
            set_flash('Selamat datang, ' . $user['nama']);
            header('Location: dashboard.php');
            exit;
        }
    }
    $error = 'NIM atau password salah. Silakan periksa kembali.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login - Aplikasi Reservasi Ruang Belajar Kelas</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="lg">
<form class="login" method="post" action="login.php">
  <div class="box logo">RESERVASI RUANG KELAS BELAJAR</div>
  <?php if ($error !== ''): ?>
    <div style="background:#fde1da;color:#a3321a;padding:8px 12px;border-radius:8px;font-size:12px;margin-bottom:10px;border-left:4px solid #e4572e">
      <?= e($error) ?>
    </div>
  <?php endif; ?>
  <label for="nim">NIM</label>
  <input id="nim" name="nim" value="<?= e($nim_val) ?>" placeholder="Masukkan NIM (angka)" autocomplete="username" oninput="nimFilter(this)" required>
  <label for="pw">Password</label>
  <input id="pw" name="pw" type="password" placeholder="Masukkan password" autocomplete="current-password" required>
  <button class="box" type="submit" style="width:100%;margin-top:18px">Masuk</button>
  <div class="hint">Belum punya akun? Hubungi Admin/Petugas</div>
  <div class="hint">Akun contoh. Admin: admin / admin123. Anggota: 3312601028 / mhs123</div>
</form>
<script>
function nimFilter(e) {
  const v = e.value;
  if (/^\d*$/.test(v) || 'admin'.startsWith(v.toLowerCase())) e.dataset.v = v;
  else e.value = e.dataset.v || '';
}
</script>
</body>
</html>
