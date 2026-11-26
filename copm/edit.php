<?php
require_once '../config/db.php';
$page_title = 'Edit Pengajuan COPM';

$id = $_GET['id'] ?? '';
if ($id === '') {
    header('Location: index.php');
    exit;
}

// Ambil data COPM beserta subtype yang ada
$stmt = $pdo->prepare("
    SELECT c.*,
           p.ukuran_poster, p.warna_dominan,
           v.durasi_detik, v.format_video,
           cap.jumlah_karakter, cap.hashtag
    FROM COPM c
    LEFT JOIN COPM_POSTER p ON c.id_copm = p.id_copm
    LEFT JOIN COPM_VIDEO v ON c.id_copm = v.id_copm
    LEFT JOIN COPM_CAPTION cap ON c.id_copm = cap.id_copm
    WHERE c.id_copm = :id
");
$stmt->execute([':id' => $id]);
$copm = $stmt->fetch();

if (!$copm) {
    die("Data COPM dengan ID " . htmlspecialchars($id) . " tidak ditemukan.");
}

$divisi_list  = $pdo->query("SELECT id_divisi, nama_divisi FROM DIVISI ORDER BY id_divisi")->fetchAll();
$event_list   = $pdo->query("SELECT id_event, nama_event FROM EVENT ORDER BY tgl_mulai DESC")->fetchAll();
$anggota_list = $pdo->query("SELECT id_anggota, nama_anggota, jabatan FROM ANGGOTA WHERE id_divisi = 'DIV02' ORDER BY id_anggota")->fetchAll();
$status_list  = ['Masuk', 'Diproses', 'Review', 'Disetujui', 'Terjadwal', 'Tayang'];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul_copm          = trim($_POST['judul_copm'] ?? '');
    $deskripsi_kebutuhan = trim($_POST['deskripsi_kebutuhan'] ?? '');
    $tgl_masuk           = $_POST['tgl_masuk'] ?? $copm['tgl_masuk'];
    $deadline_materi     = $_POST['deadline_materi'] ?? $copm['deadline_materi'];
    $tgl_posting_diminta = $_POST['tgl_posting_diminta'] ?? $copm['tgl_posting_diminta'];
    $status_copm         = $_POST['status_copm'] ?? $copm['status_copm'];
    $id_divisi           = $_POST['id_divisi'] ?? $copm['id_divisi'];
    $id_event            = ($_POST['id_event'] ?? '') !== '' ? $_POST['id_event'] : null;
    $actor_id            = $_POST['actor_id'] ?? 'A001';

    $use_poster  = isset($_POST['use_poster']);
    $use_video   = isset($_POST['use_video']);
    $use_caption = isset($_POST['use_caption']);

    if ($judul_copm === '' || $id_divisi === '') {
        $errors[] = 'Judul Konten dan Divisi Pengaju wajib diisi.';
    }
    if (strtotime($tgl_posting_diminta) < strtotime($tgl_masuk . ' +3 days')) {
        $errors[] = 'Aturan H-3: Tanggal posting diminta minimal 3 hari setelah tanggal masuk.';
    }
    if (strtotime($deadline_materi) >= strtotime($tgl_posting_diminta)) {
        $errors[] = 'Aturan Timeline: Deadline materi harus lebih awal dari tanggal posting diminta.';
    }
    if (!$use_poster && !$use_video && !$use_caption) {
        $errors[] = 'Minimal satu subtype konten (Poster, Video, atau Caption) harus dipilih.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Set sesi user PostgreSQL agar trigger STATUS_LOG mencatat aktor yang tepat
            $stmtActor = $pdo->prepare("SELECT set_config('app.current_user_id', :actor, true)");
            $stmtActor->execute([':actor' => $actor_id]);

            $stmtUpd = $pdo->prepare("
                UPDATE COPM
                SET judul_copm = :judul,
                    deskripsi_kebutuhan = :desk,
                    tgl_masuk = :masuk,
                    tgl_posting_diminta = :posting,
                    deadline_materi = :deadline,
                    status_copm = :status,
                    id_divisi = :divisi,
                    id_event = :event
                WHERE id_copm = :id
            ");
            $stmtUpd->execute([
                ':judul'    => $judul_copm,
                ':desk'     => $deskripsi_kebutuhan,
                ':masuk'    => $tgl_masuk,
                ':posting'  => $tgl_posting_diminta,
                ':deadline' => $deadline_materi,
                ':status'   => $status_copm,
                ':divisi'   => $id_divisi,
                ':event'    => $id_event,
                ':id'       => $id,
            ]);

            // Sinkronisasi Subtype Poster
            $pdo->prepare("DELETE FROM COPM_POSTER WHERE id_copm = :id")->execute([':id' => $id]);
            if ($use_poster) {
                $pdo->prepare("INSERT INTO COPM_POSTER (id_copm, ukuran_poster, warna_dominan) VALUES (:id, :ukuran, :warna)")
                    ->execute([
                        ':id'     => $id,
                        ':ukuran' => trim($_POST['ukuran_poster'] ?? '1080x1350 px (4:5 Feed)'),
                        ':warna'  => trim($_POST['warna_dominan'] ?? 'Biru IPB & Putih'),
                    ]);
            }

            // Sinkronisasi Subtype Video
            $pdo->prepare("DELETE FROM COPM_VIDEO WHERE id_copm = :id")->execute([':id' => $id]);
            if ($use_video) {
                $pdo->prepare("INSERT INTO COPM_VIDEO (id_copm, durasi_detik, format_video) VALUES (:id, :durasi, :format)")
                    ->execute([
                        ':id'     => $id,
                        ':durasi' => max(1, (int) ($_POST['durasi_detik'] ?? 30)),
                        ':format' => $_POST['format_video'] ?? 'REELS',
                    ]);
            }

            // Sinkronisasi Subtype Caption
            $pdo->prepare("DELETE FROM COPM_CAPTION WHERE id_copm = :id")->execute([':id' => $id]);
            if ($use_caption) {
                $pdo->prepare("INSERT INTO COPM_CAPTION (id_copm, jumlah_karakter, hashtag) VALUES (:id, :kar, :tag)")
                    ->execute([
                        ':id'  => $id,
                        ':kar' => max(1, (int) ($_POST['jumlah_karakter'] ?? 500)),
                        ':tag' => trim($_POST['hashtag'] ?? '#OrmawaIPB'),
                    ]);
            }

            $pdo->commit();
            header('Location: index.php?msg=updated');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Database Error: ' . $e->getMessage();
        }
    }
}

