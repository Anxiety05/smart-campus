<?php
// ============================================================
// SMART CAMPUS SYSTEM
// File: includes/config.php
// Deskripsi: Konfigurasi koneksi database + helper functions
// ============================================================

// Pengaturan database - sesuaikan dengan konfigurasi lokal kamu
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // username MySQL kamu
define('DB_PASS', '');            // password MySQL kamu (kosong jika tidak ada)
define('DB_NAME', 'smart_campus');

// Nama aplikasi
define('APP_NAME', 'Smart Campus System');
define('APP_VERSION', '2.0.0');

// Buat koneksi ke database
$koneksi = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Cek apakah koneksi berhasil
if (!$koneksi) {
    die("
    <div style='font-family: Arial; text-align: center; margin-top: 50px; color: red;'>
        <h3>Koneksi Database Gagal!</h3>
        <p>Error: " . mysqli_connect_error() . "</p>
        <p>Pastikan MySQL sudah berjalan dan konfigurasi di <strong>includes/config.php</strong> sudah benar.</p>
    </div>
    ");
}

// Set charset agar mendukung karakter Indonesia
mysqli_set_charset($koneksi, "utf8");

// ============================================================
// Fungsi-fungsi helper yang sering dipakai
// ============================================================

// Fungsi untuk membersihkan input (mencegah SQL Injection)
function bersihkan($data) {
    global $koneksi;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return mysqli_real_escape_string($koneksi, $data);
}

// Fungsi untuk format rupiah
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Fungsi untuk redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// ============================================================
// Fungsi cek login & role
// ============================================================

// Fungsi cek apakah sudah login
function cekLogin() {
    if (!isset($_SESSION['user_id'])) {
        // Detect depth for correct redirect
        $depth = substr_count(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'])), '/');
        $prefix = ($depth > 1) ? '../' : '';
        redirect($prefix . 'index.php');
    }
}

// Fungsi cek role admin
function cekAdmin() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        redirectByRole();
    }
}

// Fungsi cek role dosen
function cekDosen() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'dosen') {
        redirectByRole();
    }
}

// Fungsi cek role mahasiswa
function cekMahasiswa() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'mahasiswa') {
        redirectByRole();
    }
}

// ============================================================
// Helper: redirect user ke dashboard sesuai role-nya
// ============================================================
function redirectByRole() {
    $role = $_SESSION['role'] ?? '';
    switch ($role) {
        case 'admin':
            redirect('/smart-campus/admin/dashboard.php');
            break;
        case 'dosen':
            redirect('/smart-campus/dosen/dashboard.php');
            break;
        case 'mahasiswa':
            redirect('/smart-campus/mahasiswa/dashboard.php');
            break;
        default:
            redirect('/smart-campus/index.php');
    }
}

// ============================================================
// Helper: ambil dosen_id dari session (untuk panel dosen)
// ============================================================
function getDosenId() {
    global $koneksi;
    if (!isset($_SESSION['user_id'])) return null;
    $uid = (int) $_SESSION['user_id'];
    $result = mysqli_query($koneksi, "SELECT id FROM dosen WHERE user_id = $uid LIMIT 1");
    if ($result && $row = mysqli_fetch_assoc($result)) {
        return (int) $row['id'];
    }
    return null;
}

// ============================================================
// Helper: ambil mahasiswa_id dari session (untuk panel mhs)
// ============================================================
function getMahasiswaId() {
    global $koneksi;
    if (!isset($_SESSION['user_id'])) return null;
    $uid = (int) $_SESSION['user_id'];
    $result = mysqli_query($koneksi, "SELECT id, nim, prodi, semester FROM mahasiswa WHERE user_id = $uid LIMIT 1");
    if ($result && $row = mysqli_fetch_assoc($result)) {
        return $row;
    }
    return null;
}

// ============================================================
// LANJUTAN: QR + TUGAS + PARKIR HELPERS
// ============================================================

/**
 * Generate secure random token
 */
function generateSecureToken($length = 40) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Generate unique token for absensi QR (with prefix)
 */
function generateAbsensiToken() {
    return 'ABS-' . strtoupper(substr(generateSecureToken(24), 0, 28));
}

/**
 * Generate unique token for parkir QR
 */
function generateParkirToken() {
    return 'PRK-' . strtoupper(substr(generateSecureToken(24), 0, 28));
}

