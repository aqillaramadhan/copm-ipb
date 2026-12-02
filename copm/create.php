<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

$page_title  = 'Ajukan Permohonan Publikasi';
$is_media    = !empty($_SESSION['is_media']);
$user_div_id = $_SESSION['user_divisi_id'] ?? '';

$divisi_list = $pdo->query("SELECT id_divisi, nama_divisi FROM DIVISI ORDER BY id_divisi ASC")->fetchAll();
$event_list  = $pdo->query("SELECT id_event, nama_event FROM EVENT ORDER BY tgl_mulai DESC")->fetchAll();

$last_id = $pdo->query("SELECT id_copm FROM COPM ORDER BY id_copm DESC LIMIT 1")->fetchColumn();
$next_num = $last_id ? ((int) preg_replace('/\D/', '', $last_id)) + 1 : 1;
$suggested_id = 'C' . str_pad((string) $next_num, 3, '0', STR_PAD_LEFT);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_copm             = strtoupper(trim($_POST['id_copm'] ?? ''));
    $judul_copm          = trim($_POST['judul_copm'] ?? '');
    $id_divisi           = (!$is_media && $user_div_id !== '') ? $user_div_id : trim($_POST['id_divisi'] ?? '');
    $id_event            = trim($_POST['id_event'] ?? '') !== '' ? trim($_POST['id_event']) : null;
    $deskripsi_kebutuhan = trim($_POST['deskripsi_kebutuhan'] ?? '');
    $tgl_masuk           = $_POST['tgl_masuk'] ?? date('Y-m-d');
    $deadline_materi     = $_POST['deadline_materi'] ?? '';
    $tgl_posting_diminta = $_POST['tgl_posting_diminta'] ?? '';

    $is_poster  = isset($_POST['is_poster']);
    $is_video   = isset($_POST['is_video']);
    $is_caption = isset($_POST['is_caption']);

    if ($id_copm === '' || $judul_copm === '' || $id_divisi === '') {
        $errors[] = 'ID pengajuan, judul publikasi, dan divisi pengaju wajib diisi.';
    }
    if (strlen($id_copm) > 10) {
        $errors[] = 'ID COPM maksimal 10 karakter (contoh: ' . $suggested_id . ').';
    }
    if (strtotime($tgl_posting_diminta) < strtotime($tgl_masuk . ' +3 days')) {
        $errors[] = 'Tanggal posting diminta harus minimal H+3 dari tanggal masuk pengajuan.';
    }
    if (strtotime($deadline_materi) >= strtotime($tgl_posting_diminta)) {
        $errors[] = 'Batas kumpul bahan harus lebih awal dari tanggal posting yang diminta.';
    }
    if (!$is_poster && !$is_video && !$is_caption) {
        $errors[] = 'Pilih minimal satu jenis konten yang dibutuhkan (Poster, Video, atau Caption).';
    }

    if (empty($errors)) {
        $cek_id = $pdo->prepare("SELECT 1 FROM COPM WHERE TRIM(id_copm) = :id");
        $cek_id->execute([':id' => $id_copm]);
        if ($cek_id->fetchColumn()) {
            $errors[] = "ID pengajuan \"{$id_copm}\" sudah digunakan. Silakan gunakan ID lain (misalnya {$suggested_id}).";
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO COPM (id_copm, judul_copm, deskripsi_kebutuhan, tgl_masuk, tgl_posting_diminta, deadline_materi, status_copm, id_divisi, id_event)
                VALUES (:id_copm, :judul, :deskripsi, :tgl_masuk, :tgl_posting, :deadline, 'Masuk', :id_divisi, :id_event)
            ");
            $stmt->execute([
                ':id_copm'     => $id_copm,
                ':judul'       => $judul_copm,
                ':deskripsi'   => $deskripsi_kebutuhan,
                ':tgl_masuk'   => $tgl_masuk,
                ':tgl_posting' => $tgl_posting_diminta,
                ':deadline'    => $deadline_materi,
                ':id_divisi'   => $id_divisi,
                ':id_event'    => $id_event,
            ]);

            if ($is_poster) {
                $pdo->prepare("INSERT INTO COPM_POSTER (id_copm, ukuran_poster, warna_dominan) VALUES (:id, :ukuran, :warna)")
                    ->execute([
                        ':id'     => $id_copm,
                        ':ukuran' => trim($_POST['ukuran_poster'] ?? '1080x1350 px (4:5 Feed)'),
                        ':warna'  => trim($_POST['warna_dominan'] ?? 'Biru IPB & Putih'),
                    ]);
            }

            if ($is_video) {
                $pdo->prepare("INSERT INTO COPM_VIDEO (id_copm, durasi_detik, format_video) VALUES (:id, :durasi, :format)")
                    ->execute([
                        ':id'     => $id_copm,
                        ':durasi' => max(1, (int) ($_POST['durasi_detik'] ?? 30)),
                        ':format' => $_POST['format_video'] ?? 'REELS',
                    ]);
            }

            if ($is_caption) {
                $pdo->prepare("INSERT INTO COPM_CAPTION (id_copm, jumlah_karakter, hashtag) VALUES (:id, :kar, :tag)")
                    ->execute([
                        ':id'  => $id_copm,
                        ':kar' => max(1, (int) ($_POST['jumlah_karakter'] ?? 500)),
                        ':tag' => trim($_POST['hashtag'] ?? '#OrmawaIPB #IPBUniversity'),
                    ]);
            }

            $pdo->commit();
            header('Location: index.php?msg=created¬ify=' . urlencode($id_copm));
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $sqlState = $e->getCode();
            if ($sqlState === '23505') {
                $errors[] = "ID pengajuan \"{$id_copm}\" sudah terdaftar di sistem. Silakan gunakan ID lain (misalnya {$suggested_id}).";
            } elseif ($sqlState === '23514') {
                $errors[] = 'Data melanggar aturan validasi sistem (pastikan tanggal tayang minimal H+3, tenggat bahan sebelum tanggal tayang, dan durasi/karakter bernilai positif).';
            } elseif ($sqlState === '22001') {
                $errors[] = 'Teks yang dimasukkan terlalu panjang dan melebihi batas karakter kolom.';
            } elseif ($sqlState === '23503') {
                $errors[] = 'Referensi divisi atau event yang dipilih tidak valid.';
            } else {
                $errors[] = 'Terjadi kendala saat menyimpan pengajuan. Silakan periksa kembali isian formulir.';
            }
        }
    }
}

