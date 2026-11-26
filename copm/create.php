<?php
require_once '../config/db.php';
$page_title = 'Tambah Pengajuan COPM';

$divisi_list = $pdo->query("SELECT id_divisi, nama_divisi FROM DIVISI ORDER BY id_divisi")->fetchAll();
$event_list  = $pdo->query("SELECT id_event, nama_event FROM EVENT ORDER BY tgl_mulai DESC")->fetchAll();

$last_id = $pdo->query("SELECT id_copm FROM COPM ORDER BY id_copm DESC LIMIT 1")->fetchColumn();
$next_num = $last_id ? ((int) substr(trim($last_id), 1)) + 1 : 1;
$default_id = 'C' . str_pad($next_num, 3, '0', STR_PAD_LEFT);

$errors = [];
$today = date('Y-m-d');
$default_deadline = date('Y-m-d', strtotime('+2 days'));
$default_posting  = date('Y-m-d', strtotime('+4 days'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_copm             = strtoupper(trim($_POST['id_copm'] ?? ''));
    $judul_copm          = trim($_POST['judul_copm'] ?? '');
    $deskripsi_kebutuhan = trim($_POST['deskripsi_kebutuhan'] ?? '');
    $tgl_masuk           = $_POST['tgl_masuk'] ?? $today;
    $deadline_materi     = $_POST['deadline_materi'] ?? '';
    $tgl_posting_diminta = $_POST['tgl_posting_diminta'] ?? '';
    $id_divisi           = $_POST['id_divisi'] ?? '';
    $id_event            = ($_POST['id_event'] ?? '') !== '' ? $_POST['id_event'] : null;

    $use_poster  = isset($_POST['use_poster']);
    $use_video   = isset($_POST['use_video']);
    $use_caption = isset($_POST['use_caption']);

    if ($id_copm === '' or $judul_copm === '' or $id_divisi === '') {
        $errors[] = 'ID COPM, Judul Konten, dan Divisi Pengaju wajib diisi.';
    }
    if (strtotime($tgl_posting_diminta) < strtotime($tgl_masuk . ' +3 days')) {
        $errors[] = 'Aturan H-3 (chk_copm_tgl_posting): Tanggal posting diminta minimal 3 hari setelah tanggal masuk.';
    }
    if (strtotime($deadline_materi) >= strtotime($tgl_posting_diminta)) {
        $errors[] = 'Aturan Timeline (chk_copm_deadline): Deadline materi harus lebih awal dari tanggal posting diminta.';
    }
    if (!$use_poster and !$use_video and !$use_caption) {
        $errors[] = 'Pilih minimal satu jenis konten subtype (Poster, Video, atau Caption).';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO COPM (id_copm, judul_copm, deskripsi_kebutuhan, tgl_masuk, tgl_posting_diminta, deadline_materi, status_copm, id_divisi, id_event)
                VALUES (:id, :judul, :desk, :masuk, :posting, :deadline, 'Masuk', :divisi, :event)
            ");
            $stmt->execute([
                ':id'       => $id_copm,
                ':judul'    => $judul_copm,
                ':desk'     => $deskripsi_kebutuhan,
                ':masuk'    => $tgl_masuk,
                ':posting'  => $tgl_posting_diminta,
                ':deadline' => $deadline_materi,
                ':divisi'   => $id_divisi,
                ':event'    => $id_event,
            ]);

            if ($use_poster) {
                $stmtP = $pdo->prepare("INSERT INTO COPM_POSTER (id_copm, ukuran_poster, warna_dominan) VALUES (:id, :ukuran, :warna)");
                $stmtP->execute([
                    ':id'     => $id_copm,
                    ':ukuran' => trim($_POST['ukuran_poster'] ?? '1080x1350 px (4:5 Feed)'),
                    ':warna'  => trim($_POST['warna_dominan'] ?? 'Biru IPB & Putih'),
                ]);
            }

            if ($use_video) {
                $stmtV = $pdo->prepare("INSERT INTO COPM_VIDEO (id_copm, durasi_detik, format_video) VALUES (:id, :durasi, :format)");
                $stmtV->execute([
                    ':id'     => $id_copm,
                    ':durasi' => max(1, (int) ($_POST['durasi_detik'] ?? 30)),
                    ':format' => $_POST['format_video'] ?? 'REELS',
                ]);
            }

            if ($use_caption) {
                $stmtC = $pdo->prepare("INSERT INTO COPM_CAPTION (id_copm, jumlah_karakter, hashtag) VALUES (:id, :kar, :tag)");
                $stmtC->execute([
                    ':id'  => $id_copm,
                    ':kar' => max(1, (int) ($_POST['jumlah_karakter'] ?? 500)),
                    ':tag' => trim($_POST['hashtag'] ?? '#OrmawaIPB #IPBUniversity'),
                ]);
            }

            $pdo->commit();
            header('Location: index.php?msg=created');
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
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight mt-2">Ajukan Permohonan Publikasi (COPM)</h1>
        <p class="text-sm text-slate-600 mt-1">Mengisi tabel induk <code class="text-sky-700">COPM</code> sekaligus spesialisasi subtype overlapping.</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="mb-6 p-4 rounded-lg bg-rose-50 border border-rose-300 text-rose-800 text-sm space-y-1">
            <p class="font-bold">Pengajuan gagal disimpan:</p>
            <ul class="list-disc list-inside">
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">ID COPM *</label>
                <input type="text" name="id_copm" maxlength="10" required
                       value="<?= htmlspecialchars($_POST['id_copm'] ?? $default_id) ?>"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Judul Publikasi Konten *</label>
                <input type="text" name="judul_copm" maxlength="200" required placeholder="Contoh: Poster Open Recruitment Staf Magang"
                       value="<?= htmlspecialchars($_POST['judul_copm'] ?? '') ?>"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Divisi Pengaju *</label>
                <select name="id_divisi" required class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                    <option value="">-- Pilih Divisi --</option>
                    <?php foreach ($divisi_list as $d): ?>
                        <?php $did = trim($d['id_divisi']); ?>
                        <option value="<?= htmlspecialchars($did) ?>" <?= (($_POST['id_divisi'] ?? '') === $did) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($did . ' - ' . $d['nama_divisi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Terkait Event (Opsional)</label>
                <select name="id_event" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                    <option value="">-- Non-Event / Umum --</option>
                    <?php foreach ($event_list as $e): ?>
                        <?php $eid = trim($e['id_event']); ?>
                        <option value="<?= htmlspecialchars($eid) ?>" <?= (($_POST['id_event'] ?? '') === $eid) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($eid . ' - ' . $e['nama_event']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Deskripsi Kebutuhan Konten</label>
            <textarea name="deskripsi_kebutuhan" rows="2" placeholder="Jelaskan konsep desain, poin informasi utama, atau referensi visual..."
                      class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm"><?= htmlspecialchars($_POST['deskripsi_kebutuhan'] ?? '') ?></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-slate-100">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Tanggal Masuk *</label>
                <input type="date" name="tgl_masuk" required value="<?= htmlspecialchars($_POST['tgl_masuk'] ?? $today) ?>"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Deadline Materi *</label>
                <input type="date" name="deadline_materi" required value="<?= htmlspecialchars($_POST['deadline_materi'] ?? $default_deadline) ?>"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                <span class="text-[11px] text-slate-500">Harus sebelum tgl tayang</span>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Tgl Posting Diminta *</label>
                <input type="date" name="tgl_posting_diminta" required value="<?= htmlspecialchars($_POST['tgl_posting_diminta'] ?? $default_posting) ?>"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                <span class="text-[11px] text-slate-500">Minimal H+3 dari tgl masuk</span>
            </div>
        </div>

        <div class="pt-3 border-t border-slate-200 space-y-3">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-700">Jenis Luaran Konten (Subtype Overlapping ISA)</p>

            <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/60">
                <label class="inline-flex items-center space-x-2 font-semibold text-sm text-indigo-900 cursor-pointer">
                    <input type="checkbox" name="use_poster" value="1" <?= (!isset($_POST['judul_copm']) or isset($_POST['use_poster'])) ? 'checked' : '' ?>>
                    <span>COPM_POSTER (Desain Grafis / Feed / Story)</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-2.5 pl-6">
                    <input type="text" name="ukuran_poster" placeholder="Ukuran"
                           value="<?= htmlspecialchars($_POST['ukuran_poster'] ?? '1080x1350 px (4:5 Feed)') ?>"
                           class="px-3 py-1.5 border border-slate-300 rounded bg-white text-xs">
                    <input type="text" name="warna_dominan" placeholder="Palet Warna Dominan"
                           value="<?= htmlspecialchars($_POST['warna_dominan'] ?? 'Biru IPB & Putih') ?>"
                           class="px-3 py-1.5 border border-slate-300 rounded bg-white text-xs">
                </div>
            </div>

            <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/60">
                <label class="inline-flex items-center space-x-2 font-semibold text-sm text-rose-900 cursor-pointer">
                    <input type="checkbox" name="use_video" value="1" <?= isset($_POST['use_video']) ? 'checked' : '' ?>>
                    <span>COPM_VIDEO (Reels / Short / Teaser)</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-2.5 pl-6">
                    <input type="number" name="durasi_detik" min="1" placeholder="Durasi (detik)"
                           value="<?= htmlspecialchars($_POST['durasi_detik'] ?? '30') ?>"
                           class="px-3 py-1.5 border border-slate-300 rounded bg-white text-xs">
                    <select name="format_video" class="px-3 py-1.5 border border-slate-300 rounded bg-white text-xs">
                        <?php foreach (['REELS', 'MP4', 'SHORT', 'MOV', 'WEBM'] as $fmt): ?>
                            <option value="<?= $fmt ?>" <?= (($_POST['format_video'] ?? 'REELS') === $fmt) ? 'selected' : '' ?>><?= $fmt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/60">
                <label class="inline-flex items-center space-x-2 font-semibold text-sm text-teal-900 cursor-pointer">
                    <input type="checkbox" name="use_caption" value="1" <?= (!isset($_POST['judul_copm']) or isset($_POST['use_caption'])) ? 'checked' : '' ?>>
                    <span>COPM_CAPTION (Teks Publikasi & Hashtag)</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-2.5 pl-6">
                    <input type="number" name="jumlah_karakter" min="1" placeholder="Target karakter"
                           value="<?= htmlspecialchars($_POST['jumlah_karakter'] ?? '500') ?>"
                           class="px-3 py-1.5 border border-slate-300 rounded bg-white text-xs">
                    <input type="text" name="hashtag" placeholder="#Hashtag"
                           value="<?= htmlspecialchars($_POST['hashtag'] ?? '#OrmawaIPB #IPBUniversity') ?>"
                           class="sm:col-span-2 px-3 py-1.5 border border-slate-300 rounded bg-white text-xs">
                </div>
            </div>
        </div>

        <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-200">
            <a href="index.php" class="px-4 py-2 text-sm font-medium text-slate-600 hover:text-slate-900">Batal</a>
            <button type="submit" class="px-5 py-2.5 bg-[#0f294a] hover:bg-sky-900 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                Simpan Pengajuan
            </button>
        </div>
    </form>
</div>

<?php require_once '../layout/footer.php'; ?>
