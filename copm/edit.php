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

$stmt = $pdo->prepare("SELECT * FROM COPM WHERE id_copm = :id");
$stmt->execute([':id' => $id]);
$copm = $stmt->fetch();

if (!$copm) {
    header('Location: index.php');
    exit;
}

$is_media    = !empty($_SESSION['is_media']);
$user_div_id = $_SESSION['user_divisi_id'] ?? '';

if (!$is_media && (trim($copm['id_divisi']) !== $user_div_id || $copm['status_copm'] !== 'Masuk')) {
    header('Location: index.php?msg=forbidden');
    exit;
}

$page_title  = $is_media ? "Kelola Status & Data $id" : "Edit Pengajuan $id";
$divisi_list = $pdo->query("SELECT id_divisi, nama_divisi FROM DIVISI ORDER BY id_divisi ASC")->fetchAll();
$event_list  = $pdo->query("SELECT id_event, nama_event FROM EVENT ORDER BY tgl_mulai DESC")->fetchAll();

$poster = $pdo->prepare("SELECT * FROM COPM_POSTER WHERE id_copm = :id");
$poster->execute([':id' => $id]);
$poster = $poster->fetch();

$video = $pdo->prepare("SELECT * FROM COPM_VIDEO WHERE id_copm = :id");
$video->execute([':id' => $id]);
$video = $video->fetch();

$caption = $pdo->prepare("SELECT * FROM COPM_CAPTION WHERE id_copm = :id");
$caption->execute([':id' => $id]);
$caption = $caption->fetch();

