<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run database setup from the command line: php setup.php\n");
}

$arguments = array_slice($argv, 1);
foreach ($arguments as $argument) {
    if (!in_array($argument, ['--reset', '--dummy'], true)) {
        fwrite(STDERR, "Usage: php setup.php [--reset] [--dummy]\n");
        exit(2);
    }
}

$reset = in_array('--reset', $arguments, true);
$withDummyData = in_array('--dummy', $arguments, true);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = '127.0.0.1';
$user = 'root';
$pass = '';
$port = 3306;
$database = 'db_bimbingan_konseling';

$schema = [
    'guru' => "CREATE TABLE guru (
        id_guru INT AUTO_INCREMENT PRIMARY KEY,
        nip VARCHAR(30) UNIQUE,
        nama VARCHAR(100) NOT NULL,
        jenis_kelamin ENUM('Laki-laki','Perempuan'),
        no_hp VARCHAR(20)
    ) ENGINE=InnoDB",
    'kelas' => "CREATE TABLE kelas (
        id_kelas INT AUTO_INCREMENT PRIMARY KEY,
        nama_kelas VARCHAR(50) NOT NULL,
        jurusan VARCHAR(100),
        id_wali_kelas INT NULL,
        CONSTRAINT fk_kelas_guru FOREIGN KEY (id_wali_kelas) REFERENCES guru(id_guru)
            ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB",
    'siswa' => "CREATE TABLE siswa (
        id_siswa INT AUTO_INCREMENT PRIMARY KEY,
        nisn VARCHAR(20) UNIQUE,
        nama VARCHAR(100) NOT NULL,
        jenis_kelamin ENUM('Laki-laki','Perempuan'),
        tanggal_lahir DATE,
        id_kelas INT NULL,
        no_hp VARCHAR(20),
        CONSTRAINT fk_siswa_kelas FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas)
            ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB",
    'akun' => "CREATE TABLE akun (
        id_akun INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        tipe_akun ENUM('Admin','Wali Kelas','Siswa') NOT NULL,
        id_guru INT NULL,
        id_siswa INT NULL,
        CONSTRAINT fk_akun_guru FOREIGN KEY (id_guru) REFERENCES guru(id_guru)
            ON DELETE SET NULL ON UPDATE CASCADE,
        CONSTRAINT fk_akun_siswa FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa)
            ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB",
    'konseling' => "CREATE TABLE konseling (
        id_konseling INT AUTO_INCREMENT PRIMARY KEY,
        id_siswa INT NOT NULL,
        id_guru_bk INT NOT NULL,
        tanggal DATE NOT NULL,
        kategori_masalah VARCHAR(100),
        deskripsi_masalah TEXT,
        solusi TEXT,
        CONSTRAINT fk_konseling_siswa FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa)
            ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_konseling_guru FOREIGN KEY (id_guru_bk) REFERENCES guru(id_guru)
            ON DELETE RESTRICT ON UPDATE CASCADE
    ) ENGINE=InnoDB",
];

function generateTemporaryPassword(): string
{
    $characterSets = [
        'abcdefghijklmnopqrstuvwxyz',
        'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
        '0123456789',
        '!@#$%^&*()-_=+',
    ];
    $password = [];
    foreach ($characterSets as $set) {
        $password[] = $set[random_int(0, strlen($set) - 1)];
    }
    $characters = implode('', $characterSets);
    while (count($password) < 12) {
        $password[] = $characters[random_int(0, strlen($characters) - 1)];
    }
    for ($index = count($password) - 1; $index > 0; $index--) {
        $swapIndex = random_int(0, $index);
        [$password[$index], $password[$swapIndex]] = [$password[$swapIndex], $password[$index]];
    }
    return implode('', $password);
}

function createAccount(
    mysqli $server,
    string $username,
    string $type,
    ?int $teacherId = null,
    ?int $studentId = null
): string {
    $password = generateTemporaryPassword();
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $server->prepare(
        'INSERT INTO akun (username, password, tipe_akun, id_guru, id_siswa) VALUES (?, ?, ?, ?, ?)'
    );
    $insert->bind_param('sssii', $username, $passwordHash, $type, $teacherId, $studentId);
    $insert->execute();
    return $password;
}

