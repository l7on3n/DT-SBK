<?php
// ==========================================
// KONEKSI DATABASE SISTEM BIMBINGAN KONSELING
// ==========================================

$host = "127.0.0.1";
$user = "root";
$pass = "";
$port = 3306;
$db   = "db_bimbingan_konseling";

// Koneksi ke MySQL
$conn = new mysqli($host, $user, $pass, "", $port);

// Periksa koneksi
if ($conn->connect_error) {
    die("KONEKSI MYSQL GAGAL: " . $conn->connect_error);
}

// Membuat database
$createDatabase = "CREATE DATABASE IF NOT EXISTS `$db`
                   CHARACTER SET utf8mb4
                   COLLATE utf8mb4_unicode_ci";

if (!$conn->query($createDatabase)) {
    die("GAGAL MEMBUAT DATABASE: " . $conn->error);
}

// Memilih database
if (!$conn->select_db($db)) {
    die("GAGAL MEMILIH DATABASE: " . $conn->error);
}

// Mengatur charset
$conn->set_charset("utf8mb4");

?>