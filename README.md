# Aplikasi Reservasi Ruang Belajar Kelas Sederhana

Aplikasi web: front-end (HTML, CSS, JavaScript) + back-end PHP + MySQL + PHP Session.

## Cara menjalankan (XAMPP atau Laragon)
1. Salin folder `pbl` ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Aktifkan **Apache** dan **MySQL**.
3. Buka phpMyAdmin, lalu **Import** file `database.sql` (membuat basis data `pbl_reservasi`, 3 tabel: `users`, `rooms`, `reservations`, dan data uji).
4. Jika user/password MySQL berbeda, ubah `koneksi.php`.
5. Buka `http://localhost/pbl/`.

Jangan membuka file `.php` langsung dengan klik dua kali (`file://`), karena PHP harus dijalankan lewat server.

## Berkas
| Berkas | Fungsi |
|---|---|
| `style.css`, `_layout_top.php`, `_layout_bottom.php` | Tampilan, navigasi, pencarian, modal alert tengah, dan zoom foto |
| `index.php`, `login.php`, `logout.php` | Autentikasi berbasis PHP `$_SESSION` |
| `dashboard.php` | Cek ketersediaan ruang berdasarkan tanggal dan jam |
| `master.php` | CRUD data ruang (termasuk upload foto) dan data pengguna (khusus Admin/Petugas) |
| `reservasi.php` | Pengajuan reservasi, cek bentrok jadwal, persetujuan/penolakan Admin, dan pembatalan |
| `laporan.php` | Rekap pemakaian ruang per periode, cetak, dan ekspor CSV (khusus Admin/Petugas) |
| `koneksi.php` | Koneksi basis data `mysqli`, `session_start()`, dan fungsi helper |
| `database.sql` | Skema 3 tabel (`users`, `rooms`, `reservations`) + data uji |

## Halaman dan Fitur (`*.php`)
| Halaman | Metode | Fungsi |
|---|---|---|
| `login.php` | GET, POST | Login NIM/username dan password, simpan data user ke `$_SESSION['user']` |
| `logout.php` | GET | Hapus session dan kembali ke halaman login |
| `dashboard.php` | GET (`?tgl=&mulai=&selesai=`) | Tampilkan status ruang (`Tersedia`, `Terpakai`, `Nonaktif`) sesuai jadwal |
| `master.php` | GET (`?tab=&edit=`), POST (`aksi=...`) | CRUD ruang dan pengguna (ditolak hapus jika masih dipakai di tabel `reservations`) |
| `reservasi.php` | GET, POST (`aksi=ajukan\|set_status\|del_res`) | Ajukan reservasi (06:00-22:00, anti bentrok), setuju/tolak (Admin), hapus/batal |
| `laporan.php` | GET (`?a=&b=&r=&export=csv`) | Rekap jumlah reservasi, disetujui, ditolak, total jam, cetak, dan ekspor CSV |

## Akun Uji
- **Admin/Petugas**: `admin` / `admin123`
- **Ketua/Anggota**: `3312601028` / `mhs123`
