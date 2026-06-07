<?php
// ============================================================
// File: logout.php
// Deskripsi: Proses logout - hapus semua session
// ============================================================

session_start();
session_destroy();

// Redirect ke halaman login
header("Location: index.php");
exit();
?>