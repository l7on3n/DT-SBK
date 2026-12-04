<?php
require_once __DIR__ . '/auth.php';
requireLogin();

$role = $_SESSION['role'];
$isStudent = $role === 'Siswa';
$profileName = $_SESSION['username'];
if ($isStudent && $_SESSION['student_id'] !== null) {
    $nameQuery = $conn->prepare('SELECT nama FROM siswa WHERE id_siswa = ?');
    $nameQuery->bind_param('i', $_SESSION['student_id']);
    $nameQuery->execute();
    $profileName = $nameQuery->get_result()->fetch_column() ?: $profileName;
} elseif (!$isStudent && $_SESSION['teacher_id'] !== null) {
    $nameQuery = $conn->prepare('SELECT nama FROM guru WHERE id_guru = ?');
    $nameQuery->bind_param('i', $_SESSION['teacher_id']);
    $nameQuery->execute();
    $profileName = $nameQuery->get_result()->fetch_column() ?: $profileName;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_session'])) {
    verifyCsrfToken();
    if ($isStudent) {
        http_response_code(403);
        exit('You do not have permission to delete counseling records.');
    }
    $sessionId = filter_var($_POST['delete_session'], FILTER_VALIDATE_INT);
    if ($sessionId === false || $sessionId < 1) {
        http_response_code(400);
        exit('Invalid counseling record.');
    }
    $delete = $conn->prepare('DELETE FROM konseling WHERE id_konseling = ?');
    $delete->bind_param('i', $sessionId);
    $delete->execute();
    header('Location: dashboard.php');
    exit;
}

if ($isStudent) {
    if ($_SESSION['student_id'] === null) {
        $records = [];
    } else {
        $recordsQuery = $conn->prepare(
            'SELECT k.id_konseling, k.tanggal, s.nama AS student_name, g.nama AS teacher_name,
                    k.kategori_masalah, k.deskripsi_masalah, k.solusi
             FROM konseling k
             JOIN siswa s ON s.id_siswa = k.id_siswa
             JOIN guru g ON g.id_guru = k.id_guru_bk
             WHERE k.id_siswa = ? ORDER BY k.tanggal DESC, k.id_konseling DESC'
        );
        $recordsQuery->bind_param('i', $_SESSION['student_id']);
        $recordsQuery->execute();
        $records = $recordsQuery->get_result()->fetch_all(MYSQLI_ASSOC);
    }
} else {
    $recordsQuery = $conn->prepare(
        'SELECT k.id_konseling, k.tanggal, s.nama AS student_name, g.nama AS teacher_name,
                k.kategori_masalah, k.deskripsi_masalah, k.solusi
         FROM konseling k
         JOIN siswa s ON s.id_siswa = k.id_siswa
         JOIN guru g ON g.id_guru = k.id_guru_bk
         ORDER BY k.tanggal DESC, k.id_konseling DESC'
    );
    $recordsQuery->execute();
    $records = $recordsQuery->get_result()->fetch_all(MYSQLI_ASSOC);
}

