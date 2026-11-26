<?php
require_once '../config/db.php';
$page_title = 'Audit Trail STATUS_LOG';

$logs = $pdo->query("
    SELECT s.id_log, s.id_copm, c.judul_copm,
           s.status_lama, s.status_baru, s.tgl_perubahan, s.catatan_perubahan,
           a.id_anggota, a.nama_anggota
    FROM STATUS_LOG s
    JOIN COPM c ON s.id_copm = c.id_copm
    JOIN ANGGOTA a ON s.id_anggota = a.id_anggota
    ORDER BY s.tgl_perubahan DESC, s.id_log DESC
")->fetchAll();

require_once '../layout/header.php';
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Audit Trail Perubahan Status (<code class="text-sky-700">STATUS_LOG</code>)</h1>
        <p class="text-sm text-slate-600 mt-1">Riwayat yang tercatat secara otomatis oleh trigger <code class="text-sky-700">trg_copm_status_log</code> setiap kali status COPM diubah.</p>
    </div>
    <a href="../copm/index.php" class="inline-flex items-center px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-sm font-semibold rounded-lg transition">
        ← Kembali ke Data COPM
    </a>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                    <th class="py-3.5 px-4 font-semibold">Log #</th>
                    <th class="py-3.5 px-4 font-semibold">Waktu Perubahan</th>
                    <th class="py-3.5 px-4 font-semibold">COPM</th>
                    <th class="py-3.5 px-4 font-semibold">Transisi Status</th>
                    <th class="py-3.5 px-4 font-semibold">Catatan</th>
                    <th class="py-3.5 px-4 font-semibold">Aktor</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php foreach ($logs as $l): ?>
                <tr class="hover:bg-slate-50/80 transition">
                    <td class="py-3 px-4 font-mono text-xs text-slate-500">#<?= htmlspecialchars($l['id_log']) ?></td>
                    <td class="py-3 px-4 text-xs text-slate-600 whitespace-nowrap"><?= htmlspecialchars(date('Y-m-d H:i:s', strtotime($l['tgl_perubahan']))) ?></td>
                    <td class="py-3 px-4">
                        <span class="font-mono font-bold text-xs text-sky-800"><?= htmlspecialchars(trim($l['id_copm'])) ?></span>
                        <span class="text-slate-700 ml-1"><?= htmlspecialchars($l['judul_copm']) ?></span>
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap text-xs font-semibold">
                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700"><?= htmlspecialchars($l['status_lama']) ?></span>
                        <span class="mx-1 text-slate-400">→</span>
                        <span class="px-2 py-0.5 rounded bg-sky-100 text-sky-800"><?= htmlspecialchars($l['status_baru']) ?></span>
                    </td>
                    <td class="py-3 px-4 text-xs text-slate-600"><?= htmlspecialchars($l['catatan_perubahan']) ?></td>
                    <td class="py-3 px-4 text-xs font-medium text-slate-800"><?= htmlspecialchars($l['nama_anggota']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../layout/footer.php'; ?>
