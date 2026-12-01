<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

$page_title  = 'Audit Trail Perubahan Status';
$is_media    = !empty($_SESSION['is_media']);
$user_div_id = $_SESSION['user_divisi_id'] ?? '';

$where_div = (!$is_media && $user_div_id !== '') ? "WHERE TRIM(c.id_divisi) = :div" : "";

$sql = "
    SELECT * FROM (
        SELECT l.id_log AS sort_id,
               '#' || l.id_log::text AS kode_log,
               l.id_copm,
               c.judul_copm,
               l.status_lama,
               l.status_baru,
               l.tgl_perubahan AS waktu_log,
               COALESCE(l.catatan_perubahan, '-') AS catatan,
               a.nama_anggota AS aktor_nama,
               a.jabatan AS aktor_ket
        FROM STATUS_LOG l
        JOIN COPM c ON l.id_copm = c.id_copm
        JOIN ANGGOTA a ON l.id_anggota = a.id_anggota
        $where_div

        UNION ALL

        SELECT 0 AS sort_id,
               'NEW-' || TRIM(c.id_copm) AS kode_log,
               c.id_copm,
               c.judul_copm,
               'Baru Dibuat' AS status_lama,
               'Masuk' AS status_baru,
               c.tgl_masuk::timestamp AS waktu_log,
               'Permohonan publikasi baru diajukan ke sistem' AS catatan,
               d.nama_divisi AS aktor_nama,
               'Divisi Pengaju' AS aktor_ket
        FROM COPM c
        JOIN DIVISI d ON c.id_divisi = d.id_divisi
        $where_div
    ) combined_logs
    ORDER BY waktu_log DESC, sort_id DESC
";

$stmt = $pdo->prepare($sql);
if ($where_div !== '') {
    $stmt->execute([':div' => $user_div_id]);
} else {
    $stmt->execute();
}
$logs = $stmt->fetchAll();

function badgeStatusLog($status) {
    $map = [
        'Baru Dibuat' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'Masuk'       => 'bg-slate-100 text-slate-700 border-slate-300',
        'Diproses'    => 'bg-amber-50 text-amber-700 border-amber-300',
        'Review'      => 'bg-purple-50 text-purple-700 border-purple-300',
        'Disetujui'   => 'bg-cyan-50 text-cyan-700 border-cyan-300',
        'Terjadwal'   => 'bg-blue-50 text-blue-700 border-blue-300',
        'Tayang'      => 'bg-emerald-50 text-emerald-700 border-emerald-300',
    ];
    $cls = $map[$status] ?? 'bg-slate-100 text-slate-700';
    return "<span class=\"px-2 py-0.5 text-[11px] font-semibold rounded-full border $cls\">" . htmlspecialchars($status) . "</span>";
}

