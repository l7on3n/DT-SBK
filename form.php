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
        .form-tab { color: #0d6efd; background: transparent; border-radius: 0.375rem; }
        .form-tab:hover { background: #e9ecef; }
        .form-tab.active { color: #fff; background: #0d6efd; }
        .nav-tabs { margin: 0; padding: 0; list-style: none; }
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
                <a class="nav-link" href="dashboard.php" aria-label="Dashboard" title="Dashboard">
                    <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                </a>
            </li>

            <div class="sidebar-heading">Menu Utama</div>
            <li>
                <a class="nav-link active" id="nav-konseling" aria-label="Konseling" title="Konseling" onclick="switchForm('konseling')">
                    <i class="bi bi-chat-dots-fill"></i><span>Konseling</span>
                </a>
            </li>
            <li>
                <a class="nav-link" id="nav-pengguna" aria-label="Pengguna" title="Pengguna" onclick="switchForm('pengguna')">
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
        <header class="flex items-center justify-between bg-white px-4 py-3 shadow-sm">
            <h5 class="m-0 font-semibold text-slate-900" id="pageTitle">Sesi Konseling</h5>
            <nav aria-label="breadcrumb">
                <ol class="m-0 flex list-none items-center gap-2 p-0 text-sm text-slate-500">
                    <li><a class="text-blue-600 hover:underline" href="dashboard.php">Home</a></li>
                    <li class="text-slate-400">/</li>
                    <li class="text-slate-600" id="breadcrumbActive">Form Konseling</li>
                </ol>
            </nav>
        </header>

        <main class="p-4">
            <div class="mb-4 hidden rounded border border-cyan-200 bg-cyan-50 p-4 text-cyan-900" id="studentNotice">
                <h5 class="mb-2 font-semibold">Akses siswa</h5>
                <p class="mb-3">Halaman ini hanya dapat dikelola oleh guru BK. Riwayat konseling Anda tersedia dalam mode baca-saja.</p>
                        <a href="dashboard.php" class="inline-block rounded bg-blue-600 px-2 py-1 text-sm text-white hover:bg-blue-700">Lihat riwayat konseling</a>
            </div>
            <!-- Navigasi Switcher Tipe Form -->
            <ul class="nav-tabs mb-3 flex gap-1">
                <li>
                    <button class="form-tab active px-4 py-2" id="btn-tab-konseling" onclick="switchForm('konseling')">
                        <i class="bi bi-chat-left-text mr-1"></i> Tipe 1: Form Konseling
                    </button>
                </li>
                <li>
                    <button class="form-tab px-4 py-2" id="btn-tab-pengguna" onclick="switchForm('pengguna')">
                        <i class="bi bi-person-plus mr-1"></i> Tipe 2: Form Pengguna
                    </button>
                </li>
            </ul>

            <!-- TIPE FORM 1: FORM INPUT KONSELING -->
            <div id="section-konseling" class="overflow-hidden rounded-md bg-white shadow-sm">
                <div class="bg-green-600 px-4 py-2 font-semibold text-white">
                    <i class="bi bi-pencil-square mr-1"></i> Form Input Konseling
                </div>
                <div class="p-4">
                    <form id="counselingForm">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <!-- Kolom Kiri -->
                            <div>
                                <div class="mb-3">
                                    <label class="field-label">Siswa (`id_siswa`)</label>
                                    <select class="field-control" name="studentId" required>
                                        <option value="" selected disabled>-- Pilih Siswa --</option>
                                        <option value="1">Faturrahman (XI PPLG )</option>
                                        <option value="2">Fadil (XI TJKT 2)</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="field-label">Guru Pembimbing (`id_guru_bk`)</label>
                                    <select class="field-control" name="teacher" required>
                                        <option value="" selected disabled>-- Pilih Guru BK --</option>
                                        <option value="1">pak joy, S.Pd</option>
                                        <option value="2">Drs. Ahmad Fauzi</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="field-label">Kategori Masalah (`kategori_masalah`)</label>
                                    <select class="field-control" name="category" required>
                                        <option value="Konseling Belajar">Konseling Belajar</option>
                                        <option value="Konseling Pribadi">Konseling Pribadi</option>
                                        <option value="Konseling Sosial">Konseling Sosial</option>
                                        <option value="Konseling Karir">Konseling Karir</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="field-label">Tanggal (`tanggal`)</label>
                                    <input type="date" class="field-control" name="date" required>
                                </div>
                            </div>

                            <!-- Kolom Kanan -->
                            <div>
                                <div class="mb-3">
                                    <label class="field-label">Deskripsi Permasalahan (`deskripsi_masalah`)</label>
                                    <textarea class="field-control" name="description" rows="4" placeholder="Tuliskan detail permasalahan siswa..." required></textarea>
                                </div>

                                <div class="mb-3">
                                    <label class="field-label">Solusi / Tindak Lanjut (`solusi`)</label>
                                    <textarea class="field-control" name="solution" rows="4" placeholder="Tuliskan solusi atau rencana tindak lanjut..." required></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="mt-2 flex justify-end gap-2 border-t pt-3">
                            <a href="dashboard.php" class="btn-secondary rounded px-3 py-1.5">Kembali</a>
                            <button type="submit" class="rounded bg-green-600 px-4 py-1.5 text-white hover:bg-green-700">Simpan Sesi</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- TIPE FORM 2: FORM INPUT PENGGUNA (AKUN) -->
            <div id="section-pengguna" class="hidden overflow-hidden rounded-md bg-white shadow-sm">
                <div class="bg-blue-600 px-4 py-2 font-semibold text-white">
                    <i class="bi bi-person-fill-gear mr-1"></i> Form Input Pengguna (Tabel Akun)
                </div>
                <div class="p-4">
                    <form id="userForm">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="field-label">Username</label>
                                <input type="text" class="field-control" name="username" placeholder="Masukkan username login" required>
                            </div>

                            <div>
                                <label class="field-label">Password</label>
                                <input type="password" class="field-control" name="password" placeholder="Masukkan password" required>
                            </div>

                            <div>
                                <label class="field-label">Tipe Akun</label>
                                <select class="field-control" id="tipeAkun" onchange="toggleRelasiAkun()" required>
                                    <option value="Admin">Admin (BK)</option>
                                    <option value="Wali Kelas">Wali Kelas</option>
                                    <option value="Siswa">Siswa</option>
                                </select>
                            </div>

                            <div id="fieldGuru">
                                <label class="field-label">Relasi Guru (Opsional)</label>
                                <select class="field-control" name="teacherId">
                                    <option value="">-- Tidak Terhubung / Pilih Guru --</option>
                                    <option value="1">pak joy, S.Pd</option>
                                    <option value="2">Budi Hartono, M.Pd (Wali Kelas)</option>
                                </select>
                            </div>

                            <div class="hidden" id="fieldSiswa">
                                <label class="field-label">Relasi Siswa (Opsional)</label>
                                <select class="field-control" name="studentId">
                                    <option value="">-- Tidak Terhubung / Pilih Siswa --</option>
                                    <option value="1">Faturrahman (XI PPLG )</option>
                                    <option value="2">Fadil (XI TJKT 2)</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4 flex justify-end gap-2 border-t pt-3">
                            <a href="dashboard.php" class="btn-secondary rounded px-3 py-1.5">Kembali</a>
                            <button type="submit" class="rounded bg-blue-600 px-4 py-1.5 text-white hover:bg-blue-700">Simpan Pengguna</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
    const currentSession = JSON.parse(sessionStorage.getItem('bkSession') || 'null');
    if (!currentSession) window.location.replace('login.php');
    const isStudent = currentSession?.role === 'Siswa';
    document.getElementById('profileName').textContent = currentSession?.name || 'Guru BK';
    document.getElementById('profileRole').textContent = currentSession?.role || 'Guru BK';

    if (isStudent) {
        document.getElementById('studentNotice').classList.remove('hidden');
        document.querySelector('.nav-tabs').classList.add('hidden');
        document.getElementById('section-konseling').classList.add('hidden');
        document.getElementById('section-pengguna').classList.add('hidden');
        document.getElementById('nav-pengguna').classList.add('hidden');
        document.getElementById('nav-konseling').classList.add('hidden');
        document.getElementById('pageTitle').textContent = 'Riwayat Konseling';
        document.getElementById('breadcrumbActive').textContent = 'Akses Siswa';
    }

    const studentNames = { '1': 'Budi Santoso', '2': 'Siti Aminah' };
    const teacherNames = { '1': 'Guru BK Hebat, S.Pd', '2': 'Drs. Ahmad Fauzi' };
    const sessionKey = 'bkCounselingRecords';
    const query = new URLSearchParams(window.location.search);
    const editId = query.get('id');
    const counselingForm = document.getElementById('counselingForm');
    const dateInput = counselingForm.elements.namedItem('date');
    dateInput.value = new Date().toISOString().slice(0, 10);

    if (editId) {
        const existingRecord = JSON.parse(localStorage.getItem(sessionKey) || '[]').find((record) => record.id === editId);
        if (existingRecord) {
            counselingForm.elements.namedItem('studentId').value = existingRecord.studentId;
            const matchingTeacherId = Object.keys(teacherNames).find((id) => teacherNames[id] === existingRecord.teacher);
            counselingForm.elements.namedItem('teacher').value = existingRecord.teacherId || matchingTeacherId || (teacherNames[existingRecord.teacher] ? existingRecord.teacher : '');
            counselingForm.elements.namedItem('category').value = existingRecord.category;
            dateInput.value = existingRecord.date;
            counselingForm.elements.namedItem('description').value = existingRecord.description;
            counselingForm.elements.namedItem('solution').value = existingRecord.solution;
            document.querySelector('#section-konseling .card-header').innerHTML = '<i class="bi bi-pencil-square me-1"></i> Ubah Sesi Konseling';
            counselingForm.querySelector('button[type="submit"]').textContent = 'Simpan Perubahan';
        }
    }

    counselingForm.addEventListener('submit', (event) => {
        event.preventDefault();
        if (isStudent) return;
        const formData = new FormData(counselingForm);
        const entries = JSON.parse(localStorage.getItem(sessionKey) || '[]');
        const record = {
            id: editId || `session-${Date.now()}`,
            studentId: formData.get('studentId'),
            student: studentNames[formData.get('studentId')] || 'Siswa',
            teacherId: formData.get('teacher'),
            teacher: teacherNames[formData.get('teacher')],
            category: formData.get('category'),
            date: formData.get('date'),
            description: formData.get('description').trim(),
            solution: formData.get('solution').trim()
        };
        const updatedRecords = editId ? entries.map((item) => item.id === editId ? record : item) : [...entries, record];
        localStorage.setItem(sessionKey, JSON.stringify(updatedRecords));
        window.location.href = 'dashboard.php';
    });

    document.getElementById('userForm').addEventListener('submit', (event) => {
        event.preventDefault();
        if (isStudent) return;
        const formData = new FormData(event.currentTarget);
        const accounts = JSON.parse(localStorage.getItem('bkAccounts') || '[]');
        accounts.push({
            username: formData.get('username').trim(),
            role: document.getElementById('tipeAkun').value,
            relationId: document.getElementById('tipeAkun').value === 'Siswa' ? formData.get('studentId') : formData.get('teacherId')
        });
        localStorage.setItem('bkAccounts', JSON.stringify(accounts));
        event.currentTarget.reset();
        window.alert('Pengguna berhasil disimpan.');
    });

    // Fungsi berpindah antar 2 tipe form (Konseling & Pengguna)
    function switchForm(type) {
        const secKonseling = document.getElementById('section-konseling');
        const secPengguna = document.getElementById('section-pengguna');
        const navKonseling = document.getElementById('nav-konseling');
        const navPengguna = document.getElementById('nav-pengguna');
        const tabKonseling = document.getElementById('btn-tab-konseling');
        const tabPengguna = document.getElementById('btn-tab-pengguna');
        const pageTitle = document.getElementById('pageTitle');
        const breadcrumbActive = document.getElementById('breadcrumbActive');

        if (type === 'pengguna') {
            secKonseling.classList.add('hidden');
            secPengguna.classList.remove('hidden');
            navKonseling.classList.remove('active');
            navPengguna.classList.add('active');
            tabKonseling.classList.remove('active');
            tabPengguna.classList.add('active');
            pageTitle.textContent = 'Manajemen Pengguna';
            breadcrumbActive.textContent = 'Form Pengguna';
        } else {
            secPengguna.classList.add('hidden');
            secKonseling.classList.remove('hidden');
            navPengguna.classList.remove('active');
            navKonseling.classList.add('active');
            tabPengguna.classList.remove('active');
            tabKonseling.classList.add('active');
            pageTitle.textContent = 'Sesi Konseling';
            breadcrumbActive.textContent = 'Form Konseling';
        }
    }

    // Menyesuaikan pilihan FK id_guru / id_siswa berdasarkan tipe_akun
    function toggleRelasiAkun() {
        const tipe = document.getElementById('tipeAkun').value;
        const fieldGuru = document.getElementById('fieldGuru');
        const fieldSiswa = document.getElementById('fieldSiswa');

        if (tipe === 'Siswa') {
            fieldGuru.classList.add('hidden');
            fieldSiswa.classList.remove('hidden');
        } else {
            fieldSiswa.classList.add('hidden');
            fieldGuru.classList.remove('hidden');
        }
    }

    // Otomatis buka form sesuai parameter URL (?type=pengguna atau ?type=konseling)
    window.addEventListener('DOMContentLoaded', () => {
        const params = new URLSearchParams(window.location.search);
        const type = params.get('type');
        if (type === 'pengguna') {
            switchForm('pengguna');
        }
        toggleRelasiAkun();
    });
</script>
</body>
</html>