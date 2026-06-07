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
    $where = '';
    
    // Mahasiswa can only view schedules of their own prodi
    if ($_SESSION['role'] === 'mahasiswa') {
        $mhs_id = $_SESSION['mahasiswa_id'];
        $mhs_q = mysqli_query($koneksi, "SELECT prodi FROM mahasiswa WHERE id = $mhs_id");
        $mhs_d = mysqli_fetch_assoc($mhs_q);
        $prodi = $mhs_d ? $mhs_d['prodi'] : '';
        $where = "WHERE j.prodi = '$prodi'";
        if ($cari !== '') {
            $where .= " AND (j.mata_kuliah LIKE '%$cari%' OR d.nama LIKE '%$cari%')";
        }
    } else {
        // Admin
        if ($cari !== '') {
            $where = "WHERE j.mata_kuliah LIKE '%$cari%' OR j.hari LIKE '%$cari%' OR j.ruangan LIKE '%$cari%' OR j.prodi LIKE '%$cari%' OR d.nama LIKE '%$cari%'";
        }
    }

    $result = mysqli_query($koneksi, "
        SELECT j.*, d.nama as nama_dosen 
        FROM jadwal j 
        LEFT JOIN dosen d ON j.dosen_id = d.id 
        $where 
        ORDER BY j.hari, j.jam_mulai ASC
    ");
    
    $list = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $list[] = [
            "id" => intval($row['id']),
            "mata_kuliah" => $row['mata_kuliah'],
            "dosen_id" => $row['dosen_id'] ? intval($row['dosen_id']) : null,
            "nama_dosen" => $row['nama_dosen'] ?? 'Belum ditentukan',
            "hari" => $row['hari'],
            "jam_mulai" => substr($row['jam_mulai'], 0, 5),
            "jam_selesai" => substr($row['jam_selesai'], 0, 5),
            "ruangan" => $row['ruangan'],
            "prodi" => $row['prodi']
        ];
    }
    echo json_encode(["success" => true, "data" => $list]);

} elseif ($method === 'POST') {
    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Only admin can perform this action"]);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    
    $mata_kuliah = isset($input['mata_kuliah']) ? bersihkan($input['mata_kuliah']) : '';
    $dosen_id = isset($input['dosen_id']) && $input['dosen_id'] !== '' ? intval($input['dosen_id']) : 'NULL';
    $hari = isset($input['hari']) ? bersihkan($input['hari']) : '';
    $jam_mulai = isset($input['jam_mulai']) ? bersihkan($input['jam_mulai']) : '';
    $jam_selesai = isset($input['jam_selesai']) ? bersihkan($input['jam_selesai']) : '';
    $ruangan = isset($input['ruangan']) ? bersihkan($input['ruangan']) : '';
    $prodi = isset($input['prodi']) ? bersihkan($input['prodi']) : '';

    if (empty($mata_kuliah) || empty($hari) || empty($jam_mulai) || empty($jam_selesai) || empty($ruangan) || empty($prodi)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Semua field (kecuali Dosen) wajib diisi"]);
        exit;
    }

    $sql = "INSERT INTO jadwal (mata_kuliah, dosen_id, hari, jam_mulai, jam_selesai, ruangan, prodi) 
            VALUES ('$mata_kuliah', $dosen_id, '$hari', '$jam_mulai', '$jam_selesai', '$ruangan', '$prodi')";
    
    if (mysqli_query($koneksi, $sql)) {
        echo json_encode(["success" => true, "message" => "Jadwal kuliah berhasil ditambahkan!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal menambah jadwal: " . mysqli_error($koneksi)]);
    }

} elseif ($method === 'PUT') {
    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Only admin can perform this action"]);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    
    $id = isset($input['id']) ? intval($input['id']) : 0;
    $mata_kuliah = isset($input['mata_kuliah']) ? bersihkan($input['mata_kuliah']) : '';
    $dosen_id = isset($input['dosen_id']) && $input['dosen_id'] !== '' ? intval($input['dosen_id']) : 'NULL';
    $hari = isset($input['hari']) ? bersihkan($input['hari']) : '';
    $jam_mulai = isset($input['jam_mulai']) ? bersihkan($input['jam_mulai']) : '';
    $jam_selesai = isset($input['jam_selesai']) ? bersihkan($input['jam_selesai']) : '';
    $ruangan = isset($input['ruangan']) ? bersihkan($input['ruangan']) : '';
    $prodi = isset($input['prodi']) ? bersihkan($input['prodi']) : '';

    if ($id <= 0 || empty($mata_kuliah) || empty($hari) || empty($jam_mulai) || empty($jam_selesai) || empty($ruangan) || empty($prodi)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Data tidak lengkap untuk pembaruan"]);
        exit;
    }

    $sql = "UPDATE jadwal SET 
                mata_kuliah='$mata_kuliah', 
                dosen_id=$dosen_id, 
                hari='$hari', 
                jam_mulai='$jam_mulai', 
                jam_selesai='$jam_selesai', 
                ruangan='$ruangan', 
                prodi='$prodi' 
            WHERE id=$id";
            
    if (mysqli_query($koneksi, $sql)) {
        echo json_encode(["success" => true, "message" => "Jadwal kuliah berhasil diperbarui!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal memperbarui jadwal: " . mysqli_error($koneksi)]);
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
        echo json_encode(["success" => false, "message" => "ID jadwal tidak valid"]);
        exit;
    }

    // Set NULL jadwal_id in absensi
    mysqli_query($koneksi, "UPDATE absensi SET jadwal_id = NULL WHERE jadwal_id = $id");

    if (mysqli_query($koneksi, "DELETE FROM jadwal WHERE id = $id")) {
        echo json_encode(["success" => true, "message" => "Jadwal kuliah berhasil dihapus!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal menghapus jadwal: " . mysqli_error($koneksi)]);
    }
}
