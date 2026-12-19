<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

$page_title = 'Akun Media Sosial';

$akun_list = $pdo->query("
    SELECT am.id_akun, am.platform, am.username, am.link_profil, am.status_aktif,
           COUNT(j.id_jadwal) AS total_jadwal,
           COUNT(j.id_jadwal) FILTER (WHERE j.status_jadwal = 'Terjadwal')  AS jadwal_terjadwal,
           COUNT(j.id_jadwal) FILTER (WHERE j.status_jadwal = 'Tayang')     AS jadwal_tayang,
           COUNT(j.id_jadwal) FILTER (WHERE j.status_jadwal = 'Dibatalkan') AS jadwal_batal
    FROM AKUN_MEDIA am
    LEFT JOIN JADWAL_POSTING j ON am.id_akun = j.id_akun
    GROUP BY am.id_akun, am.platform, am.username, am.link_profil, am.status_aktif
    ORDER BY am.id_akun ASC
")->fetchAll();

$jml_aktif = 0;
foreach ($akun_list as $ak) {
    if ($ak['status_aktif']) {
        $jml_aktif++;
    }
}

require_once '../layout/header.php';
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Akun Media Sosial Organisasi</h1>
    <p class="text-sm text-slate-600 mt-1">
        Daftar akun resmi yang menjadi target jadwal posting (baca-saja). <?= (int) $jml_aktif ?> dari <?= count($akun_list) ?> akun berstatus aktif.
    </p>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs text-slate-600 uppercase tracking-wider">
                <tr>
                    <th class="py-3.5 px-4 font-semibold">ID</th>
                    <th class="py-3.5 px-4 font-semibold">Platform</th>
                    <th class="py-3.5 px-4 font-semibold">Username / Profil</th>
                    <th class="py-3.5 px-4 font-semibold">Status</th>
                    <th class="py-3.5 px-4 font-semibold text-center">Total Jadwal</th>
                    <th class="py-3.5 px-4 font-semibold text-center">Terjadwal</th>
                    <th class="py-3.5 px-4 font-semibold text-center">Tayang</th>
                    <th class="py-3.5 px-4 font-semibold text-center">Dibatalkan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($akun_list)): ?>
                    <tr><td colspan="8" class="py-10 text-center text-slate-500">Belum ada akun media terdaftar.</td></tr>
                <?php else: foreach ($akun_list as $ak): ?>
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3.5 px-4 font-mono font-bold text-xs text-slate-800"><?= htmlspecialchars(trim($ak['id_akun'])) ?></td>
                        <td class="py-3.5 px-4 font-semibold text-slate-900"><?= htmlspecialchars($ak['platform']) ?></td>
                        <td class="py-3.5 px-4">
                            <div class="text-slate-900"><?= htmlspecialchars($ak['username']) ?></div>
                            <?php if (!empty($ak['link_profil'])): ?>
                                <a href="<?= htmlspecialchars($ak['link_profil']) ?>" target="_blank" rel="noopener noreferrer" class="text-xs text-sky-700 hover:underline"><?= htmlspecialchars($ak['link_profil']) ?></a>
                            <?php endif; ?>
                        </td>
                        <td class="py-3.5 px-4">
                            <?php if ($ak['status_aktif']): ?>
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full border bg-emerald-50 text-emerald-700 border-emerald-300">Aktif</span>
                            <?php else: ?>
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full border bg-slate-100 text-slate-600 border-slate-300">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3.5 px-4 text-center font-mono font-semibold text-slate-900"><?= (int) $ak['total_jadwal'] ?></td>
                        <td class="py-3.5 px-4 text-center font-mono text-blue-700"><?= (int) $ak['jadwal_terjadwal'] ?></td>
                        <td class="py-3.5 px-4 text-center font-mono text-emerald-700"><?= (int) $ak['jadwal_tayang'] ?></td>
                        <td class="py-3.5 px-4 text-center font-mono text-rose-700"><?= (int) $ak['jadwal_batal'] ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../layout/footer.php'; ?>
