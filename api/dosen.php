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

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Unauthorized access"]);
    exit;
}

/** @var mysqli $koneksi */
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $cari = isset($_GET['cari']) ? bersihkan($_GET['cari']) : '';
    $where = '';
    if ($cari !== '') {
        $where = "WHERE nidn LIKE '%$cari%' OR nama LIKE '%$cari%' OR prodi LIKE '%$cari%' OR mata_kuliah LIKE '%$cari%'";
    }

    $result = mysqli_query($koneksi, "SELECT * FROM dosen $where ORDER BY id DESC");
    $list = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $list[] = [
            "id" => intval($row['id']),
            "nidn" => $row['nidn'],
            "nama" => $row['nama'],
            "email" => $row['email'],
            "prodi" => $row['prodi'],
            "mata_kuliah" => $row['mata_kuliah']
        ];
    }
    echo json_encode(["success" => true, "data" => $list]);

} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $nidn = isset($input['nidn']) ? bersihkan($input['nidn']) : '';
    $nama = isset($input['nama']) ? bersihkan($input['nama']) : '';
    $email = isset($input['email']) ? bersihkan($input['email']) : '';
    $prodi = isset($input['prodi']) ? bersihkan($input['prodi']) : '';
    $mata_kuliah = isset($input['mata_kuliah']) ? bersihkan($input['mata_kuliah']) : '';

    if (empty($nidn) || empty($nama) || empty($prodi) || empty($mata_kuliah)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "NIDN, Nama, Prodi, dan Mata Kuliah wajib diisi"]);
        exit;
    }

    // Cek NIDN
    $cek = mysqli_query($koneksi, "SELECT id FROM dosen WHERE nidn = '$nidn'");
    if (mysqli_num_rows($cek) > 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "NIDN $nidn sudah terdaftar!"]);
        exit;
    }

    $sql = "INSERT INTO dosen (nidn, nama, email, prodi, mata_kuliah) 
            VALUES ('$nidn', '$nama', '$email', '$prodi', '$mata_kuliah')";
    
    if (mysqli_query($koneksi, $sql)) {
        echo json_encode(["success" => true, "message" => "Dosen $nama berhasil ditambahkan!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal menambah dosen: " . mysqli_error($koneksi)]);
    }

} elseif ($method === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $id = isset($input['id']) ? intval($input['id']) : 0;
    $nidn = isset($input['nidn']) ? bersihkan($input['nidn']) : '';
    $nama = isset($input['nama']) ? bersihkan($input['nama']) : '';
    $email = isset($input['email']) ? bersihkan($input['email']) : '';
    $prodi = isset($input['prodi']) ? bersihkan($input['prodi']) : '';
    $mata_kuliah = isset($input['mata_kuliah']) ? bersihkan($input['mata_kuliah']) : '';

    if ($id <= 0 || empty($nidn) || empty($nama) || empty($prodi) || empty($mata_kuliah)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Data tidak lengkap untuk pembaruan"]);
        exit;
    }

    $sql = "UPDATE dosen SET nidn='$nidn', nama='$nama', email='$email', prodi='$prodi', mata_kuliah='$mata_kuliah' WHERE id=$id";
    if (mysqli_query($koneksi, $sql)) {
        echo json_encode(["success" => true, "message" => "Data dosen berhasil diperbarui!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal memperbarui data: " . mysqli_error($koneksi)]);
    }

} elseif ($method === 'DELETE') {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "ID dosen tidak valid"]);
        exit;
    }

    // Set NULL dosen_id in jadwal
    mysqli_query($koneksi, "UPDATE jadwal SET dosen_id = NULL WHERE dosen_id = $id");

    if (mysqli_query($koneksi, "DELETE FROM dosen WHERE id = $id")) {
        echo json_encode(["success" => true, "message" => "Data dosen berhasil dihapus!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal menghapus dosen: " . mysqli_error($koneksi)]);
    }
}