$counts = [];
foreach (['siswa', 'guru', 'konseling', 'akun'] as $table) {
    $counts[$table] = (int) $conn->query("SELECT COUNT(*) FROM `$table`")->fetch_row()[0];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - BKSekolah</title>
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
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: #0d6efd;
            color: #fff;
        }
        .records-table { width: 100%; border-collapse: collapse; }
        .records-table th, .records-table td { border: 1px solid #dee2e6; padding: 0.5rem; text-align: left; vertical-align: middle; }
        .records-table tbody tr:hover { background-color: rgba(0,0,0,0.03); }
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
                <a class="nav-link active" href="dashboard.php" aria-label="Konseling" title="Konseling">
                    <i class="bi bi-chat-dots-fill"></i><span>Konseling</span>
                </a>
            </li>
            <?php if ($role === 'Admin'): ?>
                <li>
                    <a class="nav-link" href="data.php?type=pengguna" aria-label="Pengguna" title="Pengguna">
                        <i class="bi bi-people-fill"></i><span>Pengguna</span>
                    </a>
                </li>
                <li>
                    <a class="nav-link" href="data.php?type=siswa" aria-label="Siswa" title="Siswa">
                        <i class="bi bi-person-fill"></i><span>Siswa</span>
                    </a>
                </li>
                <li>
                    <a class="nav-link" href="data.php?type=guru" aria-label="Guru" title="Guru">
                        <i class="bi bi-person-badge-fill"></i><span>Guru</span>
                    </a>
                </li>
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
            <h5 class="m-0 font-semibold text-slate-900" id="dashboardTitle"><?= $isStudent ? 'Riwayat Konseling' : 'Data Konseling' ?></h5>
            <nav aria-label="breadcrumb">
                <ol class="m-0 flex list-none items-center gap-2 p-0 text-sm text-slate-500">
                    <li><a class="text-blue-600 hover:underline" href="dashboard.php">Home</a></li>
                    <li class="text-slate-400">/</li>
                    <li class="text-slate-600">Konseling</li>
                </ol>
            </nav>
        </header>

        <main class="p-4">
            <?php if (!$isStudent): ?>
            <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4" id="summaryCards">
                <div>
                    <div class="rounded-md bg-cyan-500 text-white shadow-sm">
                        <div class="flex items-center justify-between p-4">
                            <div>
                                <h3 class="m-0 font-bold"><?= $counts['siswa'] ?></h3>
                                <div class="text-sm">Total Siswa</div>
                            </div>
                            <?php endif; ?>
                            <i class="bi bi-people text-4xl opacity-50"></i>
                        </div>
                    </div>
                </div>
                <div>
                    <div class="rounded-md bg-green-600 text-white shadow-sm">
                        <div class="flex items-center justify-between p-4">
                            <div>
                                <h3 class="m-0 font-bold"><?= $counts['guru'] ?></h3>
                                <div class="text-sm">Total Guru BK</div>
                            </div>
                            <i class="bi bi-person-badge text-4xl opacity-50"></i>
                        </div>
                    </div>
                </div>
                <div>
                    <div class="rounded-md bg-yellow-400 text-slate-900 shadow-sm">
                        <div class="flex items-center justify-between p-4">
                            <div>
                                <h3 class="m-0 font-bold"><?= $counts['konseling'] ?></h3>
                                <div class="text-sm">Sesi Konseling</div>
                            </div>
                            <i class="bi bi-chat-square-text text-4xl opacity-50"></i>
                        </div>
                    </div>
                </div>
                <div>
                    <div class="rounded-md bg-red-600 text-white shadow-sm">
                        <div class="flex items-center justify-between p-4">
                            <div>
                                <h3 class="m-0 font-bold"><?= $counts['akun'] ?></h3>
                                <div class="text-sm">Total Akun </div>
                            </div>
                            <i class="bi bi-shield-lock text-4xl opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="overflow-hidden rounded-md bg-white shadow-sm">
                <div class="flex items-center justify-between bg-blue-600 px-4 py-2 text-white">
                    <span class="font-semibold" id="tableTitle"><i class="bi bi-table mr-2"></i><?= $isStudent ? 'Riwayat Konseling Saya' : 'Data Sesi Konseling Terbaru' ?></span>
                    <?php if (!$isStudent): ?>
                        <a id="addSessionButton" href="form.php?type=konseling" class="rounded bg-white px-3 py-1.5 text-sm font-semibold text-blue-700 hover:bg-blue-50">
                            <i class="bi bi-plus-circle mr-1"></i> Tambah Konseling
                        </a>
                    <?php endif; ?>
                </div>
                <div class="p-4">
                    <div class="overflow-x-auto">
                        <table class="records-table text-sm">
                            <thead class="bg-slate-100">
                                <tr>
                                    <th class="whitespace-nowrap" width="5%">#</th>
                                    <th>Tanggal</th>
                                    <th>Nama Siswa</th>
                                    <th>Guru BK</th>
                                    <th>Kategori Masalah</th>
                                    <th>Deskripsi Masalah</th>
                                    <th>Solusi </th>
                                    <th width="12%" class="action-column">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($records === []): ?>
                                    <tr><td colspan="<?= $isStudent ? 7 : 8 ?>" class="py-4 text-center text-slate-500">Belum ada sesi konseling di database.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($records as $index => $record): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><?= escapeHtml(date('d/m/Y', strtotime($record['tanggal']))) ?></td>
                                            <td><?= escapeHtml($record['student_name']) ?></td>
                                            <td><?= escapeHtml($record['teacher_name']) ?></td>
                                            <td><span class="inline-block rounded-full bg-cyan-400 px-2 py-1 text-xs text-slate-900"><?= escapeHtml($record['kategori_masalah']) ?></span></td>
                                            <td><?= escapeHtml($record['deskripsi_masalah']) ?></td>
                                            <td><?= escapeHtml($record['solusi']) ?></td>
                                            <?php if (!$isStudent): ?>
                                                <td class="whitespace-nowrap">
                                                    <a href="form.php?type=konseling&amp;id=<?= (int) $record['id_konseling'] ?>" class="mr-1 inline-block rounded bg-yellow-400 px-2 py-1 text-slate-900 hover:bg-yellow-500" aria-label="Ubah sesi"><i class="bi bi-pencil"></i></a>
                                                    <form method="post" class="inline" onsubmit="return confirm('Hapus sesi konseling ini?')">
                                                        <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
                                                        <button type="submit" name="delete_session" value="<?= (int) $record['id_konseling'] ?>" class="rounded bg-red-600 px-2 py-1 text-white hover:bg-red-700" aria-label="Hapus sesi"><i class="bi bi-trash"></i></button>
                                                    </form>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

</body>
</html>