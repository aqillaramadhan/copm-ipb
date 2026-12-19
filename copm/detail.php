<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

$id = trim($_GET['id'] ?? '');
if ($id === '') {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT c.*, d.nama_divisi, e.nama_event,
           p.ukuran_poster, p.warna_dominan,
           v.durasi_detik, v.format_video,
           cap.jumlah_karakter, cap.hashtag
    FROM COPM c
    JOIN DIVISI d ON c.id_divisi = d.id_divisi
    LEFT JOIN EVENT e ON c.id_event = e.id_event
    LEFT JOIN COPM_POSTER p ON c.id_copm = p.id_copm
    LEFT JOIN COPM_VIDEO v ON c.id_copm = v.id_copm
    LEFT JOIN COPM_CAPTION cap ON c.id_copm = cap.id_copm
    WHERE c.id_copm = :id
");
$stmt->execute([':id' => $id]);
$copm = $stmt->fetch();

if (!$copm) {
    header('Location: index.php');
    exit;
}

$is_media    = !empty($_SESSION['is_media']);
$user_div_id = $_SESSION['user_divisi_id'] ?? '';

// Kontrol akses POV: Divisi Pengaju hanya boleh melihat pengajuan milik divisinya sendiri.
if (!$is_media && trim($copm['id_divisi']) !== $user_div_id) {
    header('Location: index.php?msg=forbidden');
    exit;
}

$stmt = $pdo->prepare("
    SELECT p.id_anggota, a.nama_anggota, a.jabatan, p.tgl_penugasan, p.is_pic_utama, p.tgl_akhir_penugasan
    FROM PENUGASAN p
    JOIN ANGGOTA a ON p.id_anggota = a.id_anggota
    WHERE p.id_copm = :id
    ORDER BY p.is_pic_utama DESC, p.id_anggota ASC
");
$stmt->execute([':id' => $id]);
$penugasan = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT r.no_revisi, r.catatan_revisi, r.tgl_revisi, r.tgl_deadline_revisi, a.nama_anggota AS supervisor
    FROM REVISI r
    JOIN ANGGOTA a ON r.id_supervisor = a.id_anggota
    WHERE r.id_copm = :id
    ORDER BY r.no_revisi ASC
");
$stmt->execute([':id' => $id]);
$revisi = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT j.id_jadwal, am.platform, am.username, j.waktu_tayang_rencana, j.waktu_tayang_realisasi,
           j.link_postingan, j.status_jadwal
    FROM JADWAL_POSTING j
    JOIN AKUN_MEDIA am ON j.id_akun = am.id_akun
    WHERE j.id_copm = :id
    ORDER BY j.waktu_tayang_rencana ASC
");
$stmt->execute([':id' => $id]);
$jadwal = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT id_file, nama_file, tipe_file, ukuran_file, link_file, tgl_unggah
    FROM FILE_HASIL
    WHERE id_copm = :id
    ORDER BY tgl_unggah ASC
");
$stmt->execute([':id' => $id]);
$files = $stmt->fetchAll();

$page_title = 'Detail COPM ' . $id;

function fmtWaktu($ts)
{
    return $ts ? date('Y-m-d H:i', strtotime($ts)) : '-';
}

function fmtUkuran($bytes)
{
    if ($bytes === null) {
        return '-';
    }
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2, ',', '.') . ' MB';
    }
    return number_format($bytes / 1024, 1, ',', '.') . ' KB';
}

function badgeStatusDetail($status)
{
    $map = [
        'Masuk'      => 'bg-slate-100 text-slate-700 border-slate-300',
        'Diproses'   => 'bg-amber-50 text-amber-700 border-amber-300',
        'Review'     => 'bg-purple-50 text-purple-700 border-purple-300',
        'Disetujui'  => 'bg-cyan-50 text-cyan-700 border-cyan-300',
        'Terjadwal'  => 'bg-blue-50 text-blue-700 border-blue-300',
        'Tayang'     => 'bg-emerald-50 text-emerald-700 border-emerald-300',
        'Dibatalkan' => 'bg-rose-50 text-rose-700 border-rose-300',
    ];
    $cls = $map[$status] ?? 'bg-slate-100 text-slate-700 border-slate-300';
    return '<span class="px-2.5 py-1 text-xs font-semibold rounded-full border ' . $cls . '">' . htmlspecialchars($status) . '</span>';
}