require_once '../layout/header.php';
?>

<div class="max-w-3xl mx-auto">
    <div class="mb-6">
        <a href="index.php" class="text-xs font-semibold text-sky-700 hover:underline">← Kembali ke Daftar COPM</a>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight mt-2">Ubah Data & Status COPM (<?= htmlspecialchars(trim($id)) ?>)</h1>
        <p class="text-sm text-slate-600 mt-1">Perubahan pada kolom <code class="text-sky-700">status_copm</code> otomatis memicu trigger audit ke <code class="text-sky-700">STATUS_LOG</code>.</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="mb-6 p-4 rounded-lg bg-rose-50 border border-rose-300 text-rose-800 text-sm space-y-1">
            <p class="font-bold">Gagal memperbarui data:</p>
            <ul class="list-disc list-inside">
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5">
        <!-- Kotak Highlight Status & Aktor Trigger -->
        <div class="p-4 rounded-xl bg-sky-50/70 border border-sky-200 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase text-sky-900 mb-1">Status Alur Produksi *</label>
                <select name="status_copm" class="w-full px-3 py-2 border border-sky-300 rounded-lg text-sm font-semibold bg-white text-slate-900">
                    <?php foreach ($status_list as $st): ?>
                        <option value="<?= $st ?>" <?= ($copm['status_copm'] === $st) ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-sky-900 mb-1">Pengurus Pembaru (Aktor Audit Log)</label>
                <select name="actor_id" class="w-full px-3 py-2 border border-sky-300 rounded-lg text-sm bg-white text-slate-900">
                    <?php foreach ($anggota_list as $ag): ?>
                        <?php $aid = trim($ag['id_anggota']); ?>
                        <option value="<?= htmlspecialchars($aid) ?>">
                            <?= htmlspecialchars($aid . ' - ' . $ag['nama_anggota']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">ID COPM (Primary Key)</label>
                <input type="text" disabled value="<?= htmlspecialchars(trim($copm['id_copm'])) ?>"
                       class="w-full px-3 py-2 border border-slate-200 bg-slate-100 text-slate-500 rounded-lg text-sm font-mono">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Judul Publikasi Konten *</label>
                <input type="text" name="judul_copm" maxlength="200" required
                       value="<?= htmlspecialchars($copm['judul_copm']) ?>"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Divisi Pengaju *</label>
                <select name="id_divisi" required class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                    <?php foreach ($divisi_list as $d): ?>
                        <?php $did = trim($d['id_divisi']); ?>
                        <option value="<?= htmlspecialchars($did) ?>" <?= (trim($copm['id_divisi']) === $did) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($did . ' - ' . $d['nama_divisi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Terkait Event</label>
                <select name="id_event" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                    <option value="">-- Non-Event / Umum --</option>
                    <?php foreach ($event_list as $e): ?>
                        <?php $eid = trim($e['id_event']); ?>
                        <option value="<?= htmlspecialchars($eid) ?>" <?= (trim((string)$copm['id_event']) === $eid) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($eid . ' - ' . $e['nama_event']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Deskripsi Kebutuhan</label>
            <textarea name="deskripsi_kebutuhan" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm"><?= htmlspecialchars($copm['deskripsi_kebutuhan'] ?? '') ?></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-slate-100">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Tanggal Masuk *</label>
                <input type="date" name="tgl_masuk" required value="<?= htmlspecialchars($copm['tgl_masuk']) ?>"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Deadline Materi *</label>
                <input type="date" name="deadline_materi" required value="<?= htmlspecialchars($copm['deadline_materi']) ?>"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Tgl Posting Diminta *</label>
                <input type="date" name="tgl_posting_diminta" required value="<?= htmlspecialchars($copm['tgl_posting_diminta']) ?>"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
        </div>

        <!-- Subtype Overlapping -->
        <div class="pt-3 border-t border-slate-200 space-y-3">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-700">Subtype Konten Terkait</p>

            <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/60">
                <label class="inline-flex items-center space-x-2 font-semibold text-sm text-indigo-900 cursor-pointer">
                    <input type="checkbox" name="use_poster" value="1" <?= $copm['ukuran_poster'] !== null ? 'checked' : '' ?>>
                    <span>COPM_POSTER</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-2.5 pl-6">
                    <input type="text" name="ukuran_poster" value="<?= htmlspecialchars($copm['ukuran_poster'] ?? '1080x1350 px (4:5 Feed)') ?>"
                           class="px-3 py-1.5 border border-slate-300 rounded bg-white text-xs">
                    <input type="text" name="warna_dominan" value="<?= htmlspecialchars($copm['warna_dominan'] ?? 'Biru IPB & Putih') ?>"
                           class="px-3 py-1.5 border border-slate-300 rounded bg-white text-xs">
                </div>
            </div>

            <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/60">
                <label class="inline-flex items-center space-x-2 font-semibold text-sm text-rose-900 cursor-pointer">
                    <input type="checkbox" name="use_video" value="1" <?= $copm['durasi_detik'] !== null ? 'checked' : '' ?>>
                    <span>COPM_VIDEO</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-2.5 pl-6">
                    <input type="number" name="durasi_detik" min="1" value="<?= htmlspecialchars($copm['durasi_detik'] ?? '30') ?>"
                           class="px-3 py-1.5 border border-slate-300 rounded bg-white text-xs">
                    <select name="format_video" class="px-3 py-1.5 border border-slate-300 rounded bg-white text-xs">
                        <?php foreach (['REELS', 'MP4', 'SHORT', 'MOV', 'WEBM'] as $fmt): ?>
                            <option value="<?= $fmt ?>" <?= (($copm['format_video'] ?? 'REELS') === $fmt) ? 'selected' : '' ?>><?= $fmt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/60">
                <label class="inline-flex items-center space-x-2 font-semibold text-sm text-teal-900 cursor-pointer">
                    <input type="checkbox" name="use_caption" value="1" <?= $copm['jumlah_karakter'] !== null ? 'checked' : '' ?>>
                    <span>COPM_CAPTION</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-2.5 pl-6">
                    <input type="number" name="jumlah_karakter" min="1" value="<?= htmlspecialchars($copm['jumlah_karakter'] ?? '500') ?>"
                           class="px-3 py-1.5 border border-slate-300 rounded bg-white text-xs">
                    <input type="text" name="hashtag" value="<?= htmlspecialchars($copm['hashtag'] ?? '#OrmawaIPB #IPBUniversity') ?>"
                           class="sm:col-span-2 px-3 py-1.5 border border-slate-300 rounded bg-white text-xs">
                </div>
            </div>
        </div>

        <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-200">
            <a href="index.php" class="px-4 py-2 text-sm font-medium text-slate-600 hover:text-slate-900">Batal</a>
            <button type="submit" class="px-5 py-2.5 bg-[#0f294a] hover:bg-sky-900 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<?php require_once '../layout/footer.php'; ?>