/**
 * Pastikan direktori upload ada (idempotent)
 */
function ensureUploadDirs() {
    $dirs = [
        __DIR__ . '/../uploads',
        __DIR__ . '/../uploads/tugas_lampiran',
        __DIR__ . '/../uploads/pengumpulan',
    ];
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        // .htaccess basic protection (allow read for owner only in prod, here demo allow)
        $ht = $dir . '/.htaccess';
        if (!file_exists($ht)) {
            @file_put_contents($ht, "Options -Indexes\nDeny from all\n<Files ~ \"\.(pdf|doc|docx|zip|jpg|png|jpeg)$\">\n    Allow from all\n</Files>");
        }
    }
}

/**
 * Handle safe file upload for tugas (lampiran & pengumpulan)
 * Returns ['success' => bool, 'filename' => string|null, 'error' => string|null]
 */
function handleTugasUpload($fileInputName, $targetSubdir = 'pengumpulan', $allowed = ['pdf','doc','docx','zip','rar','jpg','jpeg','png']) {
    global $koneksi;
    ensureUploadDirs();

    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'filename' => null, 'error' => 'Tidak ada file yang diunggah.'];
    }

    $file = $_FILES[$fileInputName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'filename' => null, 'error' => 'Upload gagal (error code: ' . $file['error'] . ')'];
    }

    $maxSize = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'filename' => null, 'error' => 'Ukuran file maksimal 5MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        return ['success' => false, 'filename' => null, 'error' => 'Tipe file tidak diizinkan. (pdf, doc, docx, zip, jpg, png)'];
    }

    $base = 'tugas_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4));
    $filename = $base . '.' . $ext;

    $targetDir = __DIR__ . '/../uploads/' . ($targetSubdir === 'lampiran' ? 'tugas_lampiran' : 'pengumpulan');
    $targetPath = $targetDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => false, 'filename' => null, 'error' => 'Gagal menyimpan file ke server.'];
    }

    return ['success' => true, 'filename' => $filename, 'error' => null];
}

/**
 * Buat / buka sesi absensi QR baru (oleh dosen)
 */
function buatSesiAbsensi($jadwal_id, $dosen_id, $tanggal, $jam_mulai, $durasi_menit = 120) {
    global $koneksi;
    $jadwal_id = (int)$jadwal_id;
    $dosen_id = (int)$dosen_id;
    $tanggal = bersihkan($tanggal);
    $jam_mulai = bersihkan($jam_mulai);

    // Cek duplikat sesi aktif untuk jadwal + tanggal
    $cek = mysqli_query($koneksi, "SELECT id FROM sesi_absensi WHERE jadwal_id=$jadwal_id AND tanggal='$tanggal' AND status='dibuka' LIMIT 1");
    if ($cek && mysqli_num_rows($cek) > 0) {
        return ['success' => false, 'message' => 'Sesi absensi untuk jadwal ini sudah dibuka hari ini.', 'sesi_id' => null];
    }

    $jam_selesai = date('H:i:s', strtotime($jam_mulai . " +$durasi_menit minutes"));

    $sql = "INSERT INTO sesi_absensi (jadwal_id, dosen_id, tanggal, jam_mulai, jam_selesai, status) 
            VALUES ($jadwal_id, $dosen_id, '$tanggal', '$jam_mulai', '$jam_selesai', 'dibuka')";
    if (!mysqli_query($koneksi, $sql)) {
        return ['success' => false, 'message' => 'Gagal membuat sesi: ' . mysqli_error($koneksi), 'sesi_id' => null];
    }
    $sesi_id = mysqli_insert_id($koneksi);

    // Buat token QR
    $token = generateAbsensiToken();
    $expired = date('Y-m-d H:i:s', strtotime("+4 hours"));
    mysqli_query($koneksi, "INSERT INTO absensi_qr_tokens (sesi_absensi_id, token, expired_at) VALUES ($sesi_id, '$token', '$expired')");

    return ['success' => true, 'message' => 'Sesi absensi QR berhasil dibuka.', 'sesi_id' => $sesi_id, 'token' => $token];
}

/**
 * Tutup sesi absensi
 */
