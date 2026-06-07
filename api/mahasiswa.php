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
        $where = "WHERE nim LIKE '%$cari%' OR nama LIKE '%$cari%' OR prodi LIKE '%$cari%'";
    }

    $result = mysqli_query($koneksi, "SELECT * FROM mahasiswa $where ORDER BY id DESC");
    $list = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $list[] = [
            "id" => intval($row['id']),
            "nim" => $row['nim'],
            "nama" => $row['nama'],
            "email" => $row['email'],
            "prodi" => $row['prodi'],
            "semester" => intval($row['semester']),
            "user_id" => $row['user_id'] ? intval($row['user_id']) : null
        ];
    }
    echo json_encode(["success" => true, "data" => $list]);

} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $nim = isset($input['nim']) ? bersihkan($input['nim']) : '';
    $nama = isset($input['nama']) ? bersihkan($input['nama']) : '';
    $email = isset($input['email']) ? bersihkan($input['email']) : '';
    $prodi = isset($input['prodi']) ? bersihkan($input['prodi']) : '';
    $semester = isset($input['semester']) ? intval($input['semester']) : 1;

    if (empty($nim) || empty($nama) || empty($prodi)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "NIM, Nama, dan Prodi wajib diisi"]);
        exit;
    }

    // Cek NIM
    $cek = mysqli_query($koneksi, "SELECT id FROM mahasiswa WHERE nim = '$nim'");
    if (mysqli_num_rows($cek) > 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "NIM $nim sudah terdaftar!"]);
        exit;
    }

    // Create user account automatically for mahasiswa with password: 'mhs123'
    $username = strtolower($nim);
    $password = md5('mhs123'); // Default password
    $user_sql = "INSERT INTO users (username, password, role, nama) VALUES ('$username', '$password', 'mahasiswa', '$nama')";
    
    if (mysqli_query($koneksi, $user_sql)) {
        $user_id = mysqli_insert_id($koneksi);
        $sql = "INSERT INTO mahasiswa (nim, nama, email, prodi, semester, user_id) 
                VALUES ('$nim', '$nama', '$email', '$prodi', $semester, $user_id)";
        
        if (mysqli_query($koneksi, $sql)) {
            echo json_encode(["success" => true, "message" => "Mahasiswa $nama berhasil ditambahkan beserta akun loginnya!"]);
        } else {
            // Rollback user
            mysqli_query($koneksi, "DELETE FROM users WHERE id = $user_id");
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "Gagal menambah mahasiswa: " . mysqli_error($koneksi)]);
        }
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal membuat akun mahasiswa: " . mysqli_error($koneksi)]);
    }

} elseif ($method === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $id = isset($input['id']) ? intval($input['id']) : 0;
    $nim = isset($input['nim']) ? bersihkan($input['nim']) : '';
    $nama = isset($input['nama']) ? bersihkan($input['nama']) : '';
    $email = isset($input['email']) ? bersihkan($input['email']) : '';
    $prodi = isset($input['prodi']) ? bersihkan($input['prodi']) : '';
    $semester = isset($input['semester']) ? intval($input['semester']) : 1;

    if ($id <= 0 || empty($nim) || empty($nama) || empty($prodi)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Data tidak lengkap untuk pembaruan"]);
        exit;
    }

    // Ambil data lama untuk update nama user
    $old_query = mysqli_query($koneksi, "SELECT user_id FROM mahasiswa WHERE id = $id");
    $old_data = mysqli_fetch_assoc($old_query);
    if ($old_data && $old_data['user_id']) {
        $user_id = $old_data['user_id'];
        mysqli_query($koneksi, "UPDATE users SET nama = '$nama', username = '" . strtolower($nim) . "' WHERE id = $user_id");
    }

    $sql = "UPDATE mahasiswa SET nim='$nim', nama='$nama', email='$email', prodi='$prodi', semester=$semester WHERE id=$id";
    if (mysqli_query($koneksi, $sql)) {
        echo json_encode(["success" => true, "message" => "Data mahasiswa berhasil diperbarui!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal memperbarui data: " . mysqli_error($koneksi)]);
    }

} elseif ($method === 'DELETE') {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "ID mahasiswa tidak valid"]);
        exit;
    }

    // Ambil user_id first
    $mhs_query = mysqli_query($koneksi, "SELECT user_id FROM mahasiswa WHERE id = $id");
    $mhs_data = mysqli_fetch_assoc($mhs_query);
    $user_id = $mhs_data ? $mhs_data['user_id'] : null;

    // Hapus relasi
    mysqli_query($koneksi, "DELETE FROM absensi WHERE mahasiswa_id = $id");
    mysqli_query($koneksi, "DELETE FROM pembayaran WHERE mahasiswa_id = $id");
    
    // Hapus mahasiswa
    if (mysqli_query($koneksi, "DELETE FROM mahasiswa WHERE id = $id")) {
        // Hapus akun user
        if ($user_id) {
            mysqli_query($koneksi, "DELETE FROM users WHERE id = $user_id");
        }
        echo json_encode(["success" => true, "message" => "Data mahasiswa beserta akun login berhasil dihapus!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal menghapus mahasiswa: " . mysqli_error($koneksi)]);
    }
}
