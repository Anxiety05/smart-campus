<?php
session_start();
require_once '../includes/config.php';

header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if (!isset($_SESSION['role'])) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Unauthorized access"]);
    exit;
}

/** @var mysqli $koneksi */
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $cari = isset($_GET['cari']) ? bersihkan($_GET['cari']) : '';
    $status = isset($_GET['status']) ? bersihkan($_GET['status']) : '';
    
    $conditions = [];
    if ($cari !== '') {
        $conditions[] = "(plat_nomor LIKE '%$cari%' OR nama_pemilik LIKE '%$cari%')";
    }
    if ($status !== '') {
        $conditions[] = "status = '$status'";
    }
    
    $where = '';
    if (count($conditions) > 0) {
        $where = "WHERE " . implode(" AND ", $conditions);
    }

    $result = mysqli_query($koneksi, "SELECT * FROM parkir $where ORDER BY id DESC");
    $list = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $list[] = [
            "id" => intval($row['id']),
            "plat_nomor" => $row['plat_nomor'],
            "nama_pemilik" => $row['nama_pemilik'] ?? '-',
            "jenis_kendaraan" => $row['jenis_kendaraan'],
            "jam_masuk" => $row['jam_masuk'],
            "jam_keluar" => $row['jam_keluar'],
            "status" => $row['status']
        ];
    }
    echo json_encode(["success" => true, "data" => $list]);

} elseif ($method === 'POST') {
    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Only admin can register vehicles"]);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);

    $plat_nomor = isset($input['plat_nomor']) ? strtoupper(bersihkan($input['plat_nomor'])) : '';
    $nama_pemilik = isset($input['nama_pemilik']) ? bersihkan($input['nama_pemilik']) : '';
    $jenis_kendaraan = isset($input['jenis_kendaraan']) ? bersihkan($input['jenis_kendaraan']) : 'motor';

    if (empty($plat_nomor)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Plat nomor wajib diisi"]);
        exit;
    }

    // Cek apakah kendaraan ini sudah masuk dan belum keluar
    $cek = mysqli_query($koneksi, "SELECT id FROM parkir WHERE plat_nomor = '$plat_nomor' AND status = 'masuk'");
    if (mysqli_num_rows($cek) > 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Kendaraan dengan plat nomor $plat_nomor sedang berada di dalam area parkir!"]);
        exit;
    }

    $sql = "INSERT INTO parkir (plat_nomor, nama_pemilik, jenis_kendaraan, jam_masuk, status) 
            VALUES ('$plat_nomor', '$nama_pemilik', '$jenis_kendaraan', NOW(), 'masuk')";
            
    if (mysqli_query($koneksi, $sql)) {
        echo json_encode(["success" => true, "message" => "Kendaraan $plat_nomor tercatat masuk area parkir!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal mencatat masuk: " . mysqli_error($koneksi)]);
    }

} elseif ($method === 'PUT') {
    // Digunakan untuk mencatat keluar
    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Only admin can checkout vehicles"]);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $id = isset($input['id']) ? intval($input['id']) : 0;

    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "ID tidak valid"]);
        exit;
    }

    $sql = "UPDATE parkir SET jam_keluar = NOW(), status = 'keluar' WHERE id = $id";
    
    if (mysqli_query($koneksi, $sql)) {
        echo json_encode(["success" => true, "message" => "Kendaraan berhasil dicatat keluar!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal mencatat keluar: " . mysqli_error($koneksi)]);
    }

} elseif ($method === 'DELETE') {
    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Only admin can perform this action"]);
        exit;
    }

    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "ID tidak valid"]);
        exit;
    }

    if (mysqli_query($koneksi, "DELETE FROM parkir WHERE id = $id")) {
        echo json_encode(["success" => true, "message" => "Catatan parkir berhasil dihapus!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal menghapus catatan: " . mysqli_error($koneksi)]);
    }
}
