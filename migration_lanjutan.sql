-- ============================================================
-- SMART CAMPUS - LANJUTAN MIGRATION (Full Features)
-- Absensi QR, Tugas & Nilai, Parkir QR + Gate
-- Jalankan SETELAH database.sql dan migration.sql
-- Gunakan phpMyAdmin > Import atau mysql CLI
-- ============================================================

USE smart_campus;

-- ============================================================
-- 1. TABEL: sesi_absensi (Dosen buka sesi QR per jadwal)
-- ============================================================
CREATE TABLE IF NOT EXISTS sesi_absensi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jadwal_id INT NOT NULL,
    dosen_id INT NOT NULL,
    tanggal DATE NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME,
    status ENUM('dibuka', 'ditutup') DEFAULT 'dibuka',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (jadwal_id) REFERENCES jadwal(id) ON DELETE CASCADE,
    FOREIGN KEY (dosen_id) REFERENCES dosen(id) ON DELETE CASCADE,
    INDEX (jadwal_id, tanggal),
    INDEX (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 2. TABEL: absensi_qr_tokens (Token unik untuk sesi)
-- ============================================================
CREATE TABLE IF NOT EXISTS absensi_qr_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sesi_absensi_id INT NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    expired_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sesi_absensi_id) REFERENCES sesi_absensi(id) ON DELETE CASCADE,
    INDEX (token),
    INDEX (expired_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 3. UPDATE TABEL absensi (kolom baru untuk QR + metode)
-- ============================================================
-- Tambah kolom jika belum ada (aman untuk rerun manual)
ALTER TABLE absensi 
    ADD COLUMN IF NOT EXISTS sesi_absensi_id INT NULL AFTER jadwal_id,
    ADD COLUMN IF NOT EXISTS metode ENUM('qr', 'manual') DEFAULT 'manual' AFTER status,
    ADD COLUMN IF NOT EXISTS waktu_absen DATETIME NULL AFTER keterangan;

-- Tambah foreign key jika belum (abaikan error jika sudah ada)
-- MySQL tidak punya "ADD FK IF NOT EXISTS", jadi diabaikan jika duplicate
ALTER TABLE absensi ADD FOREIGN KEY (sesi_absensi_id) REFERENCES sesi_absensi(id) ON DELETE SET NULL;

-- ============================================================
-- 4. TABEL: tugas (Dosen buat tugas per jadwal/mk)
-- ============================================================
CREATE TABLE IF NOT EXISTS tugas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dosen_id INT NOT NULL,
    jadwal_id INT NOT NULL,
    judul VARCHAR(200) NOT NULL,
    deskripsi TEXT,
    file_lampiran VARCHAR(255) NULL,
    deadline DATETIME NOT NULL,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (dosen_id) REFERENCES dosen(id) ON DELETE CASCADE,
    FOREIGN KEY (jadwal_id) REFERENCES jadwal(id) ON DELETE CASCADE,
    INDEX (jadwal_id),
    INDEX (deadline)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 5. TABEL: pengumpulan_tugas (Mahasiswa upload)
-- ============================================================
CREATE TABLE IF NOT EXISTS pengumpulan_tugas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tugas_id INT NOT NULL,
    mahasiswa_id INT NOT NULL,
    file_tugas VARCHAR(255) NOT NULL,
    catatan_mahasiswa TEXT,
    waktu_upload DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('dikumpulkan', 'terlambat') DEFAULT 'dikumpulkan',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tugas_id) REFERENCES tugas(id) ON DELETE CASCADE,
    FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE,
    UNIQUE KEY unique_pengumpulan (tugas_id, mahasiswa_id),
    INDEX (mahasiswa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 6. TABEL: nilai (Dosen beri nilai + feedback)
-- ============================================================
CREATE TABLE IF NOT EXISTS nilai (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pengumpulan_tugas_id INT NOT NULL,
    dosen_id INT NOT NULL,
    nilai DECIMAL(5,2) NOT NULL CHECK (nilai >= 0 AND nilai <= 100),
    feedback TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pengumpulan_tugas_id) REFERENCES pengumpulan_tugas(id) ON DELETE CASCADE,
    FOREIGN KEY (dosen_id) REFERENCES dosen(id) ON DELETE CASCADE,
    UNIQUE KEY unique_nilai (pengumpulan_tugas_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 7. TABEL: kendaraan (Mahasiswa daftar kendaraan untuk parkir QR)
-- ============================================================
CREATE TABLE IF NOT EXISTS kendaraan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mahasiswa_id INT NOT NULL,
    plat_nomor VARCHAR(20) NOT NULL,
    jenis_kendaraan ENUM('motor', 'mobil') DEFAULT 'motor',
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE,
    UNIQUE KEY unique_plat (mahasiswa_id, plat_nomor),
    INDEX (mahasiswa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 8. TABEL: parkir_qr_tokens (Token QR parkir mahasiswa)
-- ============================================================
CREATE TABLE IF NOT EXISTS parkir_qr_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mahasiswa_id INT NOT NULL,
    kendaraan_id INT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    expired_at DATETIME NULL,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE,
    FOREIGN KEY (kendaraan_id) REFERENCES kendaraan(id) ON DELETE SET NULL,
    INDEX (token),
    INDEX (mahasiswa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 9. UPDATE TABEL parkir (kolom baru untuk QR + gate)
-- ============================================================
ALTER TABLE parkir
    ADD COLUMN IF NOT EXISTS mahasiswa_id INT NULL AFTER id,
    ADD COLUMN IF NOT EXISTS kendaraan_id INT NULL AFTER mahasiswa_id,
    ADD COLUMN IF NOT EXISTS metode ENUM('qr', 'manual') DEFAULT 'manual' AFTER status,
    ADD COLUMN IF NOT EXISTS gate_masuk_id INT NULL AFTER metode,
    ADD COLUMN IF NOT EXISTS gate_keluar_id INT NULL AFTER gate_masuk_id;

ALTER TABLE parkir ADD FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE SET NULL;
ALTER TABLE parkir ADD FOREIGN KEY (kendaraan_id) REFERENCES kendaraan(id) ON DELETE SET NULL;

-- ============================================================
-- 10. TABEL: gate_devices (Simulasi perangkat palang)
-- ============================================================
CREATE TABLE IF NOT EXISTS gate_devices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_gate VARCHAR(100) NOT NULL,
    lokasi VARCHAR(100),
    tipe ENUM('masuk', 'keluar') NOT NULL,
    status ENUM('online', 'offline') DEFAULT 'online',
    last_seen DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed default gates
INSERT IGNORE INTO gate_devices (id, nama_gate, lokasi, tipe, status) VALUES
(1, 'Gate Masuk Utama', 'Gerbang Depan', 'masuk', 'online'),
(2, 'Gate Keluar Utama', 'Gerbang Depan', 'keluar', 'online'),
(3, 'Gate Masuk Belakang', 'Parkir Belakang', 'masuk', 'online'),
(4, 'Gate Keluar Belakang', 'Parkir Belakang', 'keluar', 'online');

-- ============================================================
-- 11. TABEL: gate_logs (Semua scan & aksi palang)
-- ============================================================
CREATE TABLE IF NOT EXISTS gate_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    gate_device_id INT NULL,
    mahasiswa_id INT NULL,
    kendaraan_id INT NULL,
    parkir_id INT NULL,
    aksi ENUM('scan_masuk', 'scan_keluar', 'buka_manual') NOT NULL,
    hasil ENUM('berhasil', 'gagal') NOT NULL,
    keterangan VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (gate_device_id) REFERENCES gate_devices(id) ON DELETE SET NULL,
    FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE SET NULL,
    FOREIGN KEY (kendaraan_id) REFERENCES kendaraan(id) ON DELETE SET NULL,
    FOREIGN KEY (parkir_id) REFERENCES parkir(id) ON DELETE SET NULL,
    INDEX (created_at),
    INDEX (hasil)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 12. DATA DUMMY TAMBAHAN (opsional, aman)
-- ============================================================

-- Sample kendaraan untuk beberapa mahasiswa
INSERT IGNORE INTO kendaraan (mahasiswa_id, plat_nomor, jenis_kendaraan, status) VALUES
(1, 'B 1234 AB', 'motor', 'aktif'),
(2, 'D 5678 CD', 'motor', 'aktif'),
(3, 'B 9012 EF', 'mobil', 'aktif'),
(4, 'F 3456 GH', 'motor', 'aktif'),
(5, 'D 7890 IJ', 'motor', 'aktif');

-- Sample parkir_qr_tokens (akan di-generate ulang via app juga)
-- Token contoh (di production generate random)
INSERT IGNORE INTO parkir_qr_tokens (mahasiswa_id, kendaraan_id, token, status) VALUES
(1, 1, 'PARK-QR-MHS1-TOKENDEMO1234567890ABCDEF', 'aktif'),
(2, 2, 'PARK-QR-MHS2-TOKENDEMO1234567890ABCDEF', 'aktif'),
(3, 3, 'PARK-QR-MHS3-TOKENDEMO1234567890ABCDEF', 'aktif');

-- Sample sesi absensi + token (untuk testing cepat)
-- (Akan dibuat otomatis lewat UI dosen, ini hanya contoh)
INSERT IGNORE INTO sesi_absensi (jadwal_id, dosen_id, tanggal, jam_mulai, jam_selesai, status) 
SELECT j.id, j.dosen_id, CURDATE(), j.jam_mulai, j.jam_selesai, 'dibuka'
FROM jadwal j LIMIT 3;

-- Buat token QR untuk sesi contoh (jika ada)
INSERT IGNORE INTO absensi_qr_tokens (sesi_absensi_id, token, expired_at)
SELECT s.id, CONCAT('ABS-QR-', LPAD(s.id,6,'0'), '-DEMO', UNIX_TIMESTAMP()), DATE_ADD(NOW(), INTERVAL 4 HOUR)
FROM sesi_absensi s
WHERE s.status = 'dibuka' LIMIT 3;

-- ============================================================
-- SELESAI MIGRASI
-- Setelah import, pastikan folder uploads/ ada (dibuat otomatis oleh app)
-- ============================================================
SELECT 'Migration lanjutan selesai. Tabel QR, Tugas, Parkir, Gate siap.' AS status;