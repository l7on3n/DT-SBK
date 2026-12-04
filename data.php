<?php
require_once __DIR__ . '/auth.php';
requireLogin();
requireAdmin();

$types = ['pengguna', 'siswa', 'guru'];
$requestedType = $_GET['type'] ?? 'pengguna';
$type = is_string($requestedType) && in_array($requestedType, $types, true)
    ? $requestedType
    : 'pengguna';
$titles = [
    'pengguna' => 'Pengguna',
    'siswa' => 'Siswa',
    'guru' => 'Guru',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $recordId = filter_var($_POST['record_id'] ?? null, FILTER_VALIDATE_INT);
    if ($recordId === false || $recordId < 1) {
        http_response_code(400);
        exit('Data yang dipilih tidak valid.');
    }

    $transactionStarted = false;
    try {
        if ($type === 'pengguna') {
            if ($recordId === (int) $_SESSION['account_id']) {
                throw new InvalidArgumentException('Akun yang sedang digunakan tidak dapat dihapus.');
            }
            $delete = $conn->prepare('DELETE FROM akun WHERE id_akun = ?');
        } elseif ($type === 'siswa') {
            $conn->begin_transaction();
            $transactionStarted = true;
            $lock = $conn->prepare('SELECT id_siswa FROM siswa WHERE id_siswa = ? FOR UPDATE');
            $lock->bind_param('i', $recordId);
            $lock->execute();
            if (!$lock->get_result()->fetch_assoc()) {
                throw new InvalidArgumentException('Data tidak ditemukan atau sudah dihapus.');
            }
            $counselingCheck = $conn->prepare('SELECT COUNT(*) FROM konseling WHERE id_siswa = ?');
            $counselingCheck->bind_param('i', $recordId);
            $counselingCheck->execute();
            if ((int) $counselingCheck->get_result()->fetch_column() > 0) {
                throw new InvalidArgumentException('Siswa memiliki riwayat konseling. Hapus atau pindahkan riwayatnya terlebih dahulu.');
            }
            $accountCheck = $conn->prepare('SELECT COUNT(*) FROM akun WHERE id_siswa = ?');
            $accountCheck->bind_param('i', $recordId);
            $accountCheck->execute();
            if ((int) $accountCheck->get_result()->fetch_column() > 0) {
                throw new InvalidArgumentException('Siswa masih terhubung ke akun. Hapus akun terkait terlebih dahulu.');
            }
            $delete = $conn->prepare('DELETE FROM siswa WHERE id_siswa = ?');
        } else {
            $conn->begin_transaction();
            $transactionStarted = true;
            $lock = $conn->prepare('SELECT id_guru FROM guru WHERE id_guru = ? FOR UPDATE');
            $lock->bind_param('i', $recordId);
            $lock->execute();
            if (!$lock->get_result()->fetch_assoc()) {
                throw new InvalidArgumentException('Data tidak ditemukan atau sudah dihapus.');
            }
            $counselingCheck = $conn->prepare('SELECT COUNT(*) FROM konseling WHERE id_guru_bk = ?');
            $counselingCheck->bind_param('i', $recordId);
            $counselingCheck->execute();
            if ((int) $counselingCheck->get_result()->fetch_column() > 0) {
                throw new InvalidArgumentException('Guru memiliki riwayat konseling dan tidak dapat dihapus.');
            }
            $accountCheck = $conn->prepare('SELECT COUNT(*) FROM akun WHERE id_guru = ?');
            $accountCheck->bind_param('i', $recordId);
            $accountCheck->execute();
            if ((int) $accountCheck->get_result()->fetch_column() > 0) {
                throw new InvalidArgumentException('Guru masih terhubung ke akun. Hapus akun terkait terlebih dahulu.');
            }
            $delete = $conn->prepare('DELETE FROM guru WHERE id_guru = ?');
        }

        $delete->bind_param('i', $recordId);
        $delete->execute();
        if ($delete->affected_rows !== 1) {
            throw new InvalidArgumentException('Data tidak ditemukan atau sudah dihapus.');
        }
        if ($transactionStarted) {
            $conn->commit();
        }
        header('Location: data.php?type=' . $type . '&status=deleted');
        exit;
    } catch (InvalidArgumentException $error) {
        if ($transactionStarted) {
            $conn->rollback();
        }
        header('Location: data.php?type=' . $type . '&error=' . rawurlencode($error->getMessage()));
        exit;
    } catch (mysqli_sql_exception $error) {
        if ($transactionStarted) {
            $conn->rollback();
        }
        error_log('Record deletion failed: ' . $error->getMessage());
        header('Location: data.php?type=' . $type . '&error=' . rawurlencode('Data tidak dapat dihapus karena masih digunakan.'));
        exit;
    }
}

