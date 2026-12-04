<?php
require_once __DIR__ . '/auth.php';

if (isset($_SESSION['account_id'])) {
    header('Location: dashboard.php');
    exit;
}

$errorMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $statement = $conn->prepare(
        'SELECT id_akun, username, password, tipe_akun, id_guru, id_siswa FROM akun WHERE username = ? LIMIT 1'
    );
    $statement->bind_param('s', $username);
    $statement->execute();
    $account = $statement->get_result()->fetch_assoc();

    if ($account && password_verify($password, $account['password'])) {
        session_regenerate_id(true);
        $_SESSION['account_id'] = (int) $account['id_akun'];
        $_SESSION['username'] = $account['username'];
        $_SESSION['role'] = $account['tipe_akun'];
        $_SESSION['teacher_id'] = $account['id_guru'] === null ? null : (int) $account['id_guru'];
        $_SESSION['student_id'] = $account['id_siswa'] === null ? null : (int) $account['id_siswa'];
        header('Location: dashboard.php');
        exit;
    }

    $errorMessage = 'Username atau password tidak valid.';
}
?>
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

    <?php if ($errorMessage !== ''): ?>
        <div class="mb-3 rounded bg-red-50 p-3 text-sm text-red-700" role="alert"><?= escapeHtml($errorMessage) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php">
        <div class="mb-3 flex">
            <input type="text" name="username" autocomplete="username" class="min-w-0 flex-1 rounded-l border border-slate-300 px-3 py-1.5 focus:z-10 focus:border-blue-400 focus:outline-none focus:ring-4 focus:ring-blue-100" placeholder="Nama pengguna" required>
            <span class="flex items-center rounded-r border border-l-0 border-slate-300 bg-slate-100 px-3"><i class="bi bi-person-fill text-slate-600"></i></span>
        </div>

        <div class="mb-3 flex">
            <input type="password" name="password" autocomplete="current-password" class="min-w-0 flex-1 rounded-l border border-slate-300 px-3 py-1.5 focus:z-10 focus:border-blue-400 focus:outline-none focus:ring-4 focus:ring-blue-100" placeholder="Password" required>
            <span class="flex items-center rounded-r border border-l-0 border-slate-300 bg-slate-100 px-3"><i class="bi bi-lock-fill text-slate-600"></i></span>
        </div>

        <div class="mb-3 flex items-center justify-between">
            <span class="text-sm text-slate-500">BK SMK 1</span>
            <button type="submit" class="rounded bg-blue-600 px-4 py-1.5 text-white hover:bg-blue-700">Masuk</button>
        </div>
    </form>
</div>
</body>
</html>
