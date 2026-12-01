<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email      = strtolower(trim($_POST['email'] ?? ''));
    $id_anggota = strtoupper(trim($_POST['id_anggota'] ?? ''));

    $stmt = $pdo->prepare("
        SELECT a.*, d.nama_divisi
        FROM ANGGOTA a
        LEFT JOIN DIVISI d ON TRIM(a.id_divisi) = TRIM(d.id_divisi)
        WHERE LOWER(TRIM(a.email_anggota)) = :email
          AND UPPER(TRIM(a.id_anggota)) = :id
    ");
    $stmt->execute([':email' => $email, ':id' => $id_anggota]);
    $user = $stmt->fetch();

    if ($user) {
        $div_id   = trim($user['id_divisi'] ?? '');
        $is_media = ($div_id === 'DIV02' || stripos($user['jabatan'] ?? '', 'Media') !== false);

        $_SESSION['user_id']          = trim($user['id_anggota']);
        $_SESSION['user_name']        = $user['nama_anggota'];
        $_SESSION['user_jabatan']     = $user['jabatan'];
        $_SESSION['user_divisi_id']   = $div_id;
        $_SESSION['user_divisi_nama'] = $user['nama_divisi'] ?? 'Umum';
        $_SESSION['is_media']         = $is_media;

        header('Location: ' . BASE_URL . '/index.php');
        exit;
    } else {
        $error = 'Email atau ID Anggota tidak sesuai dengan data pengurus terdaftar.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Coordinate Posting Media</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center px-4">
    <div class="max-w-md w-full bg-white rounded-2xl border border-slate-200 shadow-sm p-8">
        <div class="flex items-center space-x-3 mb-6">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500 to-blue-700 flex items-center justify-center shadow-sm shrink-0">
                <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="17" rx="3" />
                    <path d="M16 2v4M8 2v4M3 10h18" />
                    <path d="M9 15l2 2 4-4" />
                </svg>
            </div>
            <div>
                <h1 class="text-lg font-bold text-slate-900">Coordinate Posting Media</h1>
                <p class="text-xs text-slate-500">Portal Koordinasi Publikasi Ormawa</p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Email Terdaftar</label>
                <input type="email" name="email" required autocomplete="email"
                       class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">ID Anggota</label>
                <input type="password" name="id_anggota" required autocomplete="current-password"
                       class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-sm font-mono focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            <button type="submit" class="w-full py-2.5 bg-[#0f294a] hover:bg-sky-900 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                Masuk ke Sistem
            </button>
        </form>
        <p class="text-[11px] text-slate-400 mt-5 text-center">
            Tampilan dashboard otomatis menyesuaikan hak akses divisi Anda.
        </p>
    </div>
</body>
</html>