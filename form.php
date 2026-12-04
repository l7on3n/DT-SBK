<?php
require_once __DIR__ . '/auth.php';
requireLogin();

$role = $_SESSION['role'];
$isStudent = $role === 'Siswa';
$isAdmin = $role === 'Admin';
if ($isStudent) {
    header('Location: dashboard.php');
    exit;
}

$allowedTypes = ['konseling', 'pengguna', 'siswa', 'guru'];
$requestedType = is_string($_GET['type'] ?? null) ? $_GET['type'] : 'konseling';
$type = in_array($requestedType, $allowedTypes, true) ? $requestedType : 'konseling';
$backUrl = $type === 'konseling' ? 'dashboard.php' : 'data.php?type=' . rawurlencode($type);
if (in_array($type, ['pengguna', 'siswa', 'guru'], true) && !$isAdmin) {
    http_response_code(403);
    exit('You do not have permission to manage users.');
}

$errorMessage = '';
$editId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$editRecord = null;
if ($editId !== false && $editId !== null) {
    $recordTable = match ($type) {
        'pengguna' => 'akun',
        'siswa' => 'siswa',
        'guru' => 'guru',
        default => 'konseling',
    };
    $recordIdColumn = match ($type) {
        'pengguna' => 'id_akun',
        'siswa' => 'id_siswa',
        'guru' => 'id_guru',
        default => 'id_konseling',
    };
    $recordQuery = $conn->prepare("SELECT * FROM `$recordTable` WHERE `$recordIdColumn` = ?");
    $recordQuery->bind_param('i', $editId);
    $recordQuery->execute();
    $editRecord = $recordQuery->get_result()->fetch_assoc();
    if (!$editRecord) {
        http_response_code(404);
        exit('Data yang dipilih tidak ditemukan.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    try {
        if (($_POST['action'] ?? '') === 'save_account') {
            requireAdmin();
            if ($type !== 'pengguna') {
                throw new InvalidArgumentException('Jenis data tidak sesuai dengan formulir.');
            }
            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $accountType = (string) ($_POST['account_type'] ?? '');
            $teacherId = filter_var($_POST['teacher_id'] ?? null, FILTER_VALIDATE_INT);
            $studentId = filter_var($_POST['student_id'] ?? null, FILTER_VALIDATE_INT);
            if ($username === '' || strlen($username) > 50
                || (!$editRecord && strlen($password) < 8)
                || ($editRecord && $password !== '' && strlen($password) < 8)
                || !in_array($accountType, ['Admin', 'Wali Kelas', 'Siswa'], true)) {
                throw new InvalidArgumentException('Masukkan username, password minimal 8 karakter, dan tipe akun yang valid.');
            }
            $linkedTeacher = $accountType === 'Wali Kelas' && $teacherId ? $teacherId : null;
            $linkedStudent = $accountType === 'Siswa' && $studentId ? $studentId : null;
            if ($accountType === 'Wali Kelas' && $linkedTeacher === null) {
                throw new InvalidArgumentException('Pilih guru untuk akun Wali Kelas.');
            }
            if ($accountType === 'Siswa' && $linkedStudent === null) {
                throw new InvalidArgumentException('Pilih siswa untuk akun Siswa.');
            }
            $duplicate = $conn->prepare(
                'SELECT id_akun FROM akun WHERE username = ? AND id_akun <> ?'
            );
            $duplicateId = $editRecord ? $editId : 0;
            $duplicate->bind_param('si', $username, $duplicateId);
            $duplicate->execute();
            if ($duplicate->get_result()->num_rows > 0) {
                throw new InvalidArgumentException('Username sudah digunakan.');
            }
            if ($editRecord) {
                if ($password === '') {
                    $update = $conn->prepare(
                        'UPDATE akun SET username = ?, tipe_akun = ?, id_guru = ?, id_siswa = ? WHERE id_akun = ?'
                    );
                    $update->bind_param('ssiii', $username, $accountType, $linkedTeacher, $linkedStudent, $editId);
                } else {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $update = $conn->prepare(
                        'UPDATE akun SET username = ?, password = ?, tipe_akun = ?, id_guru = ?, id_siswa = ? WHERE id_akun = ?'
                    );
                    $update->bind_param('sssiii', $username, $passwordHash, $accountType, $linkedTeacher, $linkedStudent, $editId);
                }
                $update->execute();
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $insert = $conn->prepare(
                    'INSERT INTO akun (username, password, tipe_akun, id_guru, id_siswa) VALUES (?, ?, ?, ?, ?)'
                );
                $insert->bind_param('sssii', $username, $passwordHash, $accountType, $linkedTeacher, $linkedStudent);
                $insert->execute();
            }
            header('Location: data.php?type=pengguna&status=saved');
            exit;
        }

        if (in_array($_POST['action'] ?? '', ['save_student', 'save_teacher'], true)) {
            requireAdmin();
            $isSavingStudent = $_POST['action'] === 'save_student';
            if ($type !== ($isSavingStudent ? 'siswa' : 'guru')) {
                throw new InvalidArgumentException('Jenis data tidak sesuai dengan formulir.');
            }
            $name = trim((string) ($_POST['name'] ?? ''));
            $identifier = trim((string) ($_POST['identifier'] ?? ''));
            $gender = (string) ($_POST['gender'] ?? '');
            $phone = trim((string) ($_POST['phone'] ?? ''));
            if ($name === '' || strlen($name) > 100
                || !in_array($gender, ['Laki-laki', 'Perempuan'], true)
                || strlen($phone) > 20
                || strlen($identifier) > ($isSavingStudent ? 20 : 30)) {
                throw new InvalidArgumentException('Lengkapi data dengan benar dan periksa batas panjang setiap kolom.');
            }

            $identifier = $identifier === '' ? null : $identifier;
            $phone = $phone === '' ? null : $phone;
            if ($isSavingStudent) {
                $birthdate = trim((string) ($_POST['birthdate'] ?? ''));
                $dateValue = $birthdate === '' ? null : DateTime::createFromFormat('!Y-m-d', $birthdate);
                if ($birthdate !== '' && (!$dateValue || $dateValue->format('Y-m-d') !== $birthdate)) {
                    throw new InvalidArgumentException('Tanggal lahir tidak valid.');
                }
                $birthdate = $birthdate === '' ? null : $birthdate;
                $classInput = (string) ($_POST['class_id'] ?? '');
                $classId = $classInput === '' ? null : filter_var($classInput, FILTER_VALIDATE_INT);
                if ($classInput !== '' && ($classId === false || $classId < 1)) {
                    throw new InvalidArgumentException('Pilih kelas yang valid.');
                }
                if ($editRecord) {
                    $save = $conn->prepare(
                        'UPDATE siswa SET nisn = ?, nama = ?, jenis_kelamin = ?, tanggal_lahir = ?,
                         id_kelas = ?, no_hp = ? WHERE id_siswa = ?'
                    );
                    $save->bind_param('ssssisi', $identifier, $name, $gender, $birthdate, $classId, $phone, $editId);
                } else {
                    $save = $conn->prepare(
                        'INSERT INTO siswa (nisn, nama, jenis_kelamin, tanggal_lahir, id_kelas, no_hp)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $save->bind_param('ssssis', $identifier, $name, $gender, $birthdate, $classId, $phone);
                }
                $save->execute();
                header('Location: data.php?type=siswa&status=saved');
            } else {
                if ($editRecord) {
                    $save = $conn->prepare(
                        'UPDATE guru SET nip = ?, nama = ?, jenis_kelamin = ?, no_hp = ? WHERE id_guru = ?'
                    );
                    $save->bind_param('ssssi', $identifier, $name, $gender, $phone, $editId);
                } else {
                    $save = $conn->prepare(
                        'INSERT INTO guru (nip, nama, jenis_kelamin, no_hp) VALUES (?, ?, ?, ?)'
                    );
                    $save->bind_param('ssss', $identifier, $name, $gender, $phone);
                }
                $save->execute();
                header('Location: data.php?type=guru&status=saved');
            }
            exit;
        }

        if (($_POST['action'] ?? '') === 'save_counseling') {
            if ($type !== 'konseling') {
                throw new InvalidArgumentException('Jenis data tidak sesuai dengan formulir.');
            }
            $studentId = filter_var($_POST['student_id'] ?? null, FILTER_VALIDATE_INT);
            $teacherId = filter_var($_POST['teacher_id'] ?? null, FILTER_VALIDATE_INT);
            $category = trim((string) ($_POST['category'] ?? ''));
            $date = (string) ($_POST['date'] ?? '');
            $description = trim((string) ($_POST['description'] ?? ''));
            $solution = trim((string) ($_POST['solution'] ?? ''));
            $dateValue = DateTime::createFromFormat('!Y-m-d', $date);
            if ($studentId === false || $studentId === null || $teacherId === false || $teacherId === null
                || $category === '' || !$dateValue || $dateValue->format('Y-m-d') !== $date
                || $description === '' || $solution === '') {
                throw new InvalidArgumentException('Lengkapi semua data sesi konseling dengan benar.');
            }
            if ($editRecord) {
                $update = $conn->prepare(
                    'UPDATE konseling SET id_siswa = ?, id_guru_bk = ?, tanggal = ?, kategori_masalah = ?,
                     deskripsi_masalah = ?, solusi = ? WHERE id_konseling = ?'
                );
                $update->bind_param(
                    'iissssi',
                    $studentId,
                    $teacherId,
                    $date,
                    $category,
                    $description,
                    $solution,
                    $editId
                );
                $update->execute();
            } else {
                $insert = $conn->prepare(
                    'INSERT INTO konseling (id_siswa, id_guru_bk, tanggal, kategori_masalah, deskripsi_masalah, solusi)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $insert->bind_param('iissss', $studentId, $teacherId, $date, $category, $description, $solution);
                $insert->execute();
            }
            header('Location: dashboard.php');
            exit;
        }

        throw new InvalidArgumentException('Permintaan tidak dikenali.');
    } catch (InvalidArgumentException $error) {
        $errorMessage = $error->getMessage();
    } catch (mysqli_sql_exception $error) {
        error_log('Form database operation failed: ' . $error->getMessage());
        $errorMessage = 'Data gagal disimpan. Pastikan username/NISN/NIP unik dan relasi yang dipilih valid.';
    }
}

$students = $conn->query('SELECT id_siswa, nama FROM siswa ORDER BY nama')->fetch_all(MYSQLI_ASSOC);
$teachers = $conn->query('SELECT id_guru, nama FROM guru ORDER BY nama')->fetch_all(MYSQLI_ASSOC);
$classes = $type === 'siswa'
    ? $conn->query('SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas')->fetch_all(MYSQLI_ASSOC)
    : [];
$profileName = $_SESSION['username'];
if ($_SESSION['teacher_id'] !== null) {
    $profileQuery = $conn->prepare('SELECT nama FROM guru WHERE id_guru = ?');
    $profileQuery->bind_param('i', $_SESSION['teacher_id']);
    $profileQuery->execute();
    $profileName = $profileQuery->get_result()->fetch_column() ?: $profileName;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Input - BKSekolah</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; overflow-x: hidden; }
        .sidebar {
            width: 250px;
            min-height: 100vh;
            background-color: #1e3a5f;
            color: #fff;
            flex-shrink: 0;
        }
        .sidebar .brand {
            padding: 15px 20px;
            font-size: 1.1rem;
            font-weight: bold;
            background-color: #162c49;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar .nav-link {
            color: #cfd8dc;
            padding: 12px 20px;
            border-radius: 4px;
            margin: 2px 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: #0d6efd;
            color: #fff;
        }
        .field-label { display: block; margin-bottom: 0.5rem; font-weight: 600; }
        .field-control {
            display: block; width: 100%; padding: 0.375rem 0.75rem; font-size: 1rem;
            line-height: 1.5; color: #212529; background-color: #fff; border: 1px solid #dee2e6;
            border-radius: 0.375rem;
        }
        .field-control:focus { border-color: #86b7fe; outline: 0; box-shadow: 0 0 0 0.25rem rgba(13,110,253,0.25); }
        .btn-secondary { background: #6c757d; color: #fff; }
        .btn-secondary:hover { background: #5c636a; }
        .sidebar-heading {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #90a4ae;
            padding: 15px 20px 5px;
        }
        @media (max-width: 767.98px) {
            .sidebar { width: 72px; }
            .sidebar .brand span, .sidebar .profile-copy, .sidebar .nav-link span,
            .sidebar-heading, .sidebar .logout-label { display: none; }
            .sidebar .brand { justify-content: center; padding-inline: 8px; }
            .sidebar .nav-link { justify-content: center; padding: 12px 8px; }
            .sidebar .nav-link i { font-size: 1.15rem; }
            main { padding: 1rem !important; }
        }
    </style>
</head>
<body>

<div class="flex">
    <nav class="sidebar flex flex-col">
        <div class="brand flex items-center gap-2">
            <i class="bi bi-mortarboard-fill text-cyan-400"></i>
            <span>BK SMK 1</span>
        </div>

        <div class="flex items-center gap-2 border-b border-white/10 p-3">
            <i class="bi bi-person-circle text-3xl text-white"></i>
            <div>
                <div class="profile-copy text-sm font-semibold" id="profileName"><?= escapeHtml($profileName) ?></div>
                <span class="rounded-full bg-green-600 px-2 py-1 text-xs text-white" style="font-size: 0.65rem;" id="profileRole"><?= escapeHtml($role) ?></span>
            </div>
        </div>

        <ul class="mt-2 flex flex-col">
            <li class="sidebar-heading">Menu Utama</li>
            <li>
                <a class="nav-link <?= $type === 'konseling' ? 'active' : '' ?>" href="dashboard.php" aria-label="Konseling" title="Konseling">
                    <i class="bi bi-chat-dots-fill"></i><span>Konseling</span>
                </a>
            </li>
            <?php if ($isAdmin): ?>
            <li><a class="nav-link <?= $type === 'pengguna' ? 'active' : '' ?>" href="data.php?type=pengguna"><i class="bi bi-people-fill"></i><span>Pengguna</span></a></li>
            <li><a class="nav-link <?= $type === 'siswa' ? 'active' : '' ?>" href="data.php?type=siswa"><i class="bi bi-person-fill"></i><span>Siswa</span></a></li>
            <li><a class="nav-link <?= $type === 'guru' ? 'active' : '' ?>" href="data.php?type=guru"><i class="bi bi-person-badge-fill"></i><span>Guru</span></a></li>
            <?php endif; ?>
        </ul>

        <div class="mt-auto border-t border-white/10 p-3">
            <a href="logout.php" class="flex w-full items-center justify-center gap-1 rounded border border-white px-2 py-1 text-sm text-white hover:bg-white hover:text-slate-800">
                <i class="bi bi-box-arrow-left"></i><span class="logout-label">Keluar</span>
            </a>
        </div>
    </nav>

    <div class="flex flex-1 flex-col">
        <header class="flex items-center justify-between bg-white px-4 py-3 shadow-sm">
            <h5 class="m-0 font-semibold text-slate-900" id="pageTitle"><?=
                match ($type) {
                    'pengguna' => $editRecord ? 'Ubah Pengguna' : 'Tambah Pengguna',
                    'siswa' => $editRecord ? 'Ubah Siswa' : 'Tambah Siswa',
                    'guru' => $editRecord ? 'Ubah Guru' : 'Tambah Guru',
                    default => $editRecord ? 'Ubah Sesi Konseling' : 'Sesi Konseling',
                }
            ?></h5>
            <nav aria-label="breadcrumb">
                <ol class="m-0 flex list-none items-center gap-2 p-0 text-sm text-slate-500">
                    <li><a class="text-blue-600 hover:underline" href="dashboard.php">Home</a></li>
                    <li class="text-slate-400">/</li>
                    <li class="text-slate-600" id="breadcrumbActive"><?=
                        match ($type) {
                            'pengguna' => $editRecord ? 'Ubah Pengguna' : 'Form Pengguna',
                            'siswa' => $editRecord ? 'Ubah Siswa' : 'Form Siswa',
                            'guru' => $editRecord ? 'Ubah Guru' : 'Form Guru',
                            default => $editRecord ? 'Ubah Konseling' : 'Form Konseling',
                        }
                    ?></li>
                </ol>
            </nav>
        </header>

        <main class="p-4">
            <?php if ($errorMessage !== ''): ?>
                <div class="mb-3 rounded bg-red-50 p-3 text-red-700" role="alert"><?= escapeHtml($errorMessage) ?></div>
            <?php elseif (isset($_GET['saved'])): ?>
                <div class="mb-3 rounded bg-green-50 p-3 text-green-700" role="status"><?=
                    match ($_GET['saved']) {
                        'siswa' => 'Data siswa berhasil ditambahkan.',
                        'guru' => 'Data guru berhasil ditambahkan.',
                        default => 'Pengguna berhasil disimpan.',
                    }
                ?></div>
            <?php endif; ?>

            <div id="section-konseling" class="<?= $type === 'konseling' ? '' : 'hidden' ?> overflow-hidden rounded-md bg-white shadow-sm">
                <div class="bg-green-600 px-4 py-2 font-semibold text-white">
                    <i class="bi bi-pencil-square mr-1"></i> Form Input Konseling
                </div>
                <div class="p-4">
                    <form id="counselingForm" method="post">
                        <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
                        <input type="hidden" name="action" value="save_counseling">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <div class="mb-3">
                                    <label class="field-label">Siswa (`id_siswa`)</label>
                                    <select class="field-control" name="student_id" required>
                                        <option value="" disabled <?= !$editRecord ? 'selected' : '' ?>>-- Pilih Siswa --</option>
                                        <?php foreach ($students as $student): ?>
                                            <option value="<?= (int) $student['id_siswa'] ?>" <?= (int) ($editRecord['id_siswa'] ?? 0) === (int) $student['id_siswa'] ? 'selected' : '' ?>><?= escapeHtml($student['nama']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="field-label">Guru Pembimbing (`id_guru_bk`)</label>
                                    <select class="field-control" name="teacher_id" required>
                                        <option value="" disabled <?= !$editRecord ? 'selected' : '' ?>>-- Pilih Guru BK --</option>
                                        <?php foreach ($teachers as $teacher): ?>
                                            <option value="<?= (int) $teacher['id_guru'] ?>" <?= (int) ($editRecord['id_guru_bk'] ?? 0) === (int) $teacher['id_guru'] ? 'selected' : '' ?>><?= escapeHtml($teacher['nama']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="field-label">Kategori Masalah (`kategori_masalah`)</label>
                                    <select class="field-control" name="category" required>
                                        <?php foreach (['Konseling Belajar', 'Konseling Pribadi', 'Konseling Sosial', 'Konseling Karir'] as $category): ?>
                                            <option value="<?= escapeHtml($category) ?>" <?= ($editRecord['kategori_masalah'] ?? '') === $category ? 'selected' : '' ?>><?= escapeHtml($category) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="field-label">Tanggal (`tanggal`)</label>
                                    <input type="date" class="field-control" name="date" value="<?= escapeHtml($editRecord['tanggal'] ?? date('Y-m-d')) ?>" required>
                                </div>
                            </div>

                            <div>
                                <div class="mb-3">
                                    <label class="field-label">Deskripsi Permasalahan (`deskripsi_masalah`)</label>
                                    <textarea class="field-control" name="description" rows="4" placeholder="Tuliskan detail permasalahan siswa..." required><?= escapeHtml($editRecord['deskripsi_masalah'] ?? '') ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label class="field-label">Solusi / Tindak Lanjut (`solusi`)</label>
                                    <textarea class="field-control" name="solution" rows="4" placeholder="Tuliskan solusi atau rencana tindak lanjut..." required><?= escapeHtml($editRecord['solusi'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="mt-2 flex justify-end gap-2 border-t pt-3">
                            <a href="<?= escapeHtml($backUrl) ?>" class="btn-secondary rounded px-3 py-1.5">Kembali</a>
                            <button type="submit" class="rounded bg-green-600 px-4 py-1.5 text-white hover:bg-green-700"><?= $editRecord ? 'Simpan Perubahan' : 'Simpan Sesi' ?></button>
                        </div>
                    </form>
                </div>
            </div>

            <div id="section-pengguna" class="<?= $type === 'pengguna' ? '' : 'hidden' ?> overflow-hidden rounded-md bg-white shadow-sm">
                <div class="bg-blue-600 px-4 py-2 font-semibold text-white">
                    <i class="bi bi-person-fill-gear mr-1"></i> Form Input Pengguna (Tabel Akun)
                </div>
                <div class="p-4">
                    <form id="userForm" method="post">
                        <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
                        <input type="hidden" name="action" value="save_account">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="field-label">Username</label>
                                <input type="text" class="field-control" name="username" maxlength="50" value="<?= escapeHtml($editRecord['username'] ?? '') ?>" placeholder="Masukkan username login" required>
                            </div>

                            <div>
                                <label class="field-label">Password</label>
                                <input type="password" class="field-control" name="password" placeholder="<?= $editRecord ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' ?>" minlength="8" autocomplete="new-password" <?= $editRecord ? '' : 'required' ?>>
                            </div>

                            <div>
                                <label class="field-label">Tipe Akun</label>
                                <select class="field-control" id="tipeAkun" name="account_type" onchange="toggleRelasiAkun()" required>
                                    <option value="Admin" <?= ($editRecord['tipe_akun'] ?? '') === 'Admin' ? 'selected' : '' ?>>Admin (BK)</option>
                                    <option value="Wali Kelas" <?= ($editRecord['tipe_akun'] ?? '') === 'Wali Kelas' ? 'selected' : '' ?>>Wali Kelas</option>
                                    <option value="Siswa" <?= ($editRecord['tipe_akun'] ?? '') === 'Siswa' ? 'selected' : '' ?>>Siswa</option>
                                </select>
                            </div>

                            <div id="fieldGuru">
                                <label class="field-label">Relasi Guru (Opsional)</label>
                                <select class="field-control" name="teacher_id">
                                    <option value="">-- Pilih Guru --</option>
                                    <?php foreach ($teachers as $teacher): ?>
                                        <option value="<?= (int) $teacher['id_guru'] ?>" <?= (int) ($editRecord['id_guru'] ?? 0) === (int) $teacher['id_guru'] ? 'selected' : '' ?>><?= escapeHtml($teacher['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="hidden" id="fieldSiswa">
                                <label class="field-label">Relasi Siswa (Opsional)</label>
                                <select class="field-control" name="student_id">
                                <option value="">-- Pilih Siswa --</option>
                                <?php foreach ($students as $student): ?>
                                    <option value="<?= (int) $student['id_siswa'] ?>" <?= (int) ($editRecord['id_siswa'] ?? 0) === (int) $student['id_siswa'] ? 'selected' : '' ?>><?= escapeHtml($student['nama']) ?></option>
                                <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4 flex justify-end gap-2 border-t pt-3">
                            <a href="<?= escapeHtml($backUrl) ?>" class="btn-secondary rounded px-3 py-1.5">Kembali</a>
                            <button type="submit" class="rounded bg-blue-600 px-4 py-1.5 text-white hover:bg-blue-700"><?= $editRecord ? 'Simpan Perubahan' : 'Simpan Pengguna' ?></button>
                        </div>
                    </form>
                </div>
            </div>

            <div id="section-siswa" class="<?= $type === 'siswa' ? '' : 'hidden' ?> overflow-hidden rounded-md bg-white shadow-sm">
                <div class="bg-cyan-600 px-4 py-2 font-semibold text-white">
                    <i class="bi bi-person-plus-fill mr-1"></i> Form <?= $editRecord ? 'Ubah' : 'Tambah' ?> Siswa
                </div>
                <div class="p-4">
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
                        <input type="hidden" name="action" value="save_student">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="field-label" for="studentNisn">NISN</label>
                                <input id="studentNisn" type="text" class="field-control" name="identifier" maxlength="20" value="<?= escapeHtml($editRecord['nisn'] ?? '') ?>">
                            </div>
                            <div>
                                <label class="field-label" for="studentName">Nama Siswa</label>
                                <input id="studentName" type="text" class="field-control" name="name" maxlength="100" value="<?= escapeHtml($editRecord['nama'] ?? '') ?>" required>
                            </div>
                            <div>
                                <label class="field-label" for="studentGender">Jenis Kelamin</label>
                                <select id="studentGender" class="field-control" name="gender" required>
                                    <option value="">-- Pilih Jenis Kelamin --</option>
                                    <option value="Laki-laki" <?= ($editRecord['jenis_kelamin'] ?? '') === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                                    <option value="Perempuan" <?= ($editRecord['jenis_kelamin'] ?? '') === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                                </select>
                            </div>
                            <div>
                                <label class="field-label" for="studentBirthdate">Tanggal Lahir</label>
                                <input id="studentBirthdate" type="date" class="field-control" name="birthdate" value="<?= escapeHtml($editRecord['tanggal_lahir'] ?? '') ?>">
                            </div>
                            <div>
                                <label class="field-label" for="studentClass">Kelas</label>
                                <select id="studentClass" class="field-control" name="class_id">
                                    <option value="">-- Belum ditentukan --</option>
                                    <?php foreach ($classes as $class): ?>
                                        <option value="<?= (int) $class['id_kelas'] ?>" <?= (int) ($editRecord['id_kelas'] ?? 0) === (int) $class['id_kelas'] ? 'selected' : '' ?>><?= escapeHtml($class['nama_kelas']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="field-label" for="studentPhone">Nomor HP</label>
                                <input id="studentPhone" type="tel" class="field-control" name="phone" maxlength="20" value="<?= escapeHtml($editRecord['no_hp'] ?? '') ?>">
                            </div>
                        </div>
                        <p class="mt-3 text-sm text-slate-500">Akun login siswa dapat dibuat terpisah melalui menu Pengguna.</p>
                        <div class="mt-4 flex justify-end gap-2 border-t pt-3">
                            <a href="<?= escapeHtml($backUrl) ?>" class="btn-secondary rounded px-3 py-1.5">Kembali</a>
                            <button type="submit" class="rounded bg-cyan-600 px-4 py-1.5 text-white hover:bg-cyan-700"><?= $editRecord ? 'Simpan Perubahan' : 'Simpan Siswa' ?></button>
                        </div>
                    </form>
                </div>
            </div>

            <div id="section-guru" class="<?= $type === 'guru' ? '' : 'hidden' ?> overflow-hidden rounded-md bg-white shadow-sm">
                <div class="bg-indigo-600 px-4 py-2 font-semibold text-white">
                    <i class="bi bi-person-badge-fill mr-1"></i> Form <?= $editRecord ? 'Ubah' : 'Tambah' ?> Guru
                </div>
                <div class="p-4">
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
                        <input type="hidden" name="action" value="save_teacher">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="field-label" for="teacherNip">NIP</label>
                                <input id="teacherNip" type="text" class="field-control" name="identifier" maxlength="30" value="<?= escapeHtml($editRecord['nip'] ?? '') ?>">
                            </div>
                            <div>
                                <label class="field-label" for="teacherName">Nama Guru</label>
                                <input id="teacherName" type="text" class="field-control" name="name" maxlength="100" value="<?= escapeHtml($editRecord['nama'] ?? '') ?>" required>
                            </div>
                            <div>
                                <label class="field-label" for="teacherGender">Jenis Kelamin</label>
                                <select id="teacherGender" class="field-control" name="gender" required>
                                    <option value="">-- Pilih Jenis Kelamin --</option>
                                    <option value="Laki-laki" <?= ($editRecord['jenis_kelamin'] ?? '') === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                                    <option value="Perempuan" <?= ($editRecord['jenis_kelamin'] ?? '') === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                                </select>
                            </div>
                            <div>
                                <label class="field-label" for="teacherPhone">Nomor HP</label>
                                <input id="teacherPhone" type="tel" class="field-control" name="phone" maxlength="20" value="<?= escapeHtml($editRecord['no_hp'] ?? '') ?>">
                            </div>
                        </div>
                        <p class="mt-3 text-sm text-slate-500">Akun login guru dapat dibuat terpisah melalui menu Pengguna.</p>
                        <div class="mt-4 flex justify-end gap-2 border-t pt-3">
                            <a href="<?= escapeHtml($backUrl) ?>" class="btn-secondary rounded px-3 py-1.5">Kembali</a>
                            <button type="submit" class="rounded bg-indigo-600 px-4 py-1.5 text-white hover:bg-indigo-700"><?= $editRecord ? 'Simpan Perubahan' : 'Simpan Guru' ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
    function toggleRelasiAkun() {
        const typeField = document.getElementById('tipeAkun');
        if (!typeField) return;
        const tipe = typeField.value;
        const fieldGuru = document.getElementById('fieldGuru');
        const fieldSiswa = document.getElementById('fieldSiswa');
        fieldGuru.classList.toggle('hidden', tipe !== 'Wali Kelas');
        fieldSiswa.classList.toggle('hidden', tipe !== 'Siswa');
    }

    toggleRelasiAkun();
</script>
</body>
</html>