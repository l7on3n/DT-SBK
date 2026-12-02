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
    <!-- Sidebar -->
    <nav class="sidebar flex flex-col">
        <div class="brand flex items-center gap-2">
            <i class="bi bi-mortarboard-fill text-cyan-400"></i>
            <span>BK SMK 1</span>
        </div>

        <div class="flex items-center gap-2 border-b border-white/10 p-3">
            <i class="bi bi-person-circle text-3xl text-white"></i>
            <div>
                <div class="profile-copy text-sm font-semibold" id="profileName">Guru BK</div>
                <span class="rounded-full bg-green-600 px-2 py-1 text-xs text-white" style="font-size: 0.65rem;" id="profileRole">Guru BK</span>
            </div>
        </div>

        <ul class="mt-2 flex flex-col">
            <li>
                <a class="nav-link active" href="dashboard.php" aria-label="Dashboard" title="Dashboard">
                    <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                </a>
            </li>

            <div class="sidebar-heading">Menu Utama</div>
            <li>
                <a class="nav-link" href="form.php?type=konseling" aria-label="Konseling" title="Konseling">
                    <i class="bi bi-chat-dots-fill"></i><span>Konseling</span>
                </a>
            </li>
            <li>
                <a class="nav-link" id="navPengguna" href="form.php?type=pengguna" aria-label="Pengguna" title="Pengguna">
                    <i class="bi bi-people-fill"></i><span>Pengguna</span>
                </a>
            </li>
        </ul>

        <div class="mt-auto border-t border-white/10 p-3">
            <a href="login.php" class="flex w-full items-center justify-center gap-1 rounded border border-white px-2 py-1 text-sm text-white hover:bg-white hover:text-slate-800" onclick="sessionStorage.removeItem('bkSession')">
                <i class="bi bi-box-arrow-left"></i><span class="logout-label">Keluar</span>
            </a>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="flex flex-1 flex-col">
        <!-- Top Navbar -->
        <header class="flex items-center justify-between bg-white px-4 py-3 shadow-sm">
            <h5 class="m-0 font-semibold text-slate-900" id="dashboardTitle">Dashboard &amp; Rekap Konseling</h5>
            <nav aria-label="breadcrumb">
                <ol class="m-0 flex list-none items-center gap-2 p-0 text-sm text-slate-500">
                    <li><a class="text-blue-600 hover:underline" href="dashboard.php">Home</a></li>
                    <li class="text-slate-400">/</li>
                    <li class="text-slate-600">Dashboard</li>
                </ol>
            </nav>
        </header>

        <!-- Content Body -->
        <main class="p-4">
            <!-- Info Boxes -->
            <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4" id="summaryCards">
                <div>
                    <div class="rounded-md bg-cyan-500 text-white shadow-sm">
                        <div class="flex items-center justify-between p-4">
                            <div>
                                <h3 class="m-0 font-bold" id="totalStudents">124</h3>
                                <div class="text-sm">Total Siswa</div>
                            </div>
                            <i class="bi bi-people text-4xl opacity-50"></i>
                        </div>
                    </div>
                </div>
                <div>
                    <div class="rounded-md bg-green-600 text-white shadow-sm">
                        <div class="flex items-center justify-between p-4">
                            <div>
                                <h3 class="m-0 font-bold">4</h3>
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
                                <h3 class="m-0 font-bold" id="totalSessions">0</h3>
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
                                <h3 class="m-0 font-bold">12</h3>
                                <div class="text-sm">Total Akun </div>
                            </div>
                            <i class="bi bi-shield-lock text-4xl opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Data Konseling -->
            <div class="overflow-hidden rounded-md bg-white shadow-sm">
                <div class="flex items-center justify-between bg-blue-600 px-4 py-2 text-white">
                    <span class="font-semibold" id="tableTitle"><i class="bi bi-table mr-2"></i>Data Sesi Konseling Terbaru</span>
                    <a id="addSessionButton" href="form.php?type=konseling" class="rounded bg-white px-3 py-1.5 text-sm font-semibold text-blue-700 hover:bg-blue-50">
                        <i class="bi bi-plus-circle mr-1"></i> Tambah Konseling
                    </a>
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
                            <tbody id="recordsBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
    const session = JSON.parse(sessionStorage.getItem('bkSession') || 'null');
    if (!session) window.location.replace('login.php');

    const storageKey = 'bkCounselingRecords';
    const defaultRecords = [
        { id: 'sample-1', studentId: '1', student: 'Budi Santoso', teacher: 'Guru BK Hebat', category: 'Konseling Belajar', date: '2026-11-17', description: 'Sulit mengikuti pelajaran untuk beberapa guru', solution: 'Mencoba untuk ikut kelas tambahan' },
        { id: 'sample-2', studentId: '2', student: 'Siti Aminah', teacher: 'Guru BK Hebat', category: 'Konseling Pribadi', date: '2026-11-15', description: 'Kurang percaya diri saat presentasi di kelas', solution: 'Latihan komunikasi bertahap dengan wali kelas' }
    ];
    if (!localStorage.getItem(storageKey)) localStorage.setItem(storageKey, JSON.stringify(defaultRecords));

    const records = JSON.parse(localStorage.getItem(storageKey) || '[]');
    const isStudent = session?.role === 'Siswa';
    document.getElementById('profileName').textContent = session?.name || 'Guru BK';
    document.getElementById('profileRole').textContent = session?.role || 'Guru BK';
    document.getElementById('navPengguna').classList.toggle('hidden', isStudent);
    document.getElementById('summaryCards').classList.toggle('hidden', isStudent);
    document.getElementById('addSessionButton').classList.toggle('hidden', isStudent);
    document.getElementById('dashboardTitle').textContent = isStudent ? 'Riwayat Konseling' : 'Dashboard & Rekap Konseling';
    document.getElementById('tableTitle').innerHTML = `<i class="bi bi-table me-2"></i>${isStudent ? 'Riwayat Konseling Saya' : 'Data Sesi Konseling Terbaru'}`;

    const visibleRecords = isStudent ? records.filter((record) => record.studentId === String(session.studentId)) : records;
    document.getElementById('totalSessions').textContent = records.length;
    document.getElementById('totalStudents').textContent = new Set(records.map((record) => record.studentId)).size;
    const recordsBody = document.getElementById('recordsBody');
    if (isStudent) document.querySelectorAll('.action-column').forEach((cell) => cell.classList.add('hidden'));

    visibleRecords.forEach((record, index) => {
        const row = document.createElement('tr');
        const values = [index + 1, new Date(`${record.date}T00:00:00`).toLocaleDateString('id-ID'), record.student, record.teacher, record.category, record.description, record.solution];
        values.forEach((value, cellIndex) => {
            const cell = document.createElement('td');
            if (cellIndex === 4) {
                const badge = document.createElement('span');
                badge.className = 'inline-block rounded-full bg-cyan-400 px-2 py-1 text-xs text-slate-900';
                badge.textContent = value;
                cell.appendChild(badge);
            } else {
                cell.textContent = value;
            }
            row.appendChild(cell);
        });
        if (!isStudent) {
            const actions = document.createElement('td');
            actions.className = 'whitespace-nowrap';
            actions.innerHTML = `<a href="form.php?type=konseling&id=${encodeURIComponent(record.id)}" class="mr-1 inline-block rounded bg-yellow-400 px-2 py-1 text-slate-900 hover:bg-yellow-500" aria-label="Ubah sesi"><i class="bi bi-pencil"></i></a> <button type="button" class="rounded bg-red-600 px-2 py-1 text-white hover:bg-red-700" aria-label="Hapus sesi"><i class="bi bi-trash"></i></button>`;
            actions.querySelector('button').addEventListener('click', () => {
                if (!window.confirm(`Hapus sesi konseling ${record.student}?`)) return;
                const remaining = JSON.parse(localStorage.getItem(storageKey) || '[]').filter((item) => item.id !== record.id);
                localStorage.setItem(storageKey, JSON.stringify(remaining));
                window.location.reload();
            });
            row.appendChild(actions);
        }
        recordsBody.appendChild(row);
    });

    if (visibleRecords.length === 0) {
        const emptyRow = document.createElement('tr');
        const emptyCell = document.createElement('td');
        emptyCell.colSpan = isStudent ? 7 : 8;
        emptyCell.className = 'py-4 text-center text-slate-500';
        emptyCell.textContent = 'Belum ada sesi konseling.';
        emptyRow.appendChild(emptyCell);
        recordsBody.appendChild(emptyRow);
    }
</script>
</body>
</html>