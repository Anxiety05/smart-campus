<?php
session_start();
require_once '../includes/config.php';

// Headers for CORS and JSON
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$method = $_SERVER['REQUEST_METHOD'];

/** @var mysqli $koneksi */

if ($method === 'GET') {
    // Check session
    if (isset($_SESSION['user_id'])) {
        echo json_encode([
            "success" => true,
            "user" => [
                "id" => $_SESSION['user_id'],
                "username" => $_SESSION['username'],
                "nama" => $_SESSION['nama'],
                "role" => $_SESSION['role'],
                "mahasiswa_id" => $_SESSION['mahasiswa_id'] ?? null,
                "nim" => $_SESSION['nim'] ?? null
            ]
        ]);
    } else {
        http_response_code(401);
        echo json_encode(["success" => false, "message" => "Not authenticated"]);
    }
} elseif ($method === 'POST') {
    // Read JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Check if it's logout action
    if (isset($input['action']) && $input['action'] === 'logout') {
        session_unset();
        session_destroy();
        echo json_encode(["success" => true, "message" => "Logged out successfully"]);
        exit;
    }

    $username = isset($input['username']) ? bersihkan($input['username']) : '';
    $password = isset($input['password']) ? md5($input['password']) : '';

    if (empty($username) || empty($input['password'])) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Username and password are required"]);
        exit;
    }

    $sql = "SELECT * FROM users WHERE username = '$username' AND password = '$password'";
    $result = mysqli_query($koneksi, $sql);

    if ($result && mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['role'] = $user['role'];

        $mahasiswa_id = null;
        $nim = null;

        if ($user['role'] === 'mahasiswa') {
            $mhs_result = mysqli_query($koneksi, "SELECT * FROM mahasiswa WHERE user_id = " . $user['id']);
            if ($mhs_result && mysqli_num_rows($mhs_result) > 0) {
                $mhs_data = mysqli_fetch_assoc($mhs_result);
                $_SESSION['mahasiswa_id'] = $mhs_data['id'];
                $_SESSION['nim'] = $mhs_data['nim'];
                $mahasiswa_id = $mhs_data['id'];
                $nim = $mhs_data['nim'];
            }
        }

        echo json_encode([
            "success" => true,
            "message" => "Login successful",
            "user" => [
                "id" => $user['id'],
                "username" => $user['username'],
                "nama" => $user['nama'],
                "role" => $user['role'],
                "mahasiswa_id" => $mahasiswa_id,
                "nim" => $nim
            ]
        ]);
    } else {
        http_response_code(401);
        echo json_encode(["success" => false, "message" => "Username atau password salah!"]);
    }
}