require_once '../layout/header.php';
?>

<div class="mb-6">
    <a href="index.php" class="text-xs font-semibold text-sky-700 hover:underline">← Kembali ke Daftar COPM</a>
    <div class="mt-2 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight"><?= htmlspecialchars($copm['judul_copm']) ?></h1>
            <p class="text-sm text-slate-600 mt-1">
                <span class="font-mono font-semibold text-slate-800"><?= htmlspecialchars($id) ?></span>
                · <?= htmlspecialchars($copm['nama_divisi']) ?>
                · Event: <?= htmlspecialchars($copm['nama_event'] ?? 'Non-Event / Umum') ?>
            </p>
        </div>
        <div class="shrink-0"><?= badgeStatusDetail($copm['status_copm']) ?></div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-5">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Ringkasan Pengajuan</h2>
        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
            <div><dt class="text-xs text-slate-500">Tanggal Masuk</dt><dd class="font-mono text-slate-900"><?= htmlspecialchars($copm['tgl_masuk']) ?></dd></div>
            <div><dt class="text-xs text-slate-500">Tenggat Kumpul Materi</dt><dd class="font-mono text-slate-900"><?= htmlspecialchars($copm['deadline_materi']) ?></dd></div>
            <div><dt class="text-xs text-slate-500">Target Tanggal Tayang</dt><dd class="font-mono font-semibold text-slate-900"><?= htmlspecialchars($copm['tgl_posting_diminta']) ?></dd></div>
        </dl>
        <div class="mt-4">
            <div class="text-xs text-slate-500">Deskripsi Kebutuhan</div>
            <p class="text-sm text-slate-800 mt-1"><?= htmlspecialchars($copm['deskripsi_kebutuhan'] ?? '-') ?></p>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Kebutuhan Konten</h2>
        <div class="space-y-2 text-xs">
            <?php if ($copm['ukuran_poster']): ?>
                <div class="px-3 py-2 rounded-lg bg-indigo-50 text-indigo-800 border border-indigo-200">Poster: <?= htmlspecialchars($copm['ukuran_poster']) ?> · <?= htmlspecialchars($copm['warna_dominan'] ?? '-') ?></div>
            <?php endif; ?>
            <?php if ($copm['format_video']): ?>
                <div class="px-3 py-2 rounded-lg bg-rose-50 text-rose-800 border border-rose-200">Video: <?= (int) $copm['durasi_detik'] ?> detik · <?= htmlspecialchars($copm['format_video']) ?></div>
            <?php endif; ?>
            <?php if ($copm['jumlah_karakter'] !== null || $copm['hashtag'] !== null): ?>
                <div class="px-3 py-2 rounded-lg bg-teal-50 text-teal-800 border border-teal-200">Caption: <?= $copm['jumlah_karakter'] !== null ? (int) $copm['jumlah_karakter'] . ' karakter' : '-' ?> · <?= htmlspecialchars($copm['hashtag'] ?? '-') ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Penugasan Tim Media</h2>
            <span class="text-[11px] text-slate-500"><?= count($penugasan) ?> anggota</span>
        </div>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase tracking-wider">
                <tr><th class="py-2.5 px-4 font-semibold">Anggota</th><th class="py-2.5 px-4 font-semibold">Peran</th><th class="py-2.5 px-4 font-semibold">Periode</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($penugasan)): ?>
                    <tr><td colspan="3" class="py-5 px-4 text-center text-slate-500">Belum ada penugasan.</td></tr>
                <?php else: foreach ($penugasan as $pg): ?>
                    <tr>
                        <td class="py-2.5 px-4"><div class="font-semibold text-slate-900"><?= htmlspecialchars($pg['nama_anggota']) ?></div><div class="text-slate-500"><?= htmlspecialchars($pg['jabatan']) ?></div></td>
                        <td class="py-2.5 px-4"><?= $pg['is_pic_utama'] ? '<span class="px-2 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 font-semibold">PIC Utama</span>' : 'Anggota Tim' ?></td>
                        <td class="py-2.5 px-4 font-mono text-slate-700"><?= htmlspecialchars($pg['tgl_penugasan']) ?> s.d. <?= htmlspecialchars($pg['tgl_akhir_penugasan'] ?? 'berjalan') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Riwayat Revisi</h2>
            <span class="text-[11px] text-slate-500"><?= count($revisi) ?> dari maks. 3 putaran</span>
        </div>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase tracking-wider">
                <tr><th class="py-2.5 px-4 font-semibold">No</th><th class="py-2.5 px-4 font-semibold">Catatan</th><th class="py-2.5 px-4 font-semibold">Tenggat</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($revisi)): ?>
                    <tr><td colspan="3" class="py-5 px-4 text-center text-slate-500">Belum ada catatan revisi.</td></tr>
                <?php else: foreach ($revisi as $rv): ?>
                    <tr>
                        <td class="py-2.5 px-4 font-mono font-bold text-slate-800"><?= (int) $rv['no_revisi'] ?></td>
                        <td class="py-2.5 px-4"><div class="text-slate-900"><?= htmlspecialchars($rv['catatan_revisi']) ?></div><div class="text-slate-500 mt-0.5">oleh <?= htmlspecialchars($rv['supervisor']) ?> · <?= htmlspecialchars(fmtWaktu($rv['tgl_revisi'])) ?></div></td>
                        <td class="py-2.5 px-4 font-mono text-slate-700 whitespace-nowrap"><?= htmlspecialchars($rv['tgl_deadline_revisi']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Jadwal Posting</h2>
            <span class="text-[11px] text-slate-500"><?= count($jadwal) ?> jadwal</span>
        </div>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase tracking-wider">
                <tr><th class="py-2.5 px-4 font-semibold">Akun</th><th class="py-2.5 px-4 font-semibold">Rencana / Realisasi</th><th class="py-2.5 px-4 font-semibold">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($jadwal)): ?>
                    <tr><td colspan="3" class="py-5 px-4 text-center text-slate-500">Belum ada jadwal posting.</td></tr>
                <?php else: foreach ($jadwal as $jd): ?>
                    <tr>
                        <td class="py-2.5 px-4"><div class="font-semibold text-slate-900"><?= htmlspecialchars($jd['platform']) ?></div><div class="text-slate-500"><?= htmlspecialchars($jd['username']) ?></div></td>
                        <td class="py-2.5 px-4 font-mono text-slate-700"><?= htmlspecialchars(fmtWaktu($jd['waktu_tayang_rencana'])) ?><br><span class="text-slate-500"><?= htmlspecialchars(fmtWaktu($jd['waktu_tayang_realisasi'])) ?></span></td>
                        <td class="py-2.5 px-4">
                            <?= badgeStatusDetail($jd['status_jadwal']) ?>
                            <?php if (!empty($jd['link_postingan'])): ?>
                                <a href="<?= htmlspecialchars($jd['link_postingan']) ?>" target="_blank" rel="noopener noreferrer" class="block mt-1 text-sky-700 hover:underline">Lihat postingan</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">File Hasil Final</h2>
            <span class="text-[11px] text-slate-500"><?= count($files) ?> berkas</span>
        </div>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase tracking-wider">
                <tr><th class="py-2.5 px-4 font-semibold">Nama Berkas</th><th class="py-2.5 px-4 font-semibold">Tipe</th><th class="py-2.5 px-4 font-semibold text-right">Ukuran</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($files)): ?>
                    <tr><td colspan="3" class="py-5 px-4 text-center text-slate-500">Belum ada berkas hasil.</td></tr>
                <?php else: foreach ($files as $fh): ?>
                    <tr>
                        <td class="py-2.5 px-4"><a href="<?= htmlspecialchars($fh['link_file']) ?>" target="_blank" rel="noopener noreferrer" class="font-semibold text-sky-700 hover:underline"><?= htmlspecialchars($fh['nama_file']) ?></a><div class="text-slate-500">Diunggah <?= htmlspecialchars(fmtWaktu($fh['tgl_unggah'])) ?></div></td>
                        <td class="py-2.5 px-4 text-slate-700"><?= htmlspecialchars($fh['tipe_file']) ?></td>
                        <td class="py-2.5 px-4 text-right font-mono text-slate-700"><?= htmlspecialchars(fmtUkuran($fh['ukuran_file'])) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../layout/footer.php'; ?>