if ($type === 'pengguna') {
    $records = $conn->query(
        'SELECT a.id_akun, a.username, a.tipe_akun, g.nama AS nama_guru, s.nama AS nama_siswa
         FROM akun a
         LEFT JOIN guru g ON g.id_guru = a.id_guru
         LEFT JOIN siswa s ON s.id_siswa = a.id_siswa
         ORDER BY a.username'
    )->fetch_all(MYSQLI_ASSOC);
} elseif ($type === 'siswa') {
    $records = $conn->query(
        'SELECT s.id_siswa, s.nisn, s.nama, s.jenis_kelamin, s.tanggal_lahir, s.no_hp,
                k.nama_kelas
         FROM siswa s
         LEFT JOIN kelas k ON k.id_kelas = s.id_kelas
         ORDER BY s.nama'
    )->fetch_all(MYSQLI_ASSOC);
} else {
    $records = $conn->query(
        'SELECT id_guru, nip, nama, jenis_kelamin, no_hp FROM guru ORDER BY nama'
    )->fetch_all(MYSQLI_ASSOC);
}

$profileName = $_SESSION['username'];
if ($_SESSION['teacher_id'] !== null) {
    $profileQuery = $conn->prepare('SELECT nama FROM guru WHERE id_guru = ?');
    $profileQuery->bind_param('i', $_SESSION['teacher_id']);
    $profileQuery->execute();
    $profileName = $profileQuery->get_result()->fetch_column() ?: $profileName;
}

