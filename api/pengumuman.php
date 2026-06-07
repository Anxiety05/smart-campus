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
    $kategori = isset($_GET['kategori']) ? bersihkan($_GET['kategori']) : '';
    
    $conditions = [];
    if ($cari !== '') {
        $conditions[] = "(judul LIKE '%$cari%' OR isi LIKE '%$cari%')";
    }
    if ($kategori !== '') {
        $conditions[] = "kategori = '$kategori'";
    }
    
    $where = '';
    if (count($conditions) > 0) {
        $where = "WHERE " . implode(" AND ", $conditions);
    }

    $result = mysqli_query($koneksi, "SELECT * FROM pengumuman $where ORDER BY tanggal DESC, id DESC");
    $list = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $list[] = [
            "id" => intval($row['id']),
            "judul" => $row['judul'],
            "isi" => $row['isi'],
            "kategori" => $row['kategori'],
            "tanggal" => $row['tanggal']
        ];
    }
    echo json_encode(["success" => true, "data" => $list]);

} elseif ($method === 'POST') {
    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Only admin can publish announcements"]);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);

    $judul = isset($input['judul']) ? bersihkan($input['judul']) : '';
    $isi = isset($input['isi']) ? bersihkan($input['isi']) : '';
    $kategori = isset($input['kategori']) ? bersihkan($input['kategori']) : 'umum';
    $tanggal = isset($input['tanggal']) ? bersihkan($input['tanggal']) : date('Y-m-d');

    if (empty($judul) || empty($isi)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Judul dan Isi pengumuman wajib diisi"]);
        exit;
    }

    $sql = "INSERT INTO pengumuman (judul, isi, kategori, tanggal) 
            VALUES ('$judul', '$isi', '$kategori', '$tanggal')";
            
    if (mysqli_query($koneksi, $sql)) {
        echo json_encode(["success" => true, "message" => "Pengumuman berhasil dipublikasikan!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal menerbitkan pengumuman: " . mysqli_error($koneksi)]);
    }

} elseif ($method === 'PUT') {
    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Only admin can edit announcements"]);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    
    $id = isset($input['id']) ? intval($input['id']) : 0;
    $judul = isset($input['judul']) ? bersihkan($input['judul']) : '';
    $isi = isset($input['isi']) ? bersihkan($input['isi']) : '';
    $kategori = isset($input['kategori']) ? bersihkan($input['kategori']) : 'umum';
    $tanggal = isset($input['tanggal']) ? bersihkan($input['tanggal']) : date('Y-m-d');

    if ($id <= 0 || empty($judul) || empty($isi)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Data tidak lengkap untuk pembaruan"]);
        exit;
    }

    $sql = "UPDATE pengumuman SET 
                judul = '$judul', 
                isi = '$isi', 
                kategori = '$kategori', 
                tanggal = '$tanggal' 
            WHERE id = $id";
            
    if (mysqli_query($koneksi, $sql)) {
        echo json_encode(["success" => true, "message" => "Pengumuman berhasil diperbarui!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal memperbarui pengumuman: " . mysqli_error($koneksi)]);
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

    if (mysqli_query($koneksi, "DELETE FROM pengumuman WHERE id = $id")) {
        echo json_encode(["success" => true, "message" => "Pengumuman berhasil dihapus!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal menghapus pengumuman: " . mysqli_error($koneksi)]);
    }
}
