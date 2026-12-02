<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - BK SMK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0b4a8c 0%, #1565c0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            width: 100%;
            max-width: 400px;
            border: none;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>

<div class="login-card rounded-lg bg-white p-4">
    <div class="mb-4 text-center">
        <h3 class="mb-1 font-bold"><span class="text-slate-900">BK</span><span class="text-blue-600"> SMK</span></h3>
        <p class="text-sm text-slate-500">Silakan login untuk masuk ke aplikasi</p>
    </div>

    <form id="loginForm">
        <div class="mb-3 flex">
            <input type="text" id="username" class="min-w-0 flex-1 rounded-l border border-slate-300 px-3 py-1.5 focus:z-10 focus:border-blue-400 focus:outline-none focus:ring-4 focus:ring-blue-100" placeholder="Nama pengguna" required>
            <span class="flex items-center rounded-r border border-l-0 border-slate-300 bg-slate-100 px-3"><i class="bi bi-person-fill text-slate-600"></i></span>
        </div>

        <div class="mb-3">
            <label class="mb-2 block text-sm font-semibold" for="accountType">Masuk sebagai</label>
            <select class="block w-full rounded border border-slate-300 bg-white px-3 py-1.5 focus:border-blue-400 focus:outline-none focus:ring-4 focus:ring-blue-100" id="accountType">
                <option value="Guru BK">Guru BK</option>
                <option value="Siswa">Siswa</option>
            </select>
        </div>

        <div class="mb-3 hidden" id="studentPickerWrap">
            <label class="mb-2 block text-sm font-semibold" for="studentPicker">Pilih akun siswa</label>
            <select class="block w-full rounded border border-slate-300 bg-white px-3 py-1.5 focus:border-blue-400 focus:outline-none focus:ring-4 focus:ring-blue-100" id="studentPicker">
                <option value="1" data-name="Faturrahman">Faturrahman (XI PPLG )</option>
                <option value="2" data-name="Fadil">Fadil (XI TJKT 2)</option>
            </select>
        </div>

        <div class="mb-3 flex">
            <input type="password" class="min-w-0 flex-1 rounded-l border border-slate-300 px-3 py-1.5 focus:z-10 focus:border-blue-400 focus:outline-none focus:ring-4 focus:ring-blue-100" placeholder="Password" required>
            <span class="flex items-center rounded-r border border-l-0 border-slate-300 bg-slate-100 px-3"><i class="bi bi-lock-fill text-slate-600"></i></span>
        </div>

        <div class="mb-3 flex items-center justify-between">
            <span class="text-sm text-slate-500">BK SMK 1</span>
            <button type="submit" class="rounded bg-blue-600 px-4 py-1.5 text-white hover:bg-blue-700">Masuk</button>
        </div>
    </form>

</div>

<script>
    const accountType = document.getElementById('accountType');
    const studentPickerWrap = document.getElementById('studentPickerWrap');
    const username = document.getElementById('username');

    accountType.addEventListener('change', () => {
        const isStudent = accountType.value === 'Siswa';
        studentPickerWrap.classList.toggle('hidden', !isStudent);
        username.value = isStudent ? document.querySelector('#studentPicker option:checked').dataset.name : '';
        username.readOnly = isStudent;
    });

    document.getElementById('studentPicker').addEventListener('change', (event) => {
        username.value = event.target.selectedOptions[0].dataset.name;
    });

    document.getElementById('loginForm').addEventListener('submit', (event) => {
        event.preventDefault();
        const isStudent = accountType.value === 'Siswa';
        const selectedStudent = document.getElementById('studentPicker');
        sessionStorage.setItem('bkSession', JSON.stringify({
            role: accountType.value,
            name: isStudent ? selectedStudent.selectedOptions[0].dataset.name : username.value.trim(),
            studentId: isStudent ? selectedStudent.value : null
        }));
        window.location.href = 'dashboard.php';
    });
</script>
</body>
</html>