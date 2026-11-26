<?php
require_once 'config/db.php';
$page_title = 'Dashboard Utama';

// Ambil ringkasan statistik dari database copm_ipb
$total_copm   = $pdo->query("SELECT COUNT(*) FROM COPM")->fetchColumn();
$aktif_copm   = $pdo->query("SELECT COUNT(*) FROM COPM WHERE status_copm IN ('Masuk', 'Diproses', 'Review', 'Disetujui', 'Terjadwal')")->fetchColumn();
$tayang_copm  = $pdo->query("SELECT COUNT(*) FROM COPM WHERE status_copm = 'Tayang'")->fetchColumn();
$total_divisi = $pdo->query("SELECT COUNT(*) FROM DIVISI")->fetchColumn();

// Ambil 5 pengajuan COPM terbaru beserta nama divisi dan subtype
$stmt = $pdo->query("
    SELECT c.id_copm, c.judul_copm, d.nama_divisi, c.tgl_posting_diminta, c.status_copm,
           (p.id_copm IS NOT NULL) AS is_poster,
           (v.id_copm IS NOT NULL) AS is_video,
           (cap.id_copm IS NOT NULL) AS is_caption
    FROM COPM c
    JOIN DIVISI d ON c.id_divisi = d.id_divisi
    LEFT JOIN COPM_POSTER p ON c.id_copm = p.id_copm
    LEFT JOIN COPM_VIDEO v ON c.id_copm = v.id_copm
    LEFT JOIN COPM_CAPTION cap ON c.id_copm = cap.id_copm
    ORDER BY c.tgl_masuk DESC, c.id_copm DESC
    LIMIT 5
");
$recent_copm = $stmt->fetchAll();

function badgeStatus($status) {
    $map = [
        'Masuk'     => 'bg-slate-100 text-slate-700 border-slate-300',
        'Diproses'  => 'bg-amber-50 text-amber-700 border-amber-300',
        'Review'    => 'bg-purple-50 text-purple-700 border-purple-300',
        'Disetujui' => 'bg-cyan-50 text-cyan-700 border-cyan-300',
        'Terjadwal' => 'bg-blue-50 text-blue-700 border-blue-300',
        'Tayang'    => 'bg-emerald-50 text-emerald-700 border-emerald-300',
    ];
    $cls = $map[$status] ?? 'bg-slate-100 text-slate-700';
    return "<span class=\"px-2.5 py-0.5 text-xs font-semibold rounded-full border $cls\">" . htmlspecialchars($status) . "</span>";
}

require_once 'layout/header.php';
?>

<div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Dashboard Sistem COPM IPB</h1>
        <p class="text-sm text-slate-600 mt-1">Manajemen pengajuan, produksi, dan penjadwalan publikasi media Ormawa IPB.</p>
    </div>
    <div class="flex gap-2">
        <a href="copm/create.php" class="inline-flex items-center px-4 py-2.5 bg-[#0f294a] hover:bg-sky-900 text-white text-sm font-semibold rounded-lg shadow-sm transition">
            + Ajukan COPM Baru
        </a>
        <a href="copm/index.php" class="inline-flex items-center px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-sm font-semibold rounded-lg transition">
            Kelola Semua Data
        </a>
    </div>
</div>

<!-- Kartu Ringkasan -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Pengajuan COPM</p>
        <p class="text-3xl font-bold text-slate-900 mt-2"><?= $total_copm ?></p>
        <p class="text-xs text-slate-500 mt-1">Tercatat pada tabel <code class="text-sky-700">COPM</code></p>
    </div>
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wider text-amber-600">Dalam Proses / Antrean</p>
        <p class="text-3xl font-bold text-slate-900 mt-2"><?= $aktif_copm ?></p>
        <p class="text-xs text-slate-500 mt-1">Status Masuk s.d. Terjadwal</p>
    </div>
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">Sudah Tayang</p>
        <p class="text-3xl font-bold text-slate-900 mt-2"><?= $tayang_copm ?></p>
        <p class="text-xs text-slate-500 mt-1">Publikasi selesai diposting</p>
    </div>
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wider text-sky-700">Divisi Terdaftar</p>
        <p class="text-3xl font-bold text-slate-900 mt-2"><?= $total_divisi ?></p>
        <p class="text-xs text-slate-500 mt-1">Ormawa & Unit Pengaju</p>
    </div>
</div>

<!-- Tabel Ringkasan Terbaru -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
        <h2 class="font-bold text-slate-800 text-base">5 Pengajuan Konten Terbaru</h2>
        <a href="copm/index.php" class="text-xs font-semibold text-sky-700 hover:underline">Lihat seluruh tabel →</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                    <th class="py-3 px-4 font-semibold">ID</th>
                    <th class="py-3 px-4 font-semibold">Judul Konten</th>
                    <th class="py-3 px-4 font-semibold">Divisi</th>
                    <th class="py-3 px-4 font-semibold">Kebutuhan Subtype</th>
                    <th class="py-3 px-4 font-semibold">Tgl Tayang</th>
                    <th class="py-3 px-4 font-semibold">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php foreach ($recent_copm as $row): ?>
                <tr class="hover:bg-slate-50/80 transition">
                    <td class="py-3 px-4 font-mono font-semibold text-xs text-slate-700"><?= htmlspecialchars(trim($row['id_copm'])) ?></td>
                    <td class="py-3 px-4 font-medium text-slate-900"><?= htmlspecialchars($row['judul_copm']) ?></td>
                    <td class="py-3 px-4 text-slate-600"><?= htmlspecialchars($row['nama_divisi']) ?></td>
                    <td class="py-3 px-4 space-x-1">
                        <?php if ($row['is_poster']): ?><span class="px-2 py-0.5 text-[11px] font-medium bg-indigo-50 text-indigo-700 rounded">Poster</span><?php endif; ?>
                        <?php if ($row['is_video']): ?><span class="px-2 py-0.5 text-[11px] font-medium bg-rose-50 text-rose-700 rounded">Video</span><?php endif; ?>
                        <?php if ($row['is_caption']): ?><span class="px-2 py-0.5 text-[11px] font-medium bg-teal-50 text-teal-700 rounded">Caption</span><?php endif; ?>
                    </td>
                    <td class="py-3 px-4 text-slate-600"><?= htmlspecialchars($row['tgl_posting_diminta']) ?></td>
                    <td class="py-3 px-4"><?= badgeStatus($row['status_copm']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'layout/footer.php'; ?>
