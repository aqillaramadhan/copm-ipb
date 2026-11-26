<?php
require_once '../config/db.php';
$page_title = 'Daftar Pengajuan COPM';

// Filter status opsional
$filter_status = $_GET['status'] ?? '';
$params = [];
$where = '';

if ($filter_status !== '') {
    $where = 'WHERE c.status_copm = :status';
    $params[':status'] = $filter_status;
}

$sql = "
    SELECT c.id_copm, c.judul_copm, c.deskripsi_kebutuhan,
           c.tgl_masuk, c.deadline_materi, c.tgl_posting_diminta, c.status_copm,
           d.nama_divisi, e.nama_event,
           p.ukuran_poster, v.durasi_detik, v.format_video, cap.jumlah_karakter
    FROM COPM c
    JOIN DIVISI d ON c.id_divisi = d.id_divisi
    LEFT JOIN EVENT e ON c.id_event = e.id_event
    LEFT JOIN COPM_POSTER p ON c.id_copm = p.id_copm
    LEFT JOIN COPM_VIDEO v ON c.id_copm = v.id_copm
    LEFT JOIN COPM_CAPTION cap ON c.id_copm = cap.id_copm
    $where
    ORDER BY c.id_copm ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$status_list = ['Masuk', 'Diproses', 'Review', 'Disetujui', 'Terjadwal', 'Tayang'];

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

require_once '../layout/header.php';
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Daftar Pengajuan COPM</h1>
        <p class="text-sm text-slate-600 mt-1">Operasi Read, Create, Update, dan Delete pada tabel <code class="text-sky-700">COPM</code> beserta subtype konten.</p>
    </div>
    <a href="create.php" class="inline-flex items-center px-4 py-2.5 bg-[#0f294a] hover:bg-sky-900 text-white text-sm font-semibold rounded-lg shadow-sm transition">
        + Tambah Pengajuan COPM
    </a>
</div>

<!-- Notifikasi Flash Message -->
<?php if (isset($_GET['msg'])): ?>
    <?php
    $messages = [
        'created' => ['bg-emerald-50 border-emerald-300 text-emerald-800', 'Berhasil! Pengajuan COPM baru dan subtype konten telah disimpan ke database.'],
        'updated' => ['bg-sky-50 border-sky-300 text-sky-800', 'Berhasil! Data COPM diperbarui (perubahan status otomatis tercatat di STATUS_LOG oleh trigger).'],
        'deleted' => ['bg-amber-50 border-amber-300 text-amber-800', 'Data COPM beserta data anak (ON DELETE CASCADE) berhasil dihapus.'],
    ];
    $alert = $messages[$_GET['msg']] ?? null;
    ?>
    <?php if ($alert): ?>
        <div class="mb-5 px-4 py-3 rounded-lg border text-sm font-medium <?= $alert[0] ?>">
            <?= $alert[1] ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<!-- Filter Status -->
<div class="mb-4 flex flex-wrap items-center gap-2 text-xs">
    <span class="font-semibold text-slate-600 mr-1">Filter Status:</span>
    <a href="index.php" class="px-3 py-1.5 rounded-full border font-medium transition <?= $filter_status === '' ? 'bg-[#0f294a] text-white border-[#0f294a]' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50' ?>">
        Semua (<?= $filter_status === '' ? count($rows) : 'Reset' ?>)
    </a>
    <?php foreach ($status_list as $st): ?>
        <a href="index.php?status=<?= urlencode($st) ?>"
           class="px-3 py-1.5 rounded-full border font-medium transition <?= $filter_status === $st ? 'bg-[#0f294a] text-white border-[#0f294a]' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50' ?>">
            <?= $st ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Tabel Utama -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                    <th class="py-3.5 px-4 font-semibold">ID</th>
                    <th class="py-3.5 px-4 font-semibold">Judul & Event</th>
                    <th class="py-3.5 px-4 font-semibold">Divisi Pengaju</th>
                    <th class="py-3.5 px-4 font-semibold">Subtype Overlapping</th>
                    <th class="py-3.5 px-4 font-semibold">Timeline (Deadline / Tayang)</th>
                    <th class="py-3.5 px-4 font-semibold">Status</th>
                    <th class="py-3.5 px-4 font-semibold text-right">Aksi CRUD</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-500">Tidak ada data pengajuan COPM untuk filter ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <?php $id = trim($row['id_copm']); ?>
                        <tr class="hover:bg-slate-50/80 transition align-top">
                            <td class="py-3.5 px-4 font-mono font-bold text-xs text-slate-800"><?= htmlspecialchars($id) ?></td>
                            <td class="py-3.5 px-4 max-w-xs">
                                <div class="font-semibold text-slate-900"><?= htmlspecialchars($row['judul_copm']) ?></div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    Event: <?= $row['nama_event'] ? htmlspecialchars($row['nama_event']) : '<span class="italic">Non-Event / Kampanye Umum</span>' ?>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-700"><?= htmlspecialchars($row['nama_divisi']) ?></td>
                            <td class="py-3.5 px-4 space-y-1">
                                <?php if ($row['ukuran_poster']): ?>
                                    <div class="text-[11px] bg-indigo-50 text-indigo-800 px-2 py-0.5 rounded inline-block">
                                        <strong>Poster:</strong> <?= htmlspecialchars($row['ukuran_poster']) ?>
                                    </div><br>
                                <?php endif; ?>
                                <?php if ($row['durasi_detik']): ?>
                                    <div class="text-[11px] bg-rose-50 text-rose-800 px-2 py-0.5 rounded inline-block">
                                        <strong>Video:</strong> <?= htmlspecialchars($row['durasi_detik']) ?>d (<?= htmlspecialchars($row['format_video']) ?>)
                                    </div><br>
                                <?php endif; ?>
                                <?php if ($row['jumlah_karakter']): ?>
                                    <div class="text-[11px] bg-teal-50 text-teal-800 px-2 py-0.5 rounded inline-block">
                                        <strong>Caption:</strong> <?= htmlspecialchars($row['jumlah_karakter']) ?> kar
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="py-3.5 px-4 text-xs text-slate-600 space-y-0.5">
                                <div>Materi: <span class="font-medium text-slate-800"><?= htmlspecialchars($row['deadline_materi']) ?></span></div>
                                <div>Tayang: <span class="font-semibold text-sky-800"><?= htmlspecialchars($row['tgl_posting_diminta']) ?></span></div>
                            </td>
                            <td class="py-3.5 px-4"><?= badgeStatus($row['status_copm']) ?></td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1">
                                <a href="edit.php?id=<?= urlencode($id) ?>"
                                   class="inline-block px-2.5 py-1.5 text-xs font-semibold text-sky-700 bg-sky-50 hover:bg-sky-100 border border-sky-200 rounded-md transition">
                                    Edit
                                </a>
                                <a href="delete.php?id=<?= urlencode($id) ?>"
                                   onclick="return confirmDelete('<?= htmlspecialchars($id, ENT_QUOTES) ?>', '<?= htmlspecialchars($row['judul_copm'], ENT_QUOTES) ?>')"
                                   class="inline-block px-2.5 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-md transition">
                                    Hapus
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../layout/footer.php'; ?>