require_once '../layout/header.php';
?>

<div class="max-w-3xl mx-auto">
    <div class="mb-6">
        <a href="index.php" class="text-xs font-semibold text-sky-700 hover:underline">← Kembali ke Daftar COPM</a>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight mt-2">Ajukan Permohonan Publikasi</h1>
        <p class="text-sm text-slate-600 mt-1">Lengkapi detail permohonan publikasi media beserta format konten yang dibutuhkan oleh divisi.</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 text-sm space-y-1">
            <?php foreach ($errors as $err): ?>
                <div>• <?= htmlspecialchars($err) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">ID COPM *</label>
                <input type="text" name="id_copm" required maxlength="10"
                       value="<?= htmlspecialchars($_POST['id_copm'] ?? $suggested_id) ?>"
                       class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm font-mono focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Judul Publikasi Konten *</label>
                <input type="text" name="judul_copm" required placeholder="Contoh: Poster Open Recruitment Staf Magang"
                       value="<?= htmlspecialchars($_POST['judul_copm'] ?? '') ?>"
                       class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Divisi Pengaju *</label>
                <?php if (!$is_media && $user_div_id !== ''): ?>
                    <input type="text" disabled value="<?= htmlspecialchars($user_div_id . ' - ' . ($_SESSION['user_divisi_nama'] ?? '')) ?>"
                           class="w-full px-3.5 py-2 border border-slate-200 bg-slate-100 text-slate-700 font-medium rounded-lg text-sm">
                <?php else: ?>
                    <select name="id_divisi" required class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                        <option value="">-- Pilih Divisi --</option>
                        <?php foreach ($divisi_list as $d): ?>
                            <option value="<?= htmlspecialchars(trim($d['id_divisi'])) ?>" <?= (($_POST['id_divisi'] ?? '') === trim($d['id_divisi'])) ? 'selected' : '' ?>>
                                <?= htmlspecialchars(trim($d['id_divisi']) . ' - ' . $d['nama_divisi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Terkait Event (Opsional)</label>
                <select name="id_event" class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                    <option value="">-- Non-Event / Umum --</option>
                    <?php foreach ($event_list as $ev): ?>
                        <option value="<?= htmlspecialchars(trim($ev['id_event'])) ?>" <?= (($_POST['id_event'] ?? '') === trim($ev['id_event'])) ? 'selected' : '' ?>>
                            <?= htmlspecialchars(trim($ev['id_event']) . ' - ' . $ev['nama_event']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Deskripsi Kebutuhan Konten</label>
            <textarea name="deskripsi_kebutuhan" rows="3" placeholder="Jelaskan konsep desain, poin informasi utama, atau referensi visual..."
                      class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"><?= htmlspecialchars($_POST['deskripsi_kebutuhan'] ?? '') ?></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Tanggal Masuk *</label>
                <input type="date" name="tgl_masuk" required value="<?= htmlspecialchars($_POST['tgl_masuk'] ?? date('Y-m-d')) ?>"
                       class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Batas Kumpul Bahan *</label>
                <input type="date" name="deadline_materi" required value="<?= htmlspecialchars($_POST['deadline_materi'] ?? date('Y-m-d', strtotime('+2 days'))) ?>"
                       class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
                <p class="text-[11px] text-slate-500 mt-1">Maksimal sebelum tanggal tayang</p>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Tgl Posting Diminta *</label>
                <input type="date" name="tgl_posting_diminta" required value="<?= htmlspecialchars($_POST['tgl_posting_diminta'] ?? date('Y-m-d', strtotime('+4 days'))) ?>"
                       class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
                <p class="text-[11px] text-slate-500 mt-1">Minimal H+3 dari tanggal masuk</p>
            </div>
        </div>

        <div class="pt-2 border-t border-slate-200">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-3">Jenis Konten yang Dibutuhkan</p>
            <div class="space-y-4">
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60">
                    <label class="inline-flex items-center space-x-2.5 cursor-pointer">
                        <input type="checkbox" name="is_poster" class="w-4 h-4 text-sky-600 rounded" <?= isset($_POST['is_poster']) || $_SERVER['REQUEST_METHOD'] !== 'POST' ? 'checked' : '' ?>>
                        <span class="font-semibold text-sm text-indigo-900">Poster (Desain Grafis / Feed / Story)</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Ukuran & Rasio Poster</label>
                            <input type="text" name="ukuran_poster" placeholder="Contoh: 1080x1350 px (4:5 Feed)"
                                   value="<?= htmlspecialchars($_POST['ukuran_poster'] ?? '1080x1350 px (4:5 Feed)') ?>"
                                   class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Palet / Warna Dominan</label>
                            <input type="text" name="warna_dominan" placeholder="Contoh: Biru IPB & Putih"
                                   value="<?= htmlspecialchars($_POST['warna_dominan'] ?? 'Biru IPB & Putih') ?>"
                                   class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                        </div>
                    </div>
                </div>

                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60">
                    <label class="inline-flex items-center space-x-2.5 cursor-pointer">
                        <input type="checkbox" name="is_video" class="w-4 h-4 text-sky-600 rounded" <?= isset($_POST['is_video']) ? 'checked' : '' ?>>
                        <span class="font-semibold text-sm text-rose-900">Video (Reels / Short / Teaser)</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Target Durasi Video (Detik)</label>
                            <div class="relative">
                                <input type="number" name="durasi_detik" min="1" placeholder="Contoh: 30"
                                       value="<?= htmlspecialchars($_POST['durasi_detik'] ?? '30') ?>"
                                       class="w-full pl-3 pr-14 py-1.5 border border-slate-300 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                                <span class="absolute inset-y-0 right-3 flex items-center text-[11px] font-medium text-slate-400 pointer-events-none">detik</span>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Format Publikasi Video</label>
                            <select name="format_video" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                                <?php foreach (['REELS', 'MP4', 'SHORT', 'MOV', 'AVI', 'WEBM'] as $fmt): ?>
                                    <option value="<?= $fmt ?>" <?= (($_POST['format_video'] ?? 'REELS') === $fmt) ? 'selected' : '' ?>><?= $fmt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60">
                    <label class="inline-flex items-center space-x-2.5 cursor-pointer">
                        <input type="checkbox" name="is_caption" class="w-4 h-4 text-sky-600 rounded" <?= isset($_POST['is_caption']) || $_SERVER['REQUEST_METHOD'] !== 'POST' ? 'checked' : '' ?>>
                        <span class="font-semibold text-sm text-teal-900">Caption (Teks Publikasi & Hashtag)</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Estimasi Panjang Teks (Karakter)</label>
                            <div class="relative">
                                <input type="number" name="jumlah_karakter" min="1" placeholder="Contoh: 500"
                                       value="<?= htmlspecialchars($_POST['jumlah_karakter'] ?? '500') ?>"
                                       class="w-full pl-3 pr-16 py-1.5 border border-slate-300 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                                <span class="absolute inset-y-0 right-3 flex items-center text-[11px] font-medium text-slate-400 pointer-events-none">karakter</span>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Hashtag Wajib</label>
                            <input type="text" name="hashtag" placeholder="Contoh: #OrmawaIPB #IPBUniversity"
                                   value="<?= htmlspecialchars($_POST['hashtag'] ?? '#OrmawaIPB #IPBUniversity') ?>"
                                   class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-200 flex items-center justify-end space-x-3">
            <a href="index.php" class="px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 rounded-lg transition">Batal</a>
            <button type="submit" class="px-5 py-2.5 bg-[#0f294a] hover:bg-sky-900 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                Simpan Pengajuan
            </button>
        </div>
    </form>
</div>

<?php require_once '../layout/footer.php'; ?>