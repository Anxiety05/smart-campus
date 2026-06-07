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
        $where = "WHERE p.mahasiswa_id = $mhs_id";
    } else {
        // Admin
        $cari = isset($_GET['cari']) ? bersihkan($_GET['cari']) : '';
        $status = isset($_GET['status']) ? bersihkan($_GET['status']) : '';
        
        $conditions = [];
        if ($cari !== '') {
            $conditions[] = "(m.nama LIKE '%$cari%' OR m.nim LIKE '%$cari%' OR p.jenis_pembayaran LIKE '%$cari%')";
        }
        if ($status !== '') {
            $conditions[] = "p.status = '$status'";
        }
        
        if (count($conditions) > 0) {
            $where = "WHERE " . implode(" AND ", $conditions);
        }
    }

    $result = mysqli_query($koneksi, "
        SELECT p.*, m.nama as nama_mhs, m.nim, m.prodi
        FROM pembayaran p
        JOIN mahasiswa m ON p.mahasiswa_id = m.id
        $where
        ORDER BY p.tanggal_tagihan DESC, p.created_at DESC
    ");

    $list = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $list[] = [
            "id" => intval($row['id']),
            "mahasiswa_id" => intval($row['mahasiswa_id']),
            "nama_mhs" => $row['nama_mhs'],
            "nim" => $row['nim'],
            "prodi" => $row['prodi'],
            "jenis_pembayaran" => $row['jenis_pembayaran'],
            "jumlah" => floatval($row['jumlah']),
            "status" => $row['status'],
            "tanggal_tagihan" => $row['tanggal_tagihan'],
            "tanggal_bayar" => $row['tanggal_bayar'],
            "keterangan" => $row['keterangan'] ?? ''
        ];
    }
    echo json_encode(["success" => true, "data" => $list]);

} elseif ($method === 'POST') {
    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Only admin can register billings"]);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);

    $mahasiswa_id = isset($input['mahasiswa_id']) ? intval($input['mahasiswa_id']) : 0;
    $jenis_pembayaran = isset($input['jenis_pembayaran']) ? bersihkan($input['jenis_pembayaran']) : '';
    $jumlah = isset($input['jumlah']) ? floatval($input['jumlah']) : 0;
    $status = isset($input['status']) ? bersihkan($input['status']) : 'belum_lunas';
    $tanggal_tagihan = isset($input['tanggal_tagihan']) ? bersihkan($input['tanggal_tagihan']) : date('Y-m-d');
    $tanggal_bayar = isset($input['tanggal_bayar']) && $input['tanggal_bayar'] !== '' ? "'" . bersihkan($input['tanggal_bayar']) . "'" : "NULL";
    $keterangan = isset($input['keterangan']) ? bersihkan($input['keterangan']) : '';

    if ($mahasiswa_id <= 0 || empty($jenis_pembayaran) || $jumlah <= 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Mahasiswa, Jenis Pembayaran, dan Jumlah tagihan wajib diisi"]);
        exit;
    }

    $sql = "INSERT INTO pembayaran (mahasiswa_id, jenis_pembayaran, jumlah, status, tanggal_tagihan, tanggal_bayar, keterangan) 
            VALUES ($mahasiswa_id, '$jenis_pembayaran', $jumlah, '$status', '$tanggal_tagihan', $tanggal_bayar, '$keterangan')";
            
    if (mysqli_query($koneksi, $sql)) {
        echo json_encode(["success" => true, "message" => "Tagihan pembayaran berhasil ditambahkan!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal menambah tagihan: " . mysqli_error($koneksi)]);
    }

} elseif ($method === 'PUT') {
    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Only admin can update payment status"]);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    
    $id = isset($input['id']) ? intval($input['id']) : 0;
    $status = isset($input['status']) ? bersihkan($input['status']) : '';
    $action = isset($input['action']) ? $input['action'] : '';

    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "ID tidak valid"]);
        exit;
    }

    if ($action === 'quick_pay') {
        // Cepat tandai lunas
        $sql = "UPDATE pembayaran SET status = 'lunas', tanggal_bayar = CURDATE() WHERE id = $id";
    } else {
        // Edit manual
        $jenis_pembayaran = isset($input['jenis_pembayaran']) ? bersihkan($input['jenis_pembayaran']) : '';
        $jumlah = isset($input['jumlah']) ? floatval($input['jumlah']) : 0;
        $tanggal_tagihan = isset($input['tanggal_tagihan']) ? bersihkan($input['tanggal_tagihan']) : date('Y-m-d');
        $tanggal_bayar = isset($input['tanggal_bayar']) && $input['tanggal_bayar'] !== '' ? "'" . bersihkan($input['tanggal_bayar']) . "'" : "NULL";
        $keterangan = isset($input['keterangan']) ? bersihkan($input['keterangan']) : '';

        if (empty($jenis_pembayaran) || $jumlah <= 0) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Jenis Pembayaran dan Jumlah tagihan wajib diisi"]);
            exit;
        }

        $sql = "UPDATE pembayaran SET 
                    jenis_pembayaran = '$jenis_pembayaran', 
                    jumlah = $jumlah, 
                    status = '$status', 
                    tanggal_tagihan = '$tanggal_tagihan', 
                    tanggal_bayar = $tanggal_bayar, 
                    keterangan = '$keterangan' 
                WHERE id = $id";
    }

    if (mysqli_query($koneksi, $sql)) {
        echo json_encode(["success" => true, "message" => "Data pembayaran berhasil diperbarui!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal memperbarui data pembayaran: " . mysqli_error($koneksi)]);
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

    if (mysqli_query($koneksi, "DELETE FROM pembayaran WHERE id = $id")) {
        echo json_encode(["success" => true, "message" => "Tagihan pembayaran berhasil dihapus!"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Gagal menghapus tagihan: " . mysqli_error($koneksi)]);
    }
}