$status_options = ['Masuk', 'Diproses', 'Review', 'Disetujui', 'Terjadwal', 'Tayang'];
$actor_id       = $_SESSION['user_id'];
$errors         = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul_copm          = trim($_POST['judul_copm'] ?? '');
    $id_divisi           = $is_media ? trim($_POST['id_divisi'] ?? '') : trim($copm['id_divisi']);
    $id_event            = trim($_POST['id_event'] ?? '') !== '' ? trim($_POST['id_event']) : null;
    $deskripsi_kebutuhan = trim($_POST['deskripsi_kebutuhan'] ?? '');
    $tgl_masuk           = $_POST['tgl_masuk'] ?? $copm['tgl_masuk'];
    $deadline_materi     = $_POST['deadline_materi'] ?? $copm['deadline_materi'];
    $tgl_posting_diminta = $_POST['tgl_posting_diminta'] ?? $copm['tgl_posting_diminta'];
    $status_copm         = $is_media ? ($_POST['status_copm'] ?? $copm['status_copm']) : 'Masuk';
    $catatan_status      = trim($_POST['catatan_status'] ?? '');

    $is_poster  = isset($_POST['is_poster']);
    $is_video   = isset($_POST['is_video']);
    $is_caption = isset($_POST['is_caption']);

    if ($judul_copm === '' || $id_divisi === '') {
        $errors[] = 'Judul publikasi dan divisi pengaju wajib diisi.';
    }
    if (strtotime($tgl_posting_diminta) < strtotime($tgl_masuk . ' +3 days')) {
        $errors[] = 'Tanggal posting diminta harus minimal H+3 dari tanggal masuk.';
    }
    if (strtotime($deadline_materi) >= strtotime($tgl_posting_diminta)) {
        $errors[] = 'Tenggat kumpul materi harus lebih awal dari tanggal posting yang diminta.';
    }
    if (!$is_poster && !$is_video && !$is_caption) {
        $errors[] = 'Pilih minimal satu jenis konten yang dibutuhkan.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $pdo->exec("SET LOCAL app.current_user_id = " . $pdo->quote($actor_id));

            $upd = $pdo->prepare("
                UPDATE COPM
                SET judul_copm = :judul,
                    deskripsi_kebutuhan = :deskripsi,
                    tgl_masuk = :tgl_masuk,
                    deadline_materi = :deadline,
                    tgl_posting_diminta = :tgl_posting,
                    status_copm = :status,
                    id_divisi = :id_divisi,
                    id_event = :id_event
                WHERE id_copm = :id
            ");
            $upd->execute([
                ':judul'       => $judul_copm,
                ':deskripsi'   => $deskripsi_kebutuhan,
                ':tgl_masuk'   => $tgl_masuk,
                ':deadline'    => $deadline_materi,
                ':tgl_posting' => $tgl_posting_diminta,
                ':status'      => $status_copm,
                ':id_divisi'   => $id_divisi,
                ':id_event'    => $id_event,
                ':id'          => $id,
            ]);

            if ($copm['status_copm'] !== $status_copm) {
                $note = $catatan_status !== ''
                    ? $catatan_status
                    : "Transisi status: {$copm['status_copm']} -> {$status_copm}";
                $pdo->prepare("
                    UPDATE STATUS_LOG
                    SET catatan_perubahan = :note
                    WHERE id_copm = :id
                      AND id_log = (SELECT MAX(id_log) FROM STATUS_LOG WHERE id_copm = :id2)
                ")->execute([':note' => $note, ':id' => $id, ':id2' => $id]);
            }

            $pdo->prepare("DELETE FROM COPM_POSTER WHERE id_copm = :id")->execute([':id' => $id]);
            if ($is_poster) {
                $pdo->prepare("INSERT INTO COPM_POSTER (id_copm, ukuran_poster, warna_dominan) VALUES (:id, :ukuran, :warna)")
                    ->execute([
                        ':id'     => $id,
                        ':ukuran' => trim($_POST['ukuran_poster'] ?? '1080x1350 px (4:5 Feed)'),
                        ':warna'  => trim($_POST['warna_dominan'] ?? 'Biru IPB & Putih'),
                    ]);
            }

            $pdo->prepare("DELETE FROM COPM_VIDEO WHERE id_copm = :id")->execute([':id' => $id]);
            if ($is_video) {
                $pdo->prepare("INSERT INTO COPM_VIDEO (id_copm, durasi_detik, format_video) VALUES (:id, :durasi, :format)")
                    ->execute([
                        ':id'     => $id,
                        ':durasi' => max(1, (int) ($_POST['durasi_detik'] ?? 30)),
                        ':format' => $_POST['format_video'] ?? 'REELS',
                    ]);
            }

            $pdo->prepare("DELETE FROM COPM_CAPTION WHERE id_copm = :id")->execute([':id' => $id]);
            if ($is_caption) {
                $pdo->prepare("INSERT INTO COPM_CAPTION (id_copm, jumlah_karakter, hashtag) VALUES (:id, :kar, :tag)")
                    ->execute([
                        ':id'  => $id,
                        ':kar' => max(1, (int) ($_POST['jumlah_karakter'] ?? 500)),
                        ':tag' => trim($_POST['hashtag'] ?? '#OrmawaIPB #IPBUniversity'),
                    ]);
            }

            $pdo->commit();
            header('Location: index.php?msg=updated');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $sqlState = $e->getCode();
            if ($sqlState === '23514') {
                $errors[] = 'Perubahan ditolak karena melanggar aturan jadwal (tanggal tayang minimal H+3 dari tanggal masuk dan tenggat materi sebelum tanggal tayang).';
            } elseif ($sqlState === '22001') {
                $errors[] = 'Teks yang dimasukkan terlalu panjang dan melebihi batas karakter kolom.';
            } elseif ($sqlState === '23503') {
                $errors[] = 'Referensi divisi atau event yang dipilih tidak ditemukan.';
            } else {
                $errors[] = 'Terjadi kendala saat memperbarui data. Silakan periksa kembali isian formulir.';
            }
        }
    }
}

require_once '../layout/header.php';
?>

