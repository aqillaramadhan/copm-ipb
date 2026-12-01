<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

$page_title   = 'Dashboard';
$is_media     = !empty($_SESSION['is_media']);
$user_div_id  = $_SESSION['user_divisi_id'] ?? '';

if ($is_media) {
    $stats = $pdo->query("
        SELECT
            COUNT(*) AS total,
            COUNT(*) FILTER (WHERE status_copm IN ('Masuk', 'Diproses', 'Review')) AS berjalan,
            COUNT(*) FILTER (WHERE status_copm IN ('Disetujui', 'Terjadwal')) AS siap_tayang,
            COUNT(*) FILTER (WHERE status_copm = 'Tayang') AS tayang
        FROM COPM
    ")->fetch();

    $recent_stmt = $pdo->query("
        SELECT c.id_copm, c.judul_copm, c.status_copm, c.deadline_materi, c.tgl_posting_diminta,
               d.nama_divisi, e.nama_event
        FROM COPM c
        JOIN DIVISI d ON c.id_divisi = d.id_divisi
        LEFT JOIN EVENT e ON c.id_event = e.id_event
        ORDER BY
            CASE WHEN c.status_copm IN ('Masuk', 'Diproses', 'Review') THEN 0 ELSE 1 END,
            c.tgl_posting_diminta ASC
        LIMIT 8
    ");
    $recent_copm = $recent_stmt->fetchAll();
} else {
    $stmt_stats = $pdo->prepare("
        SELECT
            COUNT(*) AS total,
            COUNT(*) FILTER (WHERE status_copm IN ('Masuk', 'Diproses', 'Review')) AS berjalan,
            COUNT(*) FILTER (WHERE status_copm IN ('Disetujui', 'Terjadwal')) AS siap_tayang,
            COUNT(*) FILTER (WHERE status_copm = 'Tayang') AS tayang
        FROM COPM
        WHERE TRIM(id_divisi) = :div
    ");
    $stmt_stats->execute([':div' => $user_div_id]);
    $stats = $stmt_stats->fetch();

    $recent_stmt = $pdo->prepare("
        SELECT c.id_copm, c.judul_copm, c.status_copm, c.deadline_materi, c.tgl_posting_diminta,
               d.nama_divisi, e.nama_event
        FROM COPM c
        JOIN DIVISI d ON c.id_divisi = d.id_divisi
        LEFT JOIN EVENT e ON c.id_event = e.id_event
        WHERE TRIM(c.id_divisi) = :div
        ORDER BY c.tgl_masuk DESC, c.id_copm DESC
        LIMIT 8
    ");
    $recent_stmt->execute([':div' => $user_div_id]);
    $recent_copm = $recent_stmt->fetchAll();
}

function badgeStatusDash($status) {
    $map = [
        'Masuk'     => 'bg-slate-100 text-slate-700 border-slate-300',
        'Diproses'  => 'bg-amber-50 text-amber-700 border-amber-300',
        'Review'    => 'bg-purple-50 text-purple-700 border-purple-300',
        'Disetujui' => 'bg-cyan-50 text-cyan-700 border-cyan-300',
        'Terjadwal' => 'bg-blue-50 text-blue-700 border-blue-300',
        'Tayang'    => 'bg-emerald-50 text-emerald-700 border-emerald-300',
    ];
    $cls = $map[$status] ?? 'bg-slate-100 text-slate-700';
    return "<span class=\"px-2.5 py-1 text-xs font-semibold rounded-full border $cls\">" . htmlspecialchars($status) . "</span>";
}

require_once 'layout/header.php';
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">
            <?= $is_media ? 'Dashboard Produksi Media & Publikasi' : 'Dashboard Pengajuan — ' . htmlspecialchars($_SESSION['user_divisi_nama'] ?? '') ?>
        </h1>
        <p class="text-sm text-slate-600 mt-1">
            <?= $is_media
                ? 'Pantau antrean permohonan konten lintas divisi, tenggat materi, dan jadwal publikasi.'
                : 'Ajukan permohonan publikasi media divisi Anda dan pantau progres pengerjaannya secara real-time.' ?>
        </p>
    </div>
    <div class="flex items-center gap-2.5 shrink-0">
        <a href="copm/export_excel.php" class="inline-flex items-center px-4 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold rounded-lg shadow-sm transition whitespace-nowrap">
            Export Excel
        </a>
        <a href="copm/create.php" class="inline-flex items-center px-4 py-2.5 bg-[#0f294a] hover:bg-sky-900 text-white text-sm font-semibold rounded-lg shadow-sm transition whitespace-nowrap">
            + Ajukan COPM Baru
        </a>
    </div>
</div>

<!-- Kartu Ringkasan -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Pengajuan</div>
        <div class="text-3xl font-bold text-slate-900 mt-2"><?= (int) $stats['total'] ?></div>
        <div class="text-xs text-slate-500 mt-1"><?= $is_media ? 'Seluruh divisi terdaftar' : 'Pengajuan divisi Anda' ?></div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="text-xs font-semibold uppercase tracking-wider text-amber-600">Dalam Produksi</div>
        <div class="text-3xl font-bold text-amber-700 mt-2"><?= (int) $stats['berjalan'] ?></div>
        <div class="text-xs text-slate-500 mt-1">Status Masuk, Diproses & Review</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="text-xs font-semibold uppercase tracking-wider text-sky-600">Siap Tayang</div>
        <div class="text-3xl font-bold text-sky-700 mt-2"><?= (int) $stats['siap_tayang'] ?></div>
        <div class="text-xs text-slate-500 mt-1">Status Disetujui & Terjadwal</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="text-xs font-semibold uppercase tracking-wider text-emerald-600">Sudah Tayang</div>
        <div class="text-3xl font-bold text-emerald-700 mt-2"><?= (int) $stats['tayang'] ?></div>
        <div class="text-xs text-slate-500 mt-1">Selesai dipublikasikan</div>
    </div>
</div>

<!-- Daftar Prioritas -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
        <h2 class="font-bold text-slate-800 text-base">
            <?= $is_media ? 'Antrean Prioritas Produksi Lintas Divisi' : 'Daftar Permohonan Publikasi Divisi Anda' ?>
        </h2>
        <a href="copm/index.php" class="text-xs font-semibold text-sky-700 hover:underline">Lihat Semua →</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                    <th class="py-3 px-4 font-semibold">ID</th>
                    <th class="py-3 px-4 font-semibold">Judul Publikasi</th>
                    <th class="py-3 px-4 font-semibold">Divisi Pengaju</th>
                    <th class="py-3 px-4 font-semibold">Tenggat Materi</th>
                    <th class="py-3 px-4 font-semibold">Target Tayang</th>
                    <th class="py-3 px-4 font-semibold">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php if (empty($recent_copm)): ?>
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-500">Belum ada data pengajuan COPM.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recent_copm as $row): ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-4 font-mono font-bold text-xs text-slate-800"><?= htmlspecialchars(trim($row['id_copm'])) ?></td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-slate-900"><?= htmlspecialchars($row['judul_copm']) ?></div>
                                <div class="text-xs text-slate-500">Event: <?= htmlspecialchars($row['nama_event'] ?? 'Non-Event / Umum') ?></div>
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-700"><?= htmlspecialchars($row['nama_divisi']) ?></td>
                            <td class="py-3 px-4 font-mono text-xs text-slate-600"><?= htmlspecialchars($row['deadline_materi']) ?></td>
                            <td class="py-3 px-4 font-mono text-xs font-semibold text-slate-800"><?= htmlspecialchars($row['tgl_posting_diminta']) ?></td>
                            <td class="py-3 px-4"><?= badgeStatusDash($row['status_copm']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'layout/footer.php'; ?>