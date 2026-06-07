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
    $where = '';
    
    if ($_SESSION['role'] === 'mahasiswa') {
        $mhs_id = $_SESSION['mahasiswa_id'];
        $where = "WHERE a.mahasiswa_id = $mhs_id";
    } else {
        // Admin
        $cari = isset($_GET['cari']) ? bersihkan($_GET['cari']) : '';
        $tanggal = isset($_GET['tanggal']) ? bersihkan($_GET['tanggal']) : '';
        
        $conditions = [];
        if ($cari !== '') {
            $conditions[] = "(m.nama LIKE '%$cari%' OR m.nim LIKE '%$cari%' OR j.mata_kuliah LIKE '%$cari%')";
        }
        if ($tanggal !== '') {
            $conditions[] = "a.tanggal = '$tanggal'";
        }
        
        if (count($conditions) > 0) {
            $where = "WHERE " . implode(" AND ", $conditions);
        }
    }

    $result = mysqli_query($koneksi, "
        SELECT a.*, m.nama as nama_mhs, m.nim, j.mata_kuliah, j.hari, j.jam_mulai, j.jam_selesai
        FROM absensi a
        JOIN mahasiswa m ON a.mahasiswa_id = m.id
        LEFT JOIN jadwal j ON a.jadwal_id = j.id
        $where
        ORDER BY a.tanggal DESC, a.created_at DESC
    ");

    $list = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $list[] = [
            "id" => intval($row['id']),
            "mahasiswa_id" => intval($row['mahasiswa_id']),
            "nama_mhs" => $row['nama_mhs'],
            "nim" => $row['nim'],
            "jadwal_id" => $row['jadwal_id'] ? intval($row['jadwal_id']) : null,
            "mata_kuliah" => $row['mata_kuliah'] ?? 'Mata Kuliah Dihapus',
            "waktu_kuliah" => $row['hari'] ? ($row['hari'] . ", " . substr($row['jam_mulai'], 0, 5) . " - " . substr($row['jam_selesai'], 0, 5)) : '-',
            "tanggal" => $row['tanggal'],
            "status" => $row['status'],
            "keterangan" => $row['keterangan'] ?? ''
        ];
    }
    echo json_encode(["success" => true, "data" => $list]);

} elseif ($method === 'POST') {
    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Only admin can record attendance"]);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);

    $mahasiswa_id = isset($input['mahasiswa_id']) ? intval($input['mahasiswa_id']) : 0;
    $jadwal_id = isset($input['jadwal_id']) && $input['jadwal_id'] !== '' ? intval($input['jadwal_id']) : 'NULL';
    $tanggal = isset($input['tanggal']) ? bersihkan($input['tanggal']) : date('Y-m-d');
    $status = isset($input['status']) ? bersihkan($input['status']) : 'hadir';
    $keterangan = isset($input['keterangan']) ? bersihkan($input['keterangan']) : '';

    if ($mahasiswa_id <= 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Mahasiswa harus dipilih"]);
        exit;
    }

    // Cek apakah data kehadiran sudah ada untuk tanggal & jadwal yang sama
    $cek_sql = "SELECT id FROM absensi WHERE mahasiswa_id = $mahasiswa_id AND tanggal = '$tanggal' AND " . ($jadwal_id === 'NULL' ? "jadwal_id IS NULL" : "jadwal_id = $jadwal_id");
    $cek = mysqli_query($koneksi, $cek_sql);
    
    if ($cek && mysqli_num_rows($cek) > 0) {
        // Update
        $row = mysqli_fetch_assoc($cek);
        $id = $row['id'];
        $sql = "UPDATE absensi SET status = '$status', keterangan = '$keterangan' WHERE id = $id";
        if (mysqli_query($koneksi, $sql)) {
            echo json_encode(["success" => true, "message" => "Data absensi berhasil diperbarui!"]);
        } else {
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "Gagal memperbarui absensi: " . mysqli_error($koneksi)]);
        }
    } else {
        // Insert new
        $sql = "INSERT INTO absensi (mahasiswa_id, jadwal_id, tanggal, status, keterangan) 
                VALUES ($mahasiswa_id, $jadwal_id, '$tanggal', '$status', '$keterangan')";
        if (mysqli_query($koneksi, $sql)) {
            echo json_encode(["success" => true, "message" => "Absensi berhasil dicatat!"]);
        } else {
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "Gagal menyimpan absensi: " . mysqli_error($koneksi)]);
        }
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
        echo json_encode(["success" => false, "message" => "ID absensi tidak valid"]);
        exit;
    }

    if (mysqli_query($koneksi, "DELETE FROM absensi WHERE id = $id")) {
        echo json_encode(["success" => true, "message" => "Data absensi berhasil dihapus!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal menghapus data absensi: " . mysqli_error($koneksi)]);
    }
}
