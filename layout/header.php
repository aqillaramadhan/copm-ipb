<?php
if (!isset($base_url)) {
    $base_url = '/copm-ipb';
}
$current_path = $_SERVER['REQUEST_URI'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' — ' : '' ?>COPM IPB</title>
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
                    <div class="w-8 h-8 rounded-lg bg-sky-500/20 border border-sky-400/40 flex items-center justify-center font-bold text-sky-300 text-sm">
                        CP
                    </div>
                    <div>
                        <a href="<?= $base_url ?>/index.php" class="font-bold tracking-tight text-base text-white">COPM IPB</a>
                        <span class="hidden sm:inline-block text-xs text-slate-300 ml-2 border-l border-slate-600 pl-2">Coordinate Posting Media</span>
                    </div>
                </div>
                <div class="flex items-center space-x-1 sm:space-x-2 text-sm font-medium">
                    <a href="<?= $base_url ?>/index.php"
                       class="px-3 py-2 rounded-lg transition <?= basename($_SERVER['PHP_SELF']) === 'index.php' && strpos($current_path, '/copm/') === false && strpos($current_path, '/log/') === false ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        Dashboard
                    </a>
                    <a href="<?= $base_url ?>/copm/index.php"
                       class="px-3 py-2 rounded-lg transition <?= strpos($current_path, '/copm/') !== false ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        Data COPM (CRUD)
                    </a>
                    <a href="<?= $base_url ?>/log/index.php"
                       class="px-3 py-2 rounded-lg transition <?= strpos($current_path, '/log/') !== false ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        Audit Trail Log
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
