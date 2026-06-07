<?php
session_start();
require_once '../includes/config.php';

header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Check admin login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Unauthorized access"]);
    exit;
}

/** @var mysqli $koneksi */

// Total mahasiswa
$total_mhs = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM mahasiswa"))['total'];

// Total dosen
$total_dosen = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM dosen"))['total'];

// Total absensi HARI INI
$total_absensi_hari_ini = mysqli_fetch_assoc(mysqli_query($koneksi, 
    "SELECT COUNT(*) as total FROM absensi WHERE tanggal = CURDATE()"))['total'];

// Total kendaraan parkir yang sedang masuk
$total_parkir = mysqli_fetch_assoc(mysqli_query($koneksi, 
    "SELECT COUNT(*) as total FROM parkir WHERE status = 'masuk'"))['total'];

// Total pembayaran (yang sudah lunas)
$total_bayar = mysqli_fetch_assoc(mysqli_query($koneksi, 
    "SELECT SUM(jumlah) as total FROM pembayaran WHERE status = 'lunas'"))['total'];

// Data untuk tabel absensi terbaru
$absensi_res = mysqli_query($koneksi, "
    SELECT a.*, m.nama as nama_mhs, m.nim, j.mata_kuliah
    FROM absensi a
    JOIN mahasiswa m ON a.mahasiswa_id = m.id
    LEFT JOIN jadwal j ON a.jadwal_id = j.id
    ORDER BY a.created_at DESC
    LIMIT 6
");
$absensi_terbaru = [];
while ($row = mysqli_fetch_assoc($absensi_res)) {
    $absensi_terbaru[] = $row;
}

// Data pengumuman terbaru
$pengumuman_res = mysqli_query($koneksi, "
    SELECT * FROM pengumuman 
    ORDER BY tanggal DESC 
    LIMIT 4
");
$pengumuman_terbaru = [];
while ($row = mysqli_fetch_assoc($pengumuman_res)) {
    $pengumuman_terbaru[] = $row;
}

echo json_encode([
    "success" => true,
    "stats" => [
        "total_mahasiswa" => intval($total_mhs),
        "total_dosen" => intval($total_dosen),
        "total_absensi_hari_ini" => intval($total_absensi_hari_ini),
        "total_parkir" => intval($total_parkir),
        "total_pembayaran_lunas" => floatval($total_bayar ?? 0)
    ],
    "absensi_terbaru" => $absensi_terbaru,
    "pengumuman_terbaru" => $pengumuman_terbaru
]);