require_once '../layout/header.php';
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Audit Trail Aktivitas & Status</h1>
        <p class="text-sm text-slate-600 mt-1">Riwayat kronologis pengajuan masuk serta setiap perubahan status produksi yang tercatat otomatis.</p>
    </div>
    <a href="../copm/index.php" class="inline-flex items-center px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-sm font-semibold rounded-lg transition">
        ← Kembali ke Data COPM
    </a>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table id="logTable" class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500 select-none">
                    <th onclick="sortLogTable(0)" class="py-3.5 px-4 font-semibold cursor-pointer hover:text-slate-900 transition whitespace-nowrap">
                        No. Log <span class="sort-ind text-slate-400 ml-0.5">⇵</span>
                    </th>
                    <th onclick="sortLogTable(1)" class="py-3.5 px-4 font-semibold cursor-pointer hover:text-slate-900 transition whitespace-nowrap">
                        Waktu <span class="sort-ind text-slate-400 ml-0.5">⇵</span>
                    </th>
                    <th onclick="sortLogTable(2)" class="py-3.5 px-4 font-semibold cursor-pointer hover:text-slate-900 transition whitespace-nowrap">
                        Pengajuan COPM <span class="sort-ind text-slate-400 ml-0.5">⇵</span>
                    </th>
                    <th onclick="sortLogTable(3)" class="py-3.5 px-4 font-semibold cursor-pointer hover:text-slate-900 transition whitespace-nowrap">
                        Transisi Status <span class="sort-ind text-slate-400 ml-0.5">⇵</span>
                    </th>
                    <th onclick="sortLogTable(4)" class="py-3.5 px-4 font-semibold cursor-pointer hover:text-slate-900 transition whitespace-nowrap">
                        Catatan <span class="sort-ind text-slate-400 ml-0.5">⇵</span>
                    </th>
                    <th onclick="sortLogTable(5)" class="py-3.5 px-4 font-semibold cursor-pointer hover:text-slate-900 transition whitespace-nowrap">
                        Diperbarui / Diajukan Oleh <span class="sort-ind text-slate-400 ml-0.5">⇵</span>
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-500">Belum ada riwayat aktivitas yang tercatat.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <?php
                        $waktu_fmt = date('Y-m-d H:i', strtotime($log['waktu_log']));
                        $transisi_sort = $log['status_lama'] . ' -> ' . $log['status_baru'];
                        ?>
                        <tr class="hover:bg-slate-50/80 transition">
                            <td data-sort="<?= htmlspecialchars($log['kode_log']) ?>" class="py-3.5 px-4 font-mono text-xs text-slate-500 whitespace-nowrap"><?= htmlspecialchars($log['kode_log']) ?></td>
                            <td data-sort="<?= htmlspecialchars($waktu_fmt) ?>" class="py-3.5 px-4 font-mono text-xs text-slate-600 whitespace-nowrap">
                                <?= htmlspecialchars($waktu_fmt) ?>
                            </td>
                            <td data-sort="<?= htmlspecialchars(trim($log['id_copm']) . ' ' . $log['judul_copm']) ?>" class="py-3.5 px-4">
                                <span class="font-mono font-bold text-xs text-slate-800 mr-1"><?= htmlspecialchars(trim($log['id_copm'])) ?></span>
                                <span class="text-slate-800 font-medium"><?= htmlspecialchars($log['judul_copm']) ?></span>
                            </td>
                            <td data-sort="<?= htmlspecialchars($transisi_sort) ?>" class="py-3.5 px-4 whitespace-nowrap">
                                <?= badgeStatusLog($log['status_lama']) ?>
                                <span class="mx-1 text-slate-400">→</span>
                                <?= badgeStatusLog($log['status_baru']) ?>
                            </td>
                            <td data-sort="<?= htmlspecialchars($log['catatan']) ?>" class="py-3.5 px-4 text-xs text-slate-600 max-w-xs">
                                <?= htmlspecialchars($log['catatan']) ?>
                            </td>
                            <td data-sort="<?= htmlspecialchars($log['aktor_nama']) ?>" class="py-3.5 px-4 text-xs">
                                <div class="font-semibold text-slate-800"><?= htmlspecialchars($log['aktor_nama']) ?></div>
                                <div class="text-[11px] text-slate-500"><?= htmlspecialchars($log['aktor_ket']) ?></div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
let logSortState = { col: -1, asc: true };

function sortLogTable(colIdx) {
    const table = document.getElementById('logTable');
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr')).filter(r => r.cells.length > 1);
    if (rows.length === 0) return;

    const asc = (logSortState.col === colIdx) ? !logSortState.asc : true;
    logSortState = { col: colIdx, asc };

    rows.sort((a, b) => {
        const valA = (a.cells[colIdx].dataset.sort || a.cells[colIdx].innerText).trim();
        const valB = (b.cells[colIdx].dataset.sort || b.cells[colIdx].innerText).trim();
        return asc
            ? valA.localeCompare(valB, 'id', { numeric: true, sensitivity: 'base' })
            : valB.localeCompare(valA, 'id', { numeric: true, sensitivity: 'base' });
    });

    rows.forEach(r => tbody.appendChild(r));

    table.querySelectorAll('.sort-ind').forEach((el, idx) => {
        if (idx === colIdx) {
            el.textContent = asc ? '↑' : '↓';
            el.classList.remove('text-slate-400');
            el.classList.add('text-sky-700');
        } else {
            el.textContent = '⇅';
            el.classList.remove('text-sky-700');
            el.classList.add('text-slate-400');
        }
    });
}
</script>

<?php require_once '../layout/footer.php'; ?>