function tutupSesiAbsensi($sesi_id, $dosen_id) {
    global $koneksi;
    $sesi_id = (int)$sesi_id;
    $dosen_id = (int)$dosen_id;
    $sql = "UPDATE sesi_absensi SET status='ditutup' WHERE id=$sesi_id AND dosen_id=$dosen_id";
    return mysqli_query($koneksi, $sql);
}

/**
 * Validasi & catat absensi via QR token (oleh mahasiswa)
 * Mencegah duplikat per sesi.
 */
function prosesAbsensiQR($token, $mahasiswa_id) {
    global $koneksi;
    $token = bersihkan($token);
    $mahasiswa_id = (int)$mahasiswa_id;

    // Ambil token + sesi valid
    $q = mysqli_query($koneksi, "
        SELECT t.*, s.id as sesi_id, s.jadwal_id, s.dosen_id, s.tanggal, s.status as sesi_status, s.jam_mulai, s.jam_selesai
        FROM absensi_qr_tokens t
        JOIN sesi_absensi s ON t.sesi_absensi_id = s.id
        WHERE t.token = '$token' AND t.expired_at > NOW() LIMIT 1
    ");
    if (!$q || mysqli_num_rows($q) === 0) {
        return ['success' => false, 'message' => 'Token QR tidak valid atau sudah kadaluarsa.'];
    }
    $row = mysqli_fetch_assoc($q);

    if ($row['sesi_status'] !== 'dibuka') {
        return ['success' => false, 'message' => 'Sesi absensi sudah ditutup.'];
    }

    $jadwal_id = (int)$row['jadwal_id'];
    $sesi_id = (int)$row['sesi_id'];
    $tanggal = $row['tanggal'];

    // Cek mahasiswa valid untuk prodi jadwal ini
    $mhs = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT prodi FROM mahasiswa WHERE id=$mahasiswa_id"));
    $jdwl = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT prodi FROM jadwal WHERE id=$jadwal_id"));
    if (!$mhs || !$jdwl || $mhs['prodi'] !== $jdwl['prodi']) {
        return ['success' => false, 'message' => 'Anda tidak terdaftar pada mata kuliah/jadwal ini.'];
    }

    // Cegah absensi ganda pada sesi yang sama
    $cek = mysqli_query($koneksi, "SELECT id FROM absensi WHERE mahasiswa_id=$mahasiswa_id AND sesi_absensi_id=$sesi_id LIMIT 1");
    if ($cek && mysqli_num_rows($cek) > 0) {
        return ['success' => false, 'message' => 'Anda sudah melakukan absensi untuk sesi ini.'];
    }

    // Cek juga hindari duplikat manual pada tanggal yang sama (opsional longgar)
    $cek2 = mysqli_query($koneksi, "SELECT id FROM absensi WHERE mahasiswa_id=$mahasiswa_id AND jadwal_id=$jadwal_id AND tanggal='$tanggal' LIMIT 1");
    if ($cek2 && mysqli_num_rows($cek2) > 0) {
        // Update existing ke hadir via QR
        $upd = "UPDATE absensi SET status='hadir', metode='qr', sesi_absensi_id=$sesi_id, waktu_absen=NOW(), keterangan=CONCAT(COALESCE(keterangan,''),' [QR]') WHERE mahasiswa_id=$mahasiswa_id AND jadwal_id=$jadwal_id AND tanggal='$tanggal'";
        mysqli_query($koneksi, $upd);
        return ['success' => true, 'message' => 'Absensi berhasil diperbarui via QR (sudah tercatat sebelumnya).'];
    }

    // Insert baru
    $sql = "INSERT INTO absensi (mahasiswa_id, jadwal_id, sesi_absensi_id, tanggal, status, metode, waktu_absen, keterangan) 
            VALUES ($mahasiswa_id, $jadwal_id, $sesi_id, '$tanggal', 'hadir', 'qr', NOW(), 'Absen via QR')";
    if (mysqli_query($koneksi, $sql)) {
        return ['success' => true, 'message' => 'Absensi QR berhasil dicatat sebagai HADIR.'];
    }
    return ['success' => false, 'message' => 'Gagal menyimpan absensi.'];
}

/**
 * Ambil sesi absensi yang sedang dibuka untuk prodi mahasiswa hari ini
 */
function getOpenSesiForMahasiswa($mahasiswa_id) {
    global $koneksi;
    $mhs = getMahasiswaId(); // reuse, but use param
    if (!$mhs) return [];
    // Use passed id
    $prodi = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT prodi FROM mahasiswa WHERE id=".(int)$mahasiswa_id))['prodi'] ?? '';
    if (!$prodi) return [];

    $sql = "
        SELECT s.*, j.mata_kuliah, j.ruangan, d.nama as nama_dosen, t.token
        FROM sesi_absensi s
        JOIN jadwal j ON s.jadwal_id = j.id
        LEFT JOIN dosen d ON s.dosen_id = d.id
        LEFT JOIN absensi_qr_tokens t ON t.sesi_absensi_id = s.id AND t.expired_at > NOW()
        WHERE j.prodi = '$prodi' AND s.tanggal = CURDATE() AND s.status = 'dibuka'
        ORDER BY s.jam_mulai ASC
    ";
    $res = mysqli_query($koneksi, $sql);
    $list = [];
    while ($r = mysqli_fetch_assoc($res)) $list[] = $r;
    return $list;
}

/**
 * Ambil / buat token parkir aktif untuk mahasiswa (satu token utama)
 */
function getOrCreateParkirToken($mahasiswa_id, $kendaraan_id = null) {
    global $koneksi;
    $mahasiswa_id = (int)$mahasiswa_id;
    $kendaraan_id = $kendaraan_id ? (int)$kendaraan_id : null;

    // Cek token aktif
    $whereKend = $kendaraan_id ? "AND kendaraan_id = $kendaraan_id" : "";
    $q = mysqli_query($koneksi, "SELECT * FROM parkir_qr_tokens WHERE mahasiswa_id=$mahasiswa_id $whereKend AND status='aktif' ORDER BY created_at DESC LIMIT 1");
    if ($q && $row = mysqli_fetch_assoc($q)) {
        return $row;
    }

    // Buat baru
    $token = generateParkirToken();
    $sql = "INSERT INTO parkir_qr_tokens (mahasiswa_id, kendaraan_id, token, status) VALUES ($mahasiswa_id, " . ($kendaraan_id ?: 'NULL') . ", '$token', 'aktif')";
    if (mysqli_query($koneksi, $sql)) {
        $id = mysqli_insert_id($koneksi);
        return ['id' => $id, 'mahasiswa_id' => $mahasiswa_id, 'kendaraan_id' => $kendaraan_id, 'token' => $token, 'status' => 'aktif'];
    }
    return null;
}

/**
 * Proses scan QR parkir masuk (simulasi / gate)
 */
function prosesParkirMasukQR($token, $gate_id = 1) {
    global $koneksi;
    $token = bersihkan($token);
    $gate_id = (int)$gate_id;

    $q = mysqli_query($koneksi, "
        SELECT t.*, m.id as mhs_id, m.nama, k.plat_nomor, k.jenis_kendaraan 
        FROM parkir_qr_tokens t
        JOIN mahasiswa m ON t.mahasiswa_id = m.id
        LEFT JOIN kendaraan k ON t.kendaraan_id = k.id
        WHERE t.token='$token' AND t.status='aktif' LIMIT 1
    ");
    if (!$q || mysqli_num_rows($q) === 0) {
        logGate($gate_id, null, null, null, 'scan_masuk', 'gagal', 'Token parkir tidak valid');
        return ['success' => false, 'message' => 'Token QR parkir tidak valid atau nonaktif.'];
    }
    $t = mysqli_fetch_assoc($q);
    $mhs_id = (int)$t['mahasiswa_id'];
    $k_id = $t['kendaraan_id'] ? (int)$t['kendaraan_id'] : null;
    $plat = $t['plat_nomor'] ?? 'Tanpa Plat';

    // Cek apakah masih ada parkir aktif (belum keluar)
    $cek = mysqli_query($koneksi, "SELECT id FROM parkir WHERE mahasiswa_id=$mhs_id AND status='masuk' LIMIT 1");
    if ($cek && mysqli_num_rows($cek) > 0) {
        logGate($gate_id, $mhs_id, $k_id, null, 'scan_masuk', 'gagal', 'Kendaraan masih terparkir (belum keluar)');
        return ['success' => false, 'message' => 'Anda masih memiliki kendaraan yang sedang parkir. Silakan scan keluar terlebih dahulu.'];
    }

    // Catat masuk
    $sql = "INSERT INTO parkir (mahasiswa_id, kendaraan_id, plat_nomor, nama_pemilik, jenis_kendaraan, jam_masuk, status, metode, gate_masuk_id) 
            VALUES ($mhs_id, " . ($k_id ?: 'NULL') . ", '$plat', '" . bersihkan($t['nama']) . "', '" . ($t['jenis_kendaraan'] ?? 'motor') . "', NOW(), 'masuk', 'qr', $gate_id)";
    if (mysqli_query($koneksi, $sql)) {
        $parkir_id = mysqli_insert_id($koneksi);
        logGate($gate_id, $mhs_id, $k_id, $parkir_id, 'scan_masuk', 'berhasil', 'QR valid - palang dibuka');
        return ['success' => true, 'message' => 'Berhasil masuk parkir. Palang dibuka (simulasi).', 'parkir_id' => $parkir_id];
    }
    return ['success' => false, 'message' => 'Gagal mencatat parkir masuk.'];
}

/**
 * Proses scan QR parkir keluar
 */
function prosesParkirKeluarQR($token, $gate_id = 2) {
    global $koneksi;
    $token = bersihkan($token);
    $gate_id = (int)$gate_id;

    $q = mysqli_query($koneksi, "
        SELECT t.mahasiswa_id, t.kendaraan_id, p.id as parkir_id 
        FROM parkir_qr_tokens t
        JOIN parkir p ON p.mahasiswa_id = t.mahasiswa_id AND p.status='masuk'
        WHERE t.token='$token' AND t.status='aktif' LIMIT 1
    ");
    if (!$q || mysqli_num_rows($q) === 0) {
        logGate($gate_id, null, null, null, 'scan_keluar', 'gagal', 'Tidak ada sesi parkir aktif atau token salah');
        return ['success' => false, 'message' => 'Tidak ditemukan sesi parkir aktif untuk token ini.'];
    }
    $row = mysqli_fetch_assoc($q);
    $mhs_id = (int)$row['mahasiswa_id'];
    $k_id = $row['kendaraan_id'] ? (int)$row['kendaraan_id'] : null;
    $parkir_id = (int)$row['parkir_id'];

    $sql = "UPDATE parkir SET jam_keluar=NOW(), status='keluar', gate_keluar_id=$gate_id WHERE id=$parkir_id";
    if (mysqli_query($koneksi, $sql)) {
        logGate($gate_id, $mhs_id, $k_id, $parkir_id, 'scan_keluar', 'berhasil', 'QR valid - keluar & palang dibuka');
        return ['success' => true, 'message' => 'Berhasil keluar parkir. Terima kasih.', 'parkir_id' => $parkir_id];
    }
    return ['success' => false, 'message' => 'Gagal update data keluar.'];
}

function logGate($gate_id, $mhs_id, $k_id, $parkir_id, $aksi, $hasil, $keterangan = '') {
    global $koneksi;
    $gate_id = $gate_id ? (int)$gate_id : 'NULL';
    $mhs_id = $mhs_id ? (int)$mhs_id : 'NULL';
    $k_id = $k_id ? (int)$k_id : 'NULL';
    $parkir_id = $parkir_id ? (int)$parkir_id : 'NULL';
    $aksi = bersihkan($aksi);
    $hasil = bersihkan($hasil);
    $ket = bersihkan($keterangan);
    mysqli_query($koneksi, "INSERT INTO gate_logs (gate_device_id, mahasiswa_id, kendaraan_id, parkir_id, aksi, hasil, keterangan) 
                            VALUES ($gate_id, $mhs_id, $k_id, $parkir_id, '$aksi', '$hasil', '$ket')");
}

/**
 * =====================================================
 * FLIPPED QR ATTENDANCE FLOW (Mahasiswa shows QR → Dosen scans)
 * =====================================================
 */

/**
 * Mahasiswa generates a personal QR token for a specific jadwal on today.
 * Returns the token string.
 */
function generateStudentAbsensiQR($mahasiswa_id, $jadwal_id) {
    global $koneksi;
    $mahasiswa_id = (int)$mahasiswa_id;
    $jadwal_id = (int)$jadwal_id;
    $tanggal = date('Y-m-d');

    // Cek apakah sudah ada token valid hari ini untuk jadwal ini
    $q = mysqli_query($koneksi, "
        SELECT token FROM student_absensi_tokens 
        WHERE mahasiswa_id = $mahasiswa_id 
          AND jadwal_id = $jadwal_id 
          AND tanggal = '$tanggal' 
          AND (used_at IS NULL OR used_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE))
          AND expired_at > NOW()
        ORDER BY created_at DESC LIMIT 1
    ");
    if ($q && $row = mysqli_fetch_assoc($q)) {
        return $row['token'];
    }

    // Generate new token
    $token = 'MHS-' . strtoupper(bin2hex(random_bytes(12)));
    $expired = date('Y-m-d H:i:s', strtotime('+3 hours'));

    $sql = "INSERT INTO student_absensi_tokens (mahasiswa_id, jadwal_id, token, tanggal, expired_at) 
            VALUES ($mahasiswa_id, $jadwal_id, '$token', '$tanggal', '$expired')";
    if (mysqli_query($koneksi, $sql)) {
        return $token;
    }
    return null;
}

/**
 * Dosen scans student's QR token.
 * Validates and records attendance for the given jadwal.
 */
function prosesScanQRMahasiswa($token, $dosen_id, $jadwal_id) {
    global $koneksi;
    $token = bersihkan($token);
    $dosen_id = (int)$dosen_id;
    $jadwal_id = (int)$jadwal_id;

    // Ambil token + mahasiswa
    $q = mysqli_query($koneksi, "
        SELECT s.*, m.id as mhs_id, m.nama as mhs_nama, m.prodi as mhs_prodi,
               j.prodi as jadwal_prodi
        FROM student_absensi_tokens s
        JOIN mahasiswa m ON s.mahasiswa_id = m.id
        JOIN jadwal j ON s.jadwal_id = j.id
        WHERE s.token = '$token' 
          AND s.expired_at > NOW()
          AND s.used_at IS NULL
        LIMIT 1
    ");

    if (!$q || mysqli_num_rows($q) === 0) {
        return ['success' => false, 'message' => 'QR tidak valid, sudah kadaluarsa, atau sudah digunakan.'];
    }

    $data = mysqli_fetch_assoc($q);

    // Validasi kepemilikan jadwal oleh dosen
    $cekJadwal = mysqli_query($koneksi, "SELECT id FROM jadwal WHERE id = $jadwal_id AND dosen_id = $dosen_id LIMIT 1");
    if (mysqli_num_rows($cekJadwal) === 0) {
        return ['success' => false, 'message' => 'Jadwal ini bukan milik Anda.'];
    }

    // Validasi prodi match (student harus ambil matkul dari prodi yang sama)
    if ($data['mhs_prodi'] !== $data['jadwal_prodi']) {
        return ['success' => false, 'message' => 'Mahasiswa ini tidak terdaftar pada mata kuliah tersebut.'];
    }

    $mhs_id = (int)$data['mhs_id'];
    $tanggal = $data['tanggal'];

    // Cek apakah sudah absen hari ini untuk jadwal ini
    $cekAbsen = mysqli_query($koneksi, "
        SELECT id FROM absensi 
        WHERE mahasiswa_id = $mhs_id AND jadwal_id = $jadwal_id AND tanggal = '$tanggal' 
        LIMIT 1
    ");
    if (mysqli_num_rows($cekAbsen) > 0) {
        // Tandai token sebagai used juga
        mysqli_query($koneksi, "UPDATE student_absensi_tokens SET used_at = NOW() WHERE token = '$token'");
        return ['success' => true, 'message' => $data['mhs_nama'] . ' sudah tercatat hadir sebelumnya.', 'already' => true];
    }

    // Catat absensi
    $insert = "INSERT INTO absensi (mahasiswa_id, jadwal_id, tanggal, status, metode, waktu_absen, keterangan) 
               VALUES ($mhs_id, $jadwal_id, '$tanggal', 'hadir', 'qr', NOW(), 'Absen via QR Mahasiswa (dosen scan)')";
    if (mysqli_query($koneksi, $insert)) {
        // Tandai token sudah digunakan
        mysqli_query($koneksi, "UPDATE student_absensi_tokens SET used_at = NOW() WHERE token = '$token'");
        return ['success' => true, 'message' => $data['mhs_nama'] . ' berhasil dicatat HADIR.', 'mahasiswa' => $data['mhs_nama']];
    }

    return ['success' => false, 'message' => 'Gagal menyimpan absensi.'];
}

/**
 * Ambil daftar jadwal hari ini untuk mahasiswa (untuk generate QR)
 */
function getJadwalHariIniForMahasiswa($mahasiswa_id) {
    global $koneksi;
    $mahasiswa_id = (int)$mahasiswa_id;
    $prodi = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT prodi FROM mahasiswa WHERE id=$mahasiswa_id"))['prodi'] ?? '';
    if (!$prodi) return [];

    $hari_indo = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $hari = $hari_indo[date('N')];

    $sql = "
        SELECT j.*, d.nama as nama_dosen
        FROM jadwal j
        LEFT JOIN dosen d ON j.dosen_id = d.id
        WHERE j.prodi = '$prodi' AND j.hari = '$hari'
        ORDER BY j.jam_mulai ASC
    ";
    $res = mysqli_query($koneksi, $sql);
    $list = [];
    while ($row = mysqli_fetch_assoc($res)) $list[] = $row;
    return $list;
}

/**
 * Ambil daftar kendaraan mahasiswa + status parkir aktif
 */
function getKendaraanWithParkirStatus($mahasiswa_id) {
    global $koneksi;
    $mahasiswa_id = (int)$mahasiswa_id;
    $sql = "
        SELECT k.*, 
               (SELECT status FROM parkir WHERE kendaraan_id = k.id AND status='masuk' LIMIT 1) as parkir_status,
               (SELECT id FROM parkir WHERE kendaraan_id = k.id AND status='masuk' LIMIT 1) as parkir_id_aktif
        FROM kendaraan k 
        WHERE k.mahasiswa_id = $mahasiswa_id AND k.status='aktif'
        ORDER BY k.created_at DESC
    ";
    $res = mysqli_query($koneksi, $sql);
    $out = [];
    while ($r = mysqli_fetch_assoc($res)) $out[] = $r;
    return $out;
}

/**
 * Helper aman untuk menambah kolom jika belum ada.
 * Mencegah error "Duplicate column name" pada bootstrap.
 */
function addColumnIfNotExists($table, $columnSql) {
    global $koneksi;
    if (preg_match('/ADD\s+COLUMN\s+`?(\w+)`?/i', $columnSql, $matches)) {
        $colName = $matches[1];
        $check = @mysqli_query($koneksi, "SHOW COLUMNS FROM `$table` LIKE '$colName'");
        if ($check && mysqli_num_rows($check) > 0) {
            return true; // sudah ada
        }
    }
    return @mysqli_query($koneksi, "ALTER TABLE `$table` $columnSql");
}

/**
 * Bootstrap schema tambahan (aman dipanggil berkali-kali)
 * Memastikan tidak error meski migration belum dijalankan manual.
 */
function ensureLanjutanSchema() {
    global $koneksi;
    // Tabel-tabel kunci (CREATE IF NOT EXISTS)
    $creates = [
        "CREATE TABLE IF NOT EXISTS sesi_absensi (
            id INT AUTO_INCREMENT PRIMARY KEY,
            jadwal_id INT NOT NULL,
            dosen_id INT NOT NULL,
            tanggal DATE NOT NULL,
            jam_mulai TIME NOT NULL,
            jam_selesai TIME,
            status ENUM('dibuka','ditutup') DEFAULT 'dibuka',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS absensi_qr_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            sesi_absensi_id INT NOT NULL,
            token VARCHAR(64) NOT NULL UNIQUE,
            expired_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS tugas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            dosen_id INT NOT NULL,
            jadwal_id INT NOT NULL,
            judul VARCHAR(200) NOT NULL,
            deskripsi TEXT,
            file_lampiran VARCHAR(255),
            deadline DATETIME NOT NULL,
            status ENUM('aktif','nonaktif') DEFAULT 'aktif',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS pengumpulan_tugas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tugas_id INT NOT NULL,
            mahasiswa_id INT NOT NULL,
            file_tugas VARCHAR(255) NOT NULL,
            catatan_mahasiswa TEXT,
            waktu_upload DATETIME DEFAULT CURRENT_TIMESTAMP,
            status ENUM('dikumpulkan','terlambat') DEFAULT 'dikumpulkan',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_p (tugas_id, mahasiswa_id)
        )",
        "CREATE TABLE IF NOT EXISTS nilai (
            id INT AUTO_INCREMENT PRIMARY KEY,
            pengumpulan_tugas_id INT NOT NULL,
            dosen_id INT NOT NULL,
            nilai DECIMAL(5,2) NOT NULL,
            feedback TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_n (pengumpulan_tugas_id)
        )",
        "CREATE TABLE IF NOT EXISTS kendaraan (
            id INT AUTO_INCREMENT PRIMARY KEY,
            mahasiswa_id INT NOT NULL,
            plat_nomor VARCHAR(20) NOT NULL,
            jenis_kendaraan ENUM('motor','mobil') DEFAULT 'motor',
            status ENUM('aktif','nonaktif') DEFAULT 'aktif',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_k (mahasiswa_id, plat_nomor)
        )",
        "CREATE TABLE IF NOT EXISTS parkir_qr_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            mahasiswa_id INT NOT NULL,
            kendaraan_id INT,
            token VARCHAR(64) NOT NULL UNIQUE,
            status ENUM('aktif','nonaktif') DEFAULT 'aktif',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS gate_devices (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama_gate VARCHAR(100),
            lokasi VARCHAR(100),
            tipe ENUM('masuk','keluar'),
            status ENUM('online','offline') DEFAULT 'online',
            last_seen DATETIME,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS gate_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            gate_device_id INT,
            mahasiswa_id INT,
            kendaraan_id INT,
            parkir_id INT,
            aksi ENUM('scan_masuk','scan_keluar','buka_manual'),
            hasil ENUM('berhasil','gagal'),
            keterangan VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        // Student-generated QR for attendance (flipped flow: mhs shows QR → dosen scans)
        "CREATE TABLE IF NOT EXISTS student_absensi_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            mahasiswa_id INT NOT NULL,
            jadwal_id INT NOT NULL,
            token VARCHAR(64) NOT NULL UNIQUE,
            tanggal DATE NOT NULL,
            expired_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE,
            FOREIGN KEY (jadwal_id) REFERENCES jadwal(id) ON DELETE CASCADE
        )"
    ];

    foreach ($creates as $c) {
        @mysqli_query($koneksi, $c);
    }

    // Absensi columns (menggunakan helper global yang aman)
    addColumnIfNotExists('absensi', "ADD COLUMN sesi_absensi_id INT NULL AFTER jadwal_id");
    addColumnIfNotExists('absensi', "ADD COLUMN metode ENUM('qr','manual') DEFAULT 'manual' AFTER status");
    addColumnIfNotExists('absensi', "ADD COLUMN waktu_absen DATETIME NULL AFTER keterangan");

    // Parkir columns
    addColumnIfNotExists('parkir', "ADD COLUMN mahasiswa_id INT NULL AFTER id");
    addColumnIfNotExists('parkir', "ADD COLUMN kendaraan_id INT NULL AFTER mahasiswa_id");
    addColumnIfNotExists('parkir', "ADD COLUMN metode ENUM('qr','manual') DEFAULT 'manual' AFTER status");
    addColumnIfNotExists('parkir', "ADD COLUMN gate_masuk_id INT NULL AFTER metode");
    addColumnIfNotExists('parkir', "ADD COLUMN gate_keluar_id INT NULL AFTER gate_masuk_id");

    // Nilai table: pastikan ada updated_at (beberapa query dan UPDATE menggunakannya)
    addColumnIfNotExists('nilai', "ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");

    // Student absensi QR tokens table columns (if table existed before)
    addColumnIfNotExists('student_absensi_tokens', "ADD COLUMN used_at DATETIME NULL AFTER expired_at");

    // Seed gates jika kosong
    $cnt = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM gate_devices"))['c'] ?? 0;
    if ($cnt == 0) {
        @mysqli_query($koneksi, "INSERT INTO gate_devices (nama_gate, lokasi, tipe) VALUES 
            ('Gate Masuk Utama','Gerbang Depan','masuk'),
            ('Gate Keluar Utama','Gerbang Depan','keluar')");
    }

    ensureUploadDirs();
}

// Panggil bootstrap otomatis (aman, dibungkus try-catch supaya error schema tidak meledakkan seluruh aplikasi)
try {
    ensureLanjutanSchema();
} catch (Throwable $e) {
    // Jangan hentikan eksekusi halaman hanya karena masalah schema minor
    // Di production sebaiknya log error ini
    // error_log("ensureLanjutanSchema error: " . $e->getMessage());
}
?>