<div class="max-w-3xl mx-auto">
    <div class="mb-6">
        <a href="index.php" class="text-xs font-semibold text-sky-700 hover:underline">← Kembali ke Daftar COPM</a>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight mt-2">
            <?= $is_media ? "Ubah Data & Status COPM (" . htmlspecialchars($id) . ")" : "Ubah Detail Pengajuan COPM (" . htmlspecialchars($id) . ")" ?>
        </h1>
        <p class="text-sm text-slate-600 mt-1">
            <?= $is_media
                ? 'Setiap perubahan status alur produksi akan tercatat otomatis di riwayat audit sistem.'
                : 'Perubahan detail pengajuan hanya dapat dilakukan selama status masih Masuk dan belum diproses Tim Media.' ?>
        </p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 text-sm space-y-1">
            <?php foreach ($errors as $err): ?>
                <div>• <?= htmlspecialchars($err) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-6">
        <?php if ($is_media): ?>
            <div class="p-4 rounded-xl bg-sky-50/70 border border-sky-200 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-sky-900 mb-1.5">Status Alur Produksi *</label>
                        <select name="status_copm" class="w-full px-3.5 py-2 border border-sky-300 rounded-lg text-sm font-semibold bg-white text-slate-900 focus:outline-none focus:ring-2 focus:ring-sky-500">
                            <?php foreach ($status_options as $st): ?>
                                <option value="<?= $st ?>" <?= (($_POST['status_copm'] ?? $copm['status_copm']) === $st) ? 'selected' : '' ?>>
                                    <?= $st ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-sky-900 mb-1.5">Diperbarui Oleh</label>
                        <div class="px-3.5 py-2 border border-sky-200 rounded-lg text-sm bg-white text-slate-800 flex items-center justify-between">
                            <span class="font-medium"><?= htmlspecialchars($_SESSION['user_name'] ?? '') ?></span>
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Terverifikasi</span>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-sky-900 mb-1.5">Catatan Perubahan Status (Opsional)</label>
                    <input type="text" name="catatan_status" placeholder="Contoh: Revisi ukuran font disetujui, siap dijadwalkan tayang"
                           value="<?= htmlspecialchars($_POST['catatan_status'] ?? '') ?>"
                           class="w-full px-3.5 py-2 border border-sky-200 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                </div>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">ID COPM</label>
                <input type="text" disabled value="<?= htmlspecialchars($id) ?>"
                       class="w-full px-3.5 py-2 border border-slate-200 bg-slate-100 text-slate-500 rounded-lg text-sm font-mono">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Judul Publikasi Konten *</label>
                <input type="text" name="judul_copm" required
                       value="<?= htmlspecialchars($_POST['judul_copm'] ?? $copm['judul_copm']) ?>"
                       class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Divisi Pengaju *</label>
                <?php if ($is_media): ?>
                    <select name="id_divisi" required class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                        <?php foreach ($divisi_list as $d): ?>
                            <?php $did = trim($d['id_divisi']); ?>
                            <option value="<?= htmlspecialchars($did) ?>" <?= (($_POST['id_divisi'] ?? trim($copm['id_divisi'])) === $did) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($did . ' - ' . $d['nama_divisi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input type="text" disabled value="<?= htmlspecialchars(trim($copm['id_divisi']) . ' - ' . ($_SESSION['user_divisi_nama'] ?? '')) ?>"
                           class="w-full px-3.5 py-2 border border-slate-200 bg-slate-100 text-slate-700 rounded-lg text-sm">
                <?php endif; ?>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Terkait Event (Opsional)</label>
                <select name="id_event" class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                    <option value="">-- Non-Event / Umum --</option>
                    <?php foreach ($event_list as $ev): ?>
                        <?php $eid = trim($ev['id_event']); ?>
                        <option value="<?= htmlspecialchars($eid) ?>" <?= (($_POST['id_event'] ?? trim((string) $copm['id_event'])) === $eid) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($eid . ' - ' . $ev['nama_event']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Deskripsi Kebutuhan</label>
            <textarea name="deskripsi_kebutuhan" rows="3"
                      class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"><?= htmlspecialchars($_POST['deskripsi_kebutuhan'] ?? $copm['deskripsi_kebutuhan']) ?></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Tanggal Masuk *</label>
                <input type="date" name="tgl_masuk" required value="<?= htmlspecialchars($_POST['tgl_masuk'] ?? $copm['tgl_masuk']) ?>"
                       class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Tenggat Kumpul Materi *</label>
                <input type="date" name="deadline_materi" required value="<?= htmlspecialchars($_POST['deadline_materi'] ?? $copm['deadline_materi']) ?>"
                       class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Target Tanggal Tayang *</label>
                <input type="date" name="tgl_posting_diminta" required value="<?= htmlspecialchars($_POST['tgl_posting_diminta'] ?? $copm['tgl_posting_diminta']) ?>"
                       class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
        </div>

        <div class="pt-2 border-t border-slate-200">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-3">Jenis Konten yang Dibutuhkan</p>
            <div class="space-y-4">
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60">
                    <label class="inline-flex items-center space-x-2.5 cursor-pointer">
                        <input type="checkbox" name="is_poster" class="w-4 h-4 text-sky-600 rounded" <?= ($poster || isset($_POST['is_poster'])) ? 'checked' : '' ?>>
                        <span class="font-semibold text-sm text-indigo-900">Poster (Desain Grafis / Feed / Story)</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Ukuran & Rasio Poster</label>
                            <input type="text" name="ukuran_poster" placeholder="Contoh: 1080x1350 px (4:5 Feed)"
                                   value="<?= htmlspecialchars($_POST['ukuran_poster'] ?? ($poster['ukuran_poster'] ?? '1080x1350 px (4:5 Feed)')) ?>"
                                   class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Palet / Warna Dominan</label>
                            <input type="text" name="warna_dominan" placeholder="Contoh: Biru IPB & Putih"
                                   value="<?= htmlspecialchars($_POST['warna_dominan'] ?? ($poster['warna_dominan'] ?? 'Biru IPB & Putih')) ?>"
                                   class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                        </div>
                    </div>
                </div>

                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60">
                    <label class="inline-flex items-center space-x-2.5 cursor-pointer">
                        <input type="checkbox" name="is_video" class="w-4 h-4 text-sky-600 rounded" <?= ($video || isset($_POST['is_video'])) ? 'checked' : '' ?>>
                        <span class="font-semibold text-sm text-rose-900">Video (Reels / Short / Teaser)</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Target Durasi Video (Detik)</label>
                            <div class="relative">
                                <input type="number" name="durasi_detik" min="1" placeholder="Contoh: 30"
                                       value="<?= htmlspecialchars($_POST['durasi_detik'] ?? ($video['durasi_detik'] ?? '30')) ?>"
                                       class="w-full pl-3 pr-14 py-1.5 border border-slate-300 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                                <span class="absolute inset-y-0 right-3 flex items-center text-[11px] font-medium text-slate-400 pointer-events-none">detik</span>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Format Publikasi Video</label>
                            <select name="format_video" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                                <?php $cur_fmt = $_POST['format_video'] ?? ($video['format_video'] ?? 'REELS'); ?>
                                <?php foreach (['REELS', 'MP4', 'SHORT', 'MOV', 'AVI', 'WEBM'] as $fmt): ?>
                                    <option value="<?= $fmt ?>" <?= ($cur_fmt === $fmt) ? 'selected' : '' ?>><?= $fmt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60">
                    <label class="inline-flex items-center space-x-2.5 cursor-pointer">
                        <input type="checkbox" name="is_caption" class="w-4 h-4 text-sky-600 rounded" <?= ($caption || isset($_POST['is_caption'])) ? 'checked' : '' ?>>
                        <span class="font-semibold text-sm text-teal-900">Caption (Teks Publikasi & Hashtag)</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Estimasi Panjang Teks (Karakter)</label>
                            <div class="relative">
                                <input type="number" name="jumlah_karakter" min="1" placeholder="Contoh: 500"
                                       value="<?= htmlspecialchars($_POST['jumlah_karakter'] ?? ($caption['jumlah_karakter'] ?? '500')) ?>"
                                       class="w-full pl-3 pr-16 py-1.5 border border-slate-300 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                                <span class="absolute inset-y-0 right-3 flex items-center text-[11px] font-medium text-slate-400 pointer-events-none">karakter</span>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Hashtag Wajib</label>
                            <input type="text" name="hashtag" placeholder="Contoh: #OrmawaIPB #IPBUniversity"
                                   value="<?= htmlspecialchars($_POST['hashtag'] ?? ($caption['hashtag'] ?? '#OrmawaIPB #IPBUniversity')) ?>"
                                   class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-200 flex items-center justify-end space-x-3">
            <a href="index.php" class="px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 rounded-lg transition">Batal</a>
            <button type="submit" class="px-5 py-2.5 bg-[#0f294a] hover:bg-sky-900 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<?php require_once '../layout/footer.php'; ?>