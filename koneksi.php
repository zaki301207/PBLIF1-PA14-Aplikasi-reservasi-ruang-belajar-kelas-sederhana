<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'pbl_reservasi';

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die('Koneksi database gagal: ' . mysqli_connect_error());
}
mysqli_set_charset($conn, 'utf8mb4');

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function set_flash($msg, $ok = true) {
    $_SESSION['flash'] = ['msg' => $msg, 'ok' => $ok];
}

function get_flash() {
    if (!isset($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function is_logged_in() {
    return isset($_SESSION['user']);
}

function is_admin() {
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'Admin/Petugas';
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_admin() {
    require_login();
    if (!is_admin()) {
        set_flash('Akses ditolak. Halaman ini hanya untuk Admin/Petugas.', false);
        header('Location: dashboard.php');
        exit;
    }
}

function fmt_tgl($tgl) {
    $p = explode('-', $tgl);
    return count($p) === 3 ? "$p[2]/$p[1]/$p[0]" : $tgl;
}

function room_svg($id, $kapasitas = 24) {
    $pal = [
        ['#cfe3ff', '#8fb8f5', '#2f6fed'],
        ['#d9f5ee', '#8fd9c7', '#0f9d8a'],
        ['#fff0c9', '#f5cf7a', '#f2a50c'],
        ['#fde1da', '#f3a99a', '#e4572e'],
    ];
    $p = $pal[(max(1, (int)$id) - 1) % 4];
    $n = max(2, min(6, (int)round(((int)$kapasitas ?: 24) / 8)));
    $d = '';
    for ($i = 0; $i < $n; $i++) {
        $x = 30 + ($i % 3) * 95;
        $y = 118 + (int)floor($i / 3) * 34;
        $d .= "<rect x=\"$x\" y=\"$y\" width=\"70\" height=\"14\" rx=\"3\" fill=\"{$p[2]}\"/>"
            . "<rect x=\"" . ($x + 8) . "\" y=\"" . ($y + 14) . "\" width=\"5\" height=\"12\" fill=\"#5d6b7c\"/>"
            . "<rect x=\"" . ($x + 57) . "\" y=\"" . ($y + 14) . "\" width=\"5\" height=\"12\" fill=\"#5d6b7c\"/>";
    }
    $svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 320 190\">"
         . "<rect width=\"320\" height=\"190\" fill=\"{$p[0]}\"/>"
         . "<rect y=\"105\" width=\"320\" height=\"85\" fill=\"{$p[1]}\"/>"
         . "<rect x=\"90\" y=\"18\" width=\"140\" height=\"62\" rx=\"4\" fill=\"#fff\" stroke=\"#5d6b7c\" stroke-width=\"3\"/>"
         . "<path d=\"M104 40h70M104 54h100\" stroke=\"{$p[2]}\" stroke-width=\"3\" stroke-linecap=\"round\"/>"
         . "<rect x=\"246\" y=\"22\" width=\"56\" height=\"52\" fill=\"#d8ecff\" stroke=\"#fff\" stroke-width=\"4\"/>"
         . "<path d=\"M274 22v52M246 48h56\" stroke=\"#fff\" stroke-width=\"3\"/>"
         . "<rect x=\"18\" y=\"40\" width=\"52\" height=\"66\" rx=\"3\" fill=\"#fff\" opacity=\".7\"/>$d</svg>";
    return 'data:image/svg+xml;charset=utf-8,' . rawurlencode($svg);
}

function room_img($room) {
    if (!empty($room['foto']) && file_exists(__DIR__ . '/' . $room['foto'])) {
        return $room['foto'];
    }
    return room_svg($room['id'] ?? 1, $room['kapasitas'] ?? 24);
}
