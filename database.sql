CREATE DATABASE IF NOT EXISTS pbl_reservasi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pbl_reservasi;

CREATE TABLE IF NOT EXISTS users (
  nim VARCHAR(30) PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  kelas VARCHAR(30) NOT NULL DEFAULT '-',
  role ENUM('Admin/Petugas', 'Ketua/Anggota') NOT NULL DEFAULT 'Ketua/Anggota',
  password VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL UNIQUE,
  lokasi VARCHAR(100) NOT NULL,
  kapasitas INT NOT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  foto VARCHAR(255) DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS reservations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ruang_id INT NOT NULL,
  nim VARCHAR(30) NOT NULL,
  tanggal DATE NOT NULL,
  mulai TIME NOT NULL,
  selesai TIME NOT NULL,
  perlu VARCHAR(100) NOT NULL,
  status ENUM('Pending', 'Disetujui', 'Ditolak') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ruang_id) REFERENCES rooms(id) ON UPDATE CASCADE,
  FOREIGN KEY (nim) REFERENCES users(nim) ON UPDATE CASCADE
);

-- Password default:
-- admin -> admin123
-- 3312601028 -> mhs123
INSERT IGNORE INTO users (nim, nama, kelas, role, password) VALUES
('admin', 'Admin', '-', 'Admin/Petugas', 'admin123'),
('3312601028', 'Mahasiswa', 'IF 1A', 'Ketua/Anggota', 'mhs123');

INSERT IGNORE INTO rooms (id, nama, lokasi, kapasitas, aktif) VALUES
(1, 'Ruang 101', 'Gedung A Lt. 1', 30, 1),
(2, 'Ruang 102', 'Gedung A Lt. 1', 25, 1),
(3, 'Ruang 103', 'Gedung A Lt. 2', 40, 0);

INSERT IGNORE INTO reservations (id, ruang_id, nim, tanggal, mulai, selesai, perlu, status) VALUES
(1, 1, '3312601028', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '08:00:00', '10:00:00', 'Diskusi', 'Pending'),
(2, 2, '3312601028', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00', '12:00:00', 'Belajar', 'Pending'),
(3, 1, '3312601028', DATE_ADD(CURDATE(), INTERVAL 2 DAY), '13:00:00', '15:00:00', 'Rapat', 'Disetujui');
