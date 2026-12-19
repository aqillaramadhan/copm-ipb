<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/db.php';
}
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

$base_url     = BASE_URL;
$current_path = $_SERVER['REQUEST_URI'];
$is_media     = !empty($_SESSION['is_media']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' — ' : '' ?>Coordinate Posting Media</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; color: #0f172a; }
    </style>
</head>
<body class="min-h-screen flex flex-col">
    <nav class="bg-[#0f294a] text-white shadow-sm border-b border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center space-x-3">
                    <!-- Logo Vector SVG -->
                    <a href="<?= $base_url ?>/index.php" class="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-400 to-blue-600 flex items-center justify-center shadow-sm shrink-0">
                        <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="17" rx="3" />
                            <path d="M16 2v4M8 2v4M3 10h18" />
                            <path d="M9 15l2 2 4-4" />
                        </svg>
                    </a>
                    <div class="flex items-center flex-wrap gap-2">
                        <a href="<?= $base_url ?>/index.php" class="font-bold tracking-tight text-base text-white">
                            Coordinate Posting Media
                        </a>
                        <span class="hidden md:inline-block text-[11px] px-2.5 py-0.5 rounded-full font-semibold <?= $is_media ? 'bg-emerald-500/20 text-emerald-200 border border-emerald-400/30' : 'bg-amber-500/20 text-amber-200 border border-amber-400/30' ?>">
                            <?= $is_media ? 'Tim Media' : htmlspecialchars($_SESSION['user_divisi_nama'] ?? 'Divisi Pengaju') ?>
                        </span>
                    </div>
                </div>
                <div class="flex items-center space-x-1 sm:space-x-2 text-sm font-medium">
                    <a href="<?= $base_url ?>/index.php"
                       class="px-3 py-2 rounded-lg transition <?= basename($_SERVER['PHP_SELF']) === 'index.php' && strpos($current_path, '/copm/') === false && strpos($current_path, '/log/') === false && strpos($current_path, '/akun/') === false ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        Dashboard
                    </a>
                    <a href="<?= $base_url ?>/copm/index.php"
                       class="px-3 py-2 rounded-lg transition <?= strpos($current_path, '/copm/') !== false ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        Data COPM
                    </a>
                    <a href="<?= $base_url ?>/log/index.php"
                       class="px-3 py-2 rounded-lg transition <?= strpos($current_path, '/log/') !== false ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        Audit Trail Log
                    </a>
                    <a href="<?= $base_url ?>/akun/index.php"
                       class="px-3 py-2 rounded-lg transition <?= strpos($current_path, '/akun/') !== false ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        Akun Media
                    </a>
                    <div class="hidden lg:flex flex-col text-right pl-3 border-l border-slate-700 leading-tight">
                        <span class="text-xs font-semibold text-white"><?= htmlspecialchars($_SESSION['user_name'] ?? '') ?></span>
                        <span class="text-[10px] text-slate-400"><?= htmlspecialchars($_SESSION['user_jabatan'] ?? '') ?></span>
                    </div>
                    <a href="<?= $base_url ?>/auth/logout.php"
                       class="ml-2 px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-500/20 text-rose-200 hover:bg-rose-500/30 border border-rose-400/30 transition">
                        Keluar
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">