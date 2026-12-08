<?php
require __DIR__ . '/config/koneksi.php';

// Admin kembali ke login admin, pelanggan kembali ke login biasa
$tadiAdmin = ($_SESSION['role'] ?? '') === 'admin';
$_SESSION = [];
session_destroy();
header('Location: ' . BASE_URL . ($tadiAdmin ? '/admin/login.php' : '/login.php'));
exit;