$successMessages = [
    'saved' => 'Data berhasil disimpan.',
    'deleted' => 'Data berhasil dihapus.',
];
$status = $_GET['status'] ?? '';
$errorMessage = is_string($_GET['error'] ?? null) ? $_GET['error'] : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeHtml($titles[$type]) ?> - BKSekolah</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; overflow-x: hidden; }
        .sidebar { width: 250px; min-height: 100vh; background-color: #1e3a5f; color: #fff; flex-shrink: 0; }
        .sidebar .brand { padding: 15px 20px; font-size: 1.1rem; font-weight: bold; background-color: #162c49; }
        .sidebar .nav-link { color: #cfd8dc; padding: 12px 20px; border-radius: 4px; margin: 2px 10px; display: flex; align-items: center; gap: 10px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background-color: #0d6efd; color: #fff; }
        .sidebar-heading { font-size: .75rem; text-transform: uppercase; letter-spacing: .5px; color: #90a4ae; padding: 15px 20px 5px; }
        .records-table { width: 100%; border-collapse: collapse; }
        .records-table th, .records-table td { border: 1px solid #dee2e6; padding: .5rem; text-align: left; vertical-align: middle; }
        .records-table tbody tr:hover { background-color: rgba(0,0,0,.03); }
        @media (max-width: 767.98px) {
            .sidebar { width: 72px; }
            .sidebar .brand span, .sidebar .profile-copy, .sidebar .nav-link span, .sidebar-heading, .sidebar .logout-label { display: none; }
            .sidebar .brand, .sidebar .nav-link { justify-content: center; padding-inline: 8px; }
            .sidebar .nav-link i { font-size: 1.15rem; }
            main { padding: 1rem !important; }
        }
    </style>
</head>
<body>
<div class="flex">
    <nav class="sidebar flex flex-col">
        <div class="brand flex items-center gap-2"><i class="bi bi-mortarboard-fill text-cyan-400"></i><span>BK SMK 1</span></div>
        <div class="flex items-center gap-2 border-b border-white/10 p-3">
            <i class="bi bi-person-circle text-3xl text-white"></i>
            <div>
                <div class="profile-copy text-sm font-semibold"><?= escapeHtml($profileName) ?></div>
                <span class="rounded-full bg-green-600 px-2 py-1 text-xs text-white"><?= escapeHtml($_SESSION['role']) ?></span>
            </div>
        </div>
        <ul class="mt-2 flex flex-col">
            <li class="sidebar-heading">Menu Utama</li>
            <li><a class="nav-link" href="dashboard.php"><i class="bi bi-chat-dots-fill"></i><span>Konseling</span></a></li>
            <li><a class="nav-link <?= $type === 'pengguna' ? 'active' : '' ?>" href="data.php?type=pengguna"><i class="bi bi-people-fill"></i><span>Pengguna</span></a></li>
            <li><a class="nav-link <?= $type === 'siswa' ? 'active' : '' ?>" href="data.php?type=siswa"><i class="bi bi-person-fill"></i><span>Siswa</span></a></li>
            <li><a class="nav-link <?= $type === 'guru' ? 'active' : '' ?>" href="data.php?type=guru"><i class="bi bi-person-badge-fill"></i><span>Guru</span></a></li>
        </ul>
        <div class="mt-auto border-t border-white/10 p-3">
            <a href="logout.php" class="flex w-full items-center justify-center gap-1 rounded border border-white px-2 py-1 text-sm text-white hover:bg-white hover:text-slate-800">
                <i class="bi bi-box-arrow-left"></i><span class="logout-label">Keluar</span>
            </a>
        </div>
    </nav>

    <div class="flex flex-1 flex-col">
        <header class="flex items-center justify-between bg-white px-4 py-3 shadow-sm">
            <h1 class="m-0 text-lg font-semibold text-slate-900">Data <?= escapeHtml($titles[$type]) ?></h1>
            <nav aria-label="breadcrumb">
                <ol class="m-0 flex list-none items-center gap-2 p-0 text-sm text-slate-500">
                    <li><a class="text-blue-600 hover:underline" href="dashboard.php">Home</a></li>
                    <li>/</li><li class="text-slate-600"><?= escapeHtml($titles[$type]) ?></li>
                </ol>
            </nav>
        </header>
        <main class="p-4">
            <?php if ($errorMessage !== ''): ?>
                <div class="mb-3 rounded bg-red-50 p-3 text-red-700" role="alert"><?= escapeHtml($errorMessage) ?></div>
            <?php elseif (is_string($status) && isset($successMessages[$status])): ?>
                <div class="mb-3 rounded bg-green-50 p-3 text-green-700" role="status"><?= escapeHtml($successMessages[$status]) ?></div>
            <?php endif; ?>
            <section class="overflow-hidden rounded-md bg-white shadow-sm">
                <div class="flex items-center justify-between bg-blue-600 px-4 py-2 text-white">
                    <h2 class="m-0 font-semibold"><i class="bi bi-table mr-2"></i>Daftar <?= escapeHtml($titles[$type]) ?></h2>
                    <a href="form.php?type=<?= escapeHtml($type) ?>" class="rounded bg-white px-3 py-1.5 text-sm font-semibold text-blue-700 hover:bg-blue-50">
                        <i class="bi bi-plus-circle mr-1"></i>Tambah <?= escapeHtml($type === 'pengguna' ? 'Pengguna' : $titles[$type]) ?>
                    </a>
                </div>
                <div class="overflow-x-auto p-4">
                    <table class="records-table text-sm">
                        <thead class="bg-slate-100">
                            <tr>
                                <th>#</th>
                                <?php if ($type === 'pengguna'): ?>
                                    <th>Username</th><th>Tipe Akun</th><th>Terhubung Dengan</th>
                                <?php elseif ($type === 'siswa'): ?>
                                    <th>NISN</th><th>Nama</th><th>Jenis Kelamin</th><th>Tanggal Lahir</th><th>Kelas</th><th>Nomor HP</th>
                                <?php else: ?>
                                    <th>NIP</th><th>Nama</th><th>Jenis Kelamin</th><th>Nomor HP</th>
                                <?php endif; ?>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($records === []): ?>
                                <tr><td colspan="<?= $type === 'siswa' ? 8 : ($type === 'pengguna' ? 5 : 6) ?>" class="py-4 text-center text-slate-500">Belum ada data <?= escapeHtml(strtolower($titles[$type])) ?>.</td></tr>
                            <?php else: ?>
                                <?php foreach ($records as $index => $record): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <?php if ($type === 'pengguna'): ?>
                                            <td><?= escapeHtml($record['username']) ?></td>
                                            <td><?= escapeHtml($record['tipe_akun']) ?></td>
                                            <td><?= escapeHtml($record['nama_guru'] ?? $record['nama_siswa'] ?? '-') ?></td>
                                        <?php elseif ($type === 'siswa'): ?>
                                            <td><?= escapeHtml($record['nisn'] ?? '-') ?></td>
                                            <td><?= escapeHtml($record['nama']) ?></td>
                                            <td><?= escapeHtml($record['jenis_kelamin'] ?? '-') ?></td>
                                            <td><?= escapeHtml($record['tanggal_lahir'] ?? '-') ?></td>
                                            <td><?= escapeHtml($record['nama_kelas'] ?? '-') ?></td>
                                            <td><?= escapeHtml($record['no_hp'] ?? '-') ?></td>
                                        <?php else: ?>
                                            <td><?= escapeHtml($record['nip'] ?? '-') ?></td>
                                            <td><?= escapeHtml($record['nama']) ?></td>
                                            <td><?= escapeHtml($record['jenis_kelamin'] ?? '-') ?></td>
                                            <td><?= escapeHtml($record['no_hp'] ?? '-') ?></td>
                                        <?php endif; ?>
                                        <td class="whitespace-nowrap">
                                            <a href="form.php?type=<?= escapeHtml($type) ?>&amp;id=<?= (int) $record[$type === 'pengguna' ? 'id_akun' : ($type === 'siswa' ? 'id_siswa' : 'id_guru')] ?>"
                                               class="mr-1 inline-block rounded bg-yellow-400 px-2 py-1 text-slate-900 hover:bg-yellow-500" aria-label="Ubah data">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form method="post" class="inline" onsubmit="return confirm('Hapus data ini?')">
                                                <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
                                                <input type="hidden" name="record_id" value="<?= (int) $record[$type === 'pengguna' ? 'id_akun' : ($type === 'siswa' ? 'id_siswa' : 'id_guru')] ?>">
                                                <button type="submit" class="rounded bg-red-600 px-2 py-1 text-white hover:bg-red-700" aria-label="Hapus data"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</div>
</body>
</html>