function seedDummyData(mysqli $server): void
{
    $insertTeacher = $server->prepare(
        'INSERT INTO guru (nip, nama, jenis_kelamin, no_hp) VALUES (?, ?, ?, ?)'
    );
    $nip = 'DUMMY-G001';
    $teacherName = 'Budi Santoso';
    $gender = 'Laki-laki';
    $phone = '081200000001';
    $insertTeacher->bind_param('ssss', $nip, $teacherName, $gender, $phone);
    $insertTeacher->execute();
    $teacherOneId = (int) $server->insert_id;
    $nip = 'DUMMY-G002';
    $teacherName = 'Siti Aminah';
    $gender = 'Perempuan';
    $phone = '081200000002';
    $insertTeacher->bind_param('ssss', $nip, $teacherName, $gender, $phone);
    $insertTeacher->execute();
    $teacherTwoId = (int) $server->insert_id;

    $insertClass = $server->prepare(
        'INSERT INTO kelas (nama_kelas, jurusan, id_wali_kelas) VALUES (?, ?, ?)'
    );
    $className = 'X PPLG';
    $major = 'Pengembangan Perangkat Lunak dan Gim';
    $waliId = $teacherOneId;
    $insertClass->bind_param('ssi', $className, $major, $waliId);
    $insertClass->execute();
    $classOneId = (int) $server->insert_id;
    $className = 'XI TJKT 1';
    $major = 'Teknik Jaringan Komputer dan Telekomunikasi';
    $waliId = $teacherTwoId;
    $insertClass->bind_param('ssi', $className, $major, $waliId);
    $insertClass->execute();
    $classTwoId = (int) $server->insert_id;

    $insertStudent = $server->prepare(
        'INSERT INTO siswa (nisn, nama, jenis_kelamin, tanggal_lahir, id_kelas, no_hp)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $nisn = '0000000001';
    $studentName = 'Adit Pratama';
    $gender = 'Laki-laki';
    $birthdate = '2009-04-12';
    $classId = $classOneId;
    $phone = '081300000001';
    $insertStudent->bind_param('ssssis', $nisn, $studentName, $gender, $birthdate, $classId, $phone);
    $insertStudent->execute();
    $studentOneId = (int) $server->insert_id;
    $nisn = '0000000002';
    $studentName = 'Dewi Lestari';
    $gender = 'Perempuan';
    $birthdate = '2008-11-23';
    $classId = $classTwoId;
    $phone = '081300000002';
    $insertStudent->bind_param('ssssis', $nisn, $studentName, $gender, $birthdate, $classId, $phone);
    $insertStudent->execute();
    $studentTwoId = (int) $server->insert_id;

    $teacherPassword = createAccount($server, 'guru.dummy', 'Wali Kelas', $teacherOneId);
    $studentPassword = createAccount($server, 'siswa.dummy', 'Siswa', null, $studentOneId);

    $insertCounseling = $server->prepare(
        'INSERT INTO konseling (id_siswa, id_guru_bk, tanggal, kategori_masalah, deskripsi_masalah, solusi)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $sessionStudentId = $studentOneId;
    $sessionTeacherId = $teacherOneId;
    $sessionDate = '2025-01-15';
    $category = 'Konseling Belajar';
    $description = 'Membutuhkan bantuan dalam mengatur waktu belajar.';
    $solution = 'Menyusun jadwal belajar mingguan bersama wali kelas.';
    $insertCounseling->bind_param('iissss', $sessionStudentId, $sessionTeacherId, $sessionDate, $category, $description, $solution);
    $insertCounseling->execute();
    $sessionStudentId = $studentTwoId;
    $sessionTeacherId = $teacherTwoId;
    $sessionDate = '2025-02-10';
    $category = 'Konseling Karir';
    $description = 'Ingin berdiskusi tentang pilihan pendidikan lanjutan.';
    $solution = 'Mencari informasi program studi dan jadwal konsultasi lanjutan.';
    $insertCounseling->bind_param('iissss', $sessionStudentId, $sessionTeacherId, $sessionDate, $category, $description, $solution);
    $insertCounseling->execute();

    echo "Dummy data created: 2 teachers, 2 classes, 2 students, 2 accounts, 2 counseling records.\n";
    echo "Dummy teacher login: guru.dummy / $teacherPassword\n";
    echo "Dummy student login: siswa.dummy / $studentPassword\n";
}

try {
    $server = new mysqli($host, $user, $pass, '', $port);
    $server->set_charset('utf8mb4');

    $databaseCheck = $server->prepare(
        'SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?'
    );
    $databaseCheck->bind_param('s', $database);
    $databaseCheck->execute();
    $databaseExists = $databaseCheck->get_result()->num_rows > 0;

    if ($databaseExists && !$reset) {
        echo "Database '$database' already exists. No changes were made.\n";
        if ($withDummyData) {
            echo "To recreate it with dummy data, run: php setup.php --reset --dummy\n";
        }
        $server->close();
        exit(0);
    }

    if ($databaseExists) {
        echo "Resetting database '$database'; all existing data will be deleted.\n";
        $server->query("DROP DATABASE `$database`");
    }

    $server->query("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $server->select_db($database);
    echo "Created database '$database'.\n";

    foreach ($schema as $table => $statement) {
        $server->query($statement);
        echo "Created table: $table\n";
    }

    $adminPassword = createAccount($server, 'admin', 'Admin');
    echo "Admin login: admin / $adminPassword\n";

    if ($withDummyData) {
        seedDummyData($server);
    }

    echo "Setup completed successfully.\n";
    $server->close();
} catch (Throwable $error) {
    fwrite(STDERR, "Setup failed: {$error->getMessage()}\n");
    exit(1);
}
