<?php
// ==========================================
// SETUP DATABASE SISTEM INFORMASI BK
// ==========================================

require_once "connection.php";

// Fungsi membuat tabel
function buatTabel($conn, $sql, $nama) {
    if ($conn->query($sql)) {
        echo "<p style='color:green;'>✓ Tabel $nama berhasil dibuat / sudah tersedia.</p>";
    } else {
        die("<p style='color:red;'>✗ Gagal membuat tabel $nama: "
            . htmlspecialchars($conn->error) . "</p>");
    }
}

// ==========================================
// 1. TABEL GURU
// ==========================================

$sqlGuru = "CREATE TABLE IF NOT EXISTS guru (
    id_guru INT AUTO_INCREMENT PRIMARY KEY,
    nip VARCHAR(30) UNIQUE,
    nama VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('Laki-laki','Perempuan'),
    no_hp VARCHAR(20)
) ENGINE=InnoDB";


// ==========================================
// 2. TABEL KELAS
// ==========================================

$sqlKelas = "CREATE TABLE IF NOT EXISTS kelas (
    id_kelas INT AUTO_INCREMENT PRIMARY KEY,
    nama_kelas VARCHAR(50) NOT NULL,
    jurusan VARCHAR(100),
    id_wali_kelas INT NULL,

    CONSTRAINT fk_kelas_guru
    FOREIGN KEY (id_wali_kelas)
    REFERENCES guru(id_guru)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB";


// ==========================================
// 3. TABEL SISWA
// ==========================================

$sqlSiswa = "CREATE TABLE IF NOT EXISTS siswa (
    id_siswa INT AUTO_INCREMENT PRIMARY KEY,
    nisn VARCHAR(20) UNIQUE,
    nama VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('Laki-laki','Perempuan'),
    tanggal_lahir DATE,
    id_kelas INT NULL,
    no_hp VARCHAR(20),

    CONSTRAINT fk_siswa_kelas
    FOREIGN KEY (id_kelas)
    REFERENCES kelas(id_kelas)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB";


// ==========================================
// 4. TABEL AKUN
// ==========================================

$sqlAkun = "CREATE TABLE IF NOT EXISTS akun (
    id_akun INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    tipe_akun ENUM('Admin','Wali Kelas','Siswa') NOT NULL,
    id_guru INT NULL,
    id_siswa INT NULL,

    CONSTRAINT fk_akun_guru
    FOREIGN KEY (id_guru)
    REFERENCES guru(id_guru)
    ON DELETE SET NULL
    ON UPDATE CASCADE,

    CONSTRAINT fk_akun_siswa
    FOREIGN KEY (id_siswa)
    REFERENCES siswa(id_siswa)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB";


// ==========================================
// 5. TABEL KONSELING
// ==========================================

$sqlKonseling = "CREATE TABLE IF NOT EXISTS konseling (
    id_konseling INT AUTO_INCREMENT PRIMARY KEY,
    id_siswa INT NOT NULL,
    id_guru_bk INT NOT NULL,
    tanggal DATE NOT NULL,
    kategori_masalah VARCHAR(100),
    deskripsi_masalah TEXT,
    solusi TEXT,

    CONSTRAINT fk_konseling_siswa
    FOREIGN KEY (id_siswa)
    REFERENCES siswa(id_siswa)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

    CONSTRAINT fk_konseling_guru
    FOREIGN KEY (id_guru_bk)
    REFERENCES guru(id_guru)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB";


// ==========================================
// MENJALANKAN PEMBUATAN TABEL
// ==========================================

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Database BK</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            padding: 30px;
        }

        .container {
            max-width: 650px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        h2 {
            color: #1e293b;
        }

        .info {
            background: #eff6ff;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .success {
            color: green;
            font-weight: bold;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Setup Database Sistem BK</h2>

    <div class="info">
        <b>Database:</b> <?php echo htmlspecialchars($db); ?><br>
        <b>Server:</b> <?php echo htmlspecialchars($conn->host_info); ?><br>
        <b>MySQL:</b> <?php echo htmlspecialchars($conn->server_info); ?><br>
    </div>

    <?php

    buatTabel($conn, $sqlGuru, "guru");

    buatTabel($conn, $sqlKelas, "kelas");

    buatTabel($conn, $sqlSiswa, "siswa");

    buatTabel($conn, $sqlAkun, "akun");

    buatTabel($conn, $sqlKonseling, "konseling");

    ?>

    <hr>

    <h3 class="success">
        SETUP DATABASE SELESAI!
    </h3>

    <p>Database: db_bimbingan_konseling</p>
    <p>Total tabel: 5</p>

    <p>Silakan periksa database melalui phpMyAdmin.</p>

</div>

</body>
</html>

<?php
$conn->close();
?>