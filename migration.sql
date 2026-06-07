-- ============================================================
-- SMART CAMPUS SYSTEM - Migration SQL
-- Jalankan di phpMyAdmin setelah database.sql
-- Menambahkan role 'dosen' dan linking user accounts
-- ============================================================

USE smart_campus;

-- ============================================================
-- 1. Alter users table: tambah role 'dosen'
-- ============================================================
ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'dosen', 'mahasiswa') NOT NULL DEFAULT 'mahasiswa';

-- ============================================================
-- 2. Tambah kolom user_id di tabel dosen
-- ============================================================
ALTER TABLE dosen ADD COLUMN user_id INT DEFAULT NULL AFTER mata_kuliah;
ALTER TABLE dosen ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

-- ============================================================
-- 3. Insert user accounts untuk dosen (password: dosen123)
-- ============================================================
INSERT INTO users (username, password, role, nama) VALUES
('dosen001', MD5('dosen123'), 'dosen', 'Dr. Ir. Hendra Wijaya, M.T.'),
('dosen002', MD5('dosen123'), 'dosen', 'Prof. Dr. Suryani, M.Kom.'),
('dosen003', MD5('dosen123'), 'dosen', 'Drs. Bambang Kurniawan, M.Si.'),
('dosen004', MD5('dosen123'), 'dosen', 'Dr. Lestari Dewi, M.T.'),
('dosen005', MD5('dosen123'), 'dosen', 'Ir. Agus Purnomo, M.Kom.');

-- ============================================================
-- 4. Link dosen records ke user accounts
-- ============================================================
UPDATE dosen d
JOIN users u ON u.nama = d.nama AND u.role = 'dosen'
SET d.user_id = u.id;
