-- ============================================================
-- SMART CAMPUS SYSTEM - Database SQL
-- Import ke phpMyAdmin: Import > pilih file ini > Go
-- ============================================================

CREATE DATABASE IF NOT EXISTS smart_campus;
USE smart_campus;

-- ============================================================
-- Tabel: users (untuk login admin & mahasiswa)
-- ============================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'mahasiswa') NOT NULL DEFAULT 'mahasiswa',
    nama VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- Tabel: mahasiswa
-- ============================================================
CREATE TABLE mahasiswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nim VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    prodi VARCHAR(100),
    semester INT DEFAULT 1,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================
-- Tabel: dosen
-- ============================================================
CREATE TABLE dosen (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nidn VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    prodi VARCHAR(100),
    mata_kuliah VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- Tabel: jadwal
-- ============================================================
CREATE TABLE jadwal (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mata_kuliah VARCHAR(100) NOT NULL,
    dosen_id INT,
    hari VARCHAR(20) NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    ruangan VARCHAR(50),
    prodi VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (dosen_id) REFERENCES dosen(id) ON DELETE SET NULL
);

-- ============================================================
-- Tabel: absensi
-- ============================================================
CREATE TABLE absensi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mahasiswa_id INT NOT NULL,
    jadwal_id INT,
    tanggal DATE NOT NULL,
    status ENUM('hadir', 'izin', 'alpa') DEFAULT 'hadir',
    keterangan VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE,
    FOREIGN KEY (jadwal_id) REFERENCES jadwal(id) ON DELETE SET NULL
);

-- ============================================================
-- Tabel: parkir
-- ============================================================
CREATE TABLE parkir (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plat_nomor VARCHAR(20) NOT NULL,
    nama_pemilik VARCHAR(100),
    jenis_kendaraan ENUM('motor', 'mobil') DEFAULT 'motor',
    jam_masuk DATETIME NOT NULL,
    jam_keluar DATETIME,
    status ENUM('masuk', 'keluar') DEFAULT 'masuk',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- Tabel: pembayaran
-- ============================================================
CREATE TABLE pembayaran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mahasiswa_id INT NOT NULL,
    jenis_pembayaran VARCHAR(100) NOT NULL,
    jumlah DECIMAL(12,2) NOT NULL,
    status ENUM('lunas', 'belum_lunas') DEFAULT 'belum_lunas',
    tanggal_tagihan DATE NOT NULL,
    tanggal_bayar DATE,
    keterangan VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE
);

-- ============================================================
-- Tabel: pengumuman
-- ============================================================
CREATE TABLE pengumuman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(200) NOT NULL,
    isi TEXT NOT NULL,
    kategori ENUM('akademik', 'keuangan', 'kegiatan', 'umum') DEFAULT 'umum',
    tanggal DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- DATA DUMMY
-- ============================================================

-- Users (password: 'admin123' dan 'mhs123' di-hash dengan MD5 untuk demo)
-- Aslinya gunakan password_hash() di PHP, ini untuk keperluan demo
INSERT INTO users (username, password, role, nama) VALUES
('admin', MD5('admin123'), 'admin', 'Administrator'),
('mhs001', MD5('mhs123'), 'mahasiswa', 'Budi Santoso'),
('mhs002', MD5('mhs123'), 'mahasiswa', 'Siti Rahayu'),
('mhs003', MD5('mhs123'), 'mahasiswa', 'Dimas Pratama');

-- Mahasiswa
INSERT INTO mahasiswa (nim, nama, email, prodi, semester, user_id) VALUES
('2021001', 'Budi Santoso', 'budi@student.ac.id', 'Teknik Informatika', 5, 2),
('2021002', 'Siti Rahayu', 'siti@student.ac.id', 'Sistem Informasi', 5, 3),
('2021003', 'Dimas Pratama', 'dimas@student.ac.id', 'Teknik Informatika', 3, 4),
('2021004', 'Rina Wulandari', 'rina@student.ac.id', 'Manajemen Informatika', 7, NULL),
('2021005', 'Ahmad Fauzi', 'ahmad@student.ac.id', 'Teknik Informatika', 5, NULL),
('2020001', 'Dewi Permata', 'dewi@student.ac.id', 'Sistem Informasi', 7, NULL),
('2020002', 'Riko Prasetyo', 'riko@student.ac.id', 'Teknik Informatika', 7, NULL);

-- Dosen
INSERT INTO dosen (nidn, nama, email, prodi, mata_kuliah) VALUES
('0012345601', 'Dr. Ir. Hendra Wijaya, M.T.', 'hendra@dosen.ac.id', 'Teknik Informatika', 'Basis Data'),
('0012345602', 'Prof. Dr. Suryani, M.Kom.', 'suryani@dosen.ac.id', 'Sistem Informasi', 'Sistem Informasi Manajemen'),
('0012345603', 'Drs. Bambang Kurniawan, M.Si.', 'bambang@dosen.ac.id', 'Teknik Informatika', 'Pemrograman Web'),
('0012345604', 'Dr. Lestari Dewi, M.T.', 'lestari@dosen.ac.id', 'Manajemen Informatika', 'Rekayasa Perangkat Lunak'),
('0012345605', 'Ir. Agus Purnomo, M.Kom.', 'agus@dosen.ac.id', 'Teknik Informatika', 'Jaringan Komputer');

-- Jadwal
INSERT INTO jadwal (mata_kuliah, dosen_id, hari, jam_mulai, jam_selesai, ruangan, prodi) VALUES
('Basis Data', 1, 'Senin', '08:00', '10:00', 'Lab 101', 'Teknik Informatika'),
('Pemrograman Web', 3, 'Selasa', '10:00', '12:00', 'Lab 102', 'Teknik Informatika'),
('Sistem Informasi Manajemen', 2, 'Rabu', '13:00', '15:00', 'Ruang A1', 'Sistem Informasi'),
('Rekayasa Perangkat Lunak', 4, 'Kamis', '08:00', '10:00', 'Ruang B2', 'Teknik Informatika'),
('Jaringan Komputer', 5, 'Jumat', '10:00', '12:00', 'Lab Jaringan', 'Teknik Informatika'),
('Basis Data', 1, 'Rabu', '08:00', '10:00', 'Lab 101', 'Sistem Informasi');

-- Absensi (beberapa data hari ini dan kemarin)
INSERT INTO absensi (mahasiswa_id, jadwal_id, tanggal, status) VALUES
(1, 1, CURDATE(), 'hadir'),
(2, 3, CURDATE(), 'hadir'),
(3, 2, CURDATE(), 'izin'),
(4, 4, CURDATE(), 'hadir'),
(5, 1, CURDATE(), 'alpa'),
(1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'hadir'),
(2, 3, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'hadir'),
(3, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'hadir');

-- Parkir
INSERT INTO parkir (plat_nomor, nama_pemilik, jenis_kendaraan, jam_masuk, jam_keluar, status) VALUES
('B 1234 AB', 'Budi Santoso', 'motor', NOW() - INTERVAL 2 HOUR, NULL, 'masuk'),
('D 5678 CD', 'Siti Rahayu', 'motor', NOW() - INTERVAL 1 HOUR, NULL, 'masuk'),
('B 9012 EF', 'Dosen Hendra', 'mobil', NOW() - INTERVAL 3 HOUR, NULL, 'masuk'),
('F 3456 GH', 'Ahmad Fauzi', 'motor', NOW() - INTERVAL 5 HOUR, NOW() - INTERVAL 1 HOUR, 'keluar'),
('D 7890 IJ', 'Rina Wulandari', 'motor', NOW() - INTERVAL 4 HOUR, NOW() - INTERVAL 30 MINUTE, 'keluar');

-- Pembayaran
INSERT INTO pembayaran (mahasiswa_id, jenis_pembayaran, jumlah, status, tanggal_tagihan, tanggal_bayar) VALUES
(1, 'UKT Semester 5', 4500000, 'lunas', '2024-08-01', '2024-08-10'),
(2, 'UKT Semester 5', 4500000, 'lunas', '2024-08-01', '2024-08-05'),
(3, 'UKT Semester 3', 4000000, 'belum_lunas', '2024-08-01', NULL),
(4, 'UKT Semester 7', 5000000, 'lunas', '2024-08-01', '2024-08-12'),
(5, 'UKT Semester 5', 4500000, 'belum_lunas', '2024-08-01', NULL),
(1, 'Biaya Praktikum', 500000, 'lunas', '2024-08-15', '2024-08-20'),
(2, 'Biaya Praktikum', 500000, 'belum_lunas', '2024-08-15', NULL);

-- Pengumuman
INSERT INTO pengumuman (judul, isi, kategori, tanggal) VALUES
('Jadwal UTS Semester Ganjil 2024/2025', 'Ujian Tengah Semester akan dilaksanakan mulai tanggal 14 Oktober 2024 hingga 26 Oktober 2024. Mahasiswa diharapkan mempersiapkan diri dengan baik dan mengecek jadwal ujian masing-masing di portal akademik.', 'akademik', CURDATE()),
('Batas Akhir Pembayaran UKT', 'Batas akhir pembayaran UKT Semester Ganjil 2024/2025 adalah tanggal 31 Agustus 2024. Mahasiswa yang belum melunasi UKT akan dikenakan sanksi akademik sesuai peraturan yang berlaku.', 'keuangan', DATE_SUB(CURDATE(), INTERVAL 2 DAY)),
('Seminar Nasional Teknologi Informasi', 'Kampus akan menyelenggarakan Seminar Nasional bertema "Transformasi Digital di Era Industry 4.0" pada tanggal 20 Oktober 2024. Pendaftaran dibuka untuk seluruh mahasiswa secara gratis.', 'kegiatan', DATE_SUB(CURDATE(), INTERVAL 3 DAY)),
('Libur Nasional', 'Diberitahukan kepada seluruh civitas akademika bahwa pada tanggal 1 Oktober 2024 (Hari Kesaktian Pancasila) tidak ada perkuliahan.', 'umum', DATE_SUB(CURDATE(), INTERVAL 5 DAY));