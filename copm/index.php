<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

$page_title    = 'Daftar Pengajuan COPM';
$is_media      = !empty($_SESSION['is_media']);
$user_div_id   = $_SESSION['user_divisi_id'] ?? '';
$status_filter = $_GET['status'] ?? '';
$allowed_status = ['Masuk', 'Diproses', 'Review', 'Disetujui', 'Terjadwal', 'Tayang'];

$media_team = $pdo->query("
    SELECT id_anggota, nama_anggota, jabatan, email_anggota
    FROM ANGGOTA
    WHERE TRIM(id_divisi) = 'DIV02' OR jabatan ILIKE '%Media%'
    ORDER BY id_anggota ASC
")->fetchAll();

if ($is_media) {
    $count_rows = $pdo->query("SELECT status_copm, COUNT(*) AS jml FROM COPM GROUP BY status_copm")->fetchAll();
} else {
    $stmt_c = $pdo->prepare("SELECT status_copm, COUNT(*) AS jml FROM COPM WHERE TRIM(id_divisi) = :div GROUP BY status_copm");
    $stmt_c->execute([':div' => $user_div_id]);
    $count_rows = $stmt_c->fetchAll();
}

$counts = [];
$total_all = 0;
foreach ($count_rows as $cr) {
    $counts[$cr['status_copm']] = (int) $cr['jml'];
    $total_all += (int) $cr['jml'];
}

$conditions = [];
$params     = [];
if (!$is_media && $user_div_id !== '') {
    $conditions[]   = "TRIM(c.id_divisi) = :div";
    $params[':div'] = $user_div_id;
}
if (in_array($status_filter, $allowed_status, true)) {
    $conditions[]      = "c.status_copm = :status";
    $params[':status'] = $status_filter;
}
$where_sql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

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
    $where_sql
    ORDER BY c.tgl_masuk DESC, c.id_copm DESC
");
$stmt->execute($params);
$copm_list = $stmt->fetchAll();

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
    return "<span class=\"px-2.5 py-1 text-xs font-semibold rounded-full border $cls\">" . htmlspecialchars($status) . "</span>";
}

$auto_notify_id = trim($_GET['notify'] ?? '');
$export_url = 'export_excel.php' . ($status_filter !== '' ? '?status=' . urlencode($status_filter) : '');

require_once '../layout/header.php';
?>

<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Daftar Pengajuan COPM</h1>
        <p class="text-sm text-slate-600 mt-1">
            <?= $is_media
                ? 'Kelola seluruh permohonan publikasi media, tenggat materi, dan status produksi lintas divisi.'
                : 'Daftar permohonan publikasi dari ' . htmlspecialchars($_SESSION['user_divisi_nama'] ?? '') . '. Kirim notifikasi email ke Tim Media agar pengajuan segera diproses.' ?>
        </p>
    </div>
    <div class="flex items-center gap-2.5 shrink-0">
        <a href="<?= htmlspecialchars($export_url) ?>" class="inline-flex items-center px-4 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold rounded-lg shadow-sm transition whitespace-nowrap">
            Export Excel
        </a>
        <a href="create.php" class="inline-flex items-center px-4 py-2.5 bg-[#0f294a] hover:bg-sky-900 text-white text-sm font-semibold rounded-lg shadow-sm transition whitespace-nowrap">
            + Tambah Pengajuan COPM
        </a>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <?php
    $alerts = [
        'created'   => ['bg-emerald-50 border-emerald-300 text-emerald-800', 'Permohonan COPM baru berhasil disimpan! Silakan kirim notifikasi email ke Tim Media melalui kotak di bawah agar segera ditindaklanjuti.'],
        'updated'   => ['bg-sky-50 border-sky-300 text-sky-800', 'Perubahan data berhasil disimpan dan tercatat di riwayat audit sistem.'],
        'deleted'   => ['bg-amber-50 border-amber-300 text-amber-800', 'Data permohonan COPM berhasil dihapus.'],
        'forbidden' => ['bg-rose-50 border-rose-300 text-rose-800', 'Akses dibatasi: pengajuan yang sudah diproses Tim Media tidak dapat diubah atau dihapus sepihak oleh divisi pengaju.'],
    ];
    if (isset($alerts[$_GET['msg']])):
        [$cls, $text] = $alerts[$_GET['msg']];
    ?>
        <div class="mb-5 px-4 py-3 rounded-xl border text-sm font-medium <?= $cls ?>">
            <?= htmlspecialchars($text) ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<!-- Filter Status -->
<div class="mb-5 flex flex-wrap items-center gap-2">
    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 mr-1">Filter Status:</span>
    <a href="index.php" class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition <?= $status_filter === '' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' ?>">
        Semua (<?= $total_all ?>)
    </a>
    <?php foreach ($allowed_status as $st): ?>
        <?php $cnt = $counts[$st] ?? 0; ?>
        <a href="index.php?status=<?= urlencode($st) ?>" class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition <?= $status_filter === $st ? 'bg-sky-600 text-white border-sky-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' ?>">
            <?= htmlspecialchars($st) ?><?= $cnt > 0 ? " ($cnt)" : '' ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Tabel Daftar COPM -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table id="copmTable" class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500 select-none">
                    <th onclick="sortCopmTable(0)" class="py-3.5 px-4 font-semibold cursor-pointer hover:text-slate-900 transition whitespace-nowrap">
                        ID <span class="sort-ind text-slate-400 ml-0.5">⇵</span>
                    </th>
                    <th onclick="sortCopmTable(1)" class="py-3.5 px-4 font-semibold cursor-pointer hover:text-slate-900 transition whitespace-nowrap">
                        Judul & Event <span class="sort-ind text-slate-400 ml-0.5">⇵</span>
                    </th>
                    <th onclick="sortCopmTable(2)" class="py-3.5 px-4 font-semibold cursor-pointer hover:text-slate-900 transition whitespace-nowrap">
                        Divisi Pengaju <span class="sort-ind text-slate-400 ml-0.5">⇵</span>
                    </th>
                    <th onclick="sortCopmTable(3)" class="py-3.5 px-4 font-semibold cursor-pointer hover:text-slate-900 transition whitespace-nowrap">
                        Kebutuhan Konten <span class="sort-ind text-slate-400 ml-0.5">⇵</span>
                    </th>
                    <th onclick="sortCopmTable(4)" class="py-3.5 px-4 font-semibold cursor-pointer hover:text-slate-900 transition whitespace-nowrap">
                        Jadwal <span class="sort-ind text-slate-400 ml-0.5">⇵</span>
                    </th>
                    <th onclick="sortCopmTable(5)" class="py-3.5 px-4 font-semibold cursor-pointer hover:text-slate-900 transition whitespace-nowrap">
                        Status <span class="sort-ind text-slate-400 ml-0.5">⇵</span>
                    </th>
                    <th class="py-3.5 px-4"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php if (empty($copm_list)): ?>
                    <tr>
                        <td colspan="7" class="py-10 text-center text-slate-500">Tidak ada data COPM yang sesuai dengan filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($copm_list as $row): ?>
                        <?php
                        $cid = trim($row['id_copm']);
                        $specs_arr = [];
                        if ($row['ukuran_poster']) $specs_arr[] = "Poster ({$row['ukuran_poster']})";
                        if ($row['format_video']) $specs_arr[] = "Video ({$row['durasi_detik']}d {$row['format_video']})";
                        if ($row['jumlah_karakter']) $specs_arr[] = "Caption ({$row['jumlah_karakter']} kar)";
                        $specs_text = implode(', ', $specs_arr);

                        $can_edit = $is_media || ($row['status_copm'] === 'Masuk');
                        ?>
                        <tr class="hover:bg-slate-50/80 transition">
                            <td data-sort="<?= htmlspecialchars($cid) ?>" class="py-4 px-4 font-mono font-bold text-xs text-slate-800 align-top"><?= htmlspecialchars($cid) ?></td>
                            <td data-sort="<?= htmlspecialchars(strtolower($row['judul_copm'])) ?>" class="py-4 px-4 align-top max-w-xs">
                                <div class="font-semibold text-slate-900"><?= htmlspecialchars($row['judul_copm']) ?></div>
                                <div class="text-xs text-slate-500 mt-0.5">Event: <?= htmlspecialchars($row['nama_event'] ?? 'Non-Event / Umum') ?></div>
                            </td>
                            <td data-sort="<?= htmlspecialchars(strtolower($row['nama_divisi'])) ?>" class="py-4 px-4 align-top text-xs text-slate-700"><?= htmlspecialchars($row['nama_divisi']) ?></td>
                            <td data-sort="<?= htmlspecialchars(strtolower($specs_text)) ?>" class="py-4 px-4 align-top">
                                <div class="flex flex-col space-y-1">
                                    <?php if ($row['ukuran_poster']): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-indigo-50 text-indigo-700 border border-indigo-200 w-fit">
                                            Poster: <?= htmlspecialchars($row['ukuran_poster']) ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($row['format_video']): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-rose-50 text-rose-700 border border-rose-200 w-fit">
                                            Video: <?= (int) $row['durasi_detik'] ?>d (<?= htmlspecialchars($row['format_video']) ?>)
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($row['jumlah_karakter']): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-teal-50 text-teal-700 border border-teal-200 w-fit">
                                            Caption: <?= (int) $row['jumlah_karakter'] ?> kar
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td data-sort="<?= htmlspecialchars($row['tgl_posting_diminta']) ?>" class="py-4 px-4 align-top text-xs whitespace-nowrap">
                                <div class="text-slate-500">Kumpul Materi: <span class="font-mono text-slate-700"><?= htmlspecialchars($row['deadline_materi']) ?></span></div>
                                <div class="text-slate-500 mt-0.5">Target Tayang: <span class="font-mono font-semibold text-slate-900"><?= htmlspecialchars($row['tgl_posting_diminta']) ?></span></div>
                            </td>
                            <td data-sort="<?= htmlspecialchars(strtolower($row['status_copm'])) ?>" class="py-4 px-4 align-top whitespace-nowrap"><?= badgeStatus($row['status_copm']) ?></td>
                            <td class="py-4 px-4 align-top text-right whitespace-nowrap space-x-1.5">
                                <a href="detail.php?id=<?= urlencode($cid) ?>" class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200 transition">
                                    Detail
                                </a>
                                <button type="button"
                                        onclick='openEmailModal(<?= json_encode([
                                            "id"       => $cid,
                                            "judul"    => $row["judul_copm"],
                                            "divisi"   => $row["nama_divisi"],
                                            "event"    => $row["nama_event"] ?? "Non-Event / Umum",
                                            "deadline" => $row["deadline_materi"],
                                            "tayang"   => $row["tgl_posting_diminta"],
                                            "status"   => $row["status_copm"],
                                            "konten"   => $specs_text,
                                            "deskripsi"=> $row["deskripsi_kebutuhan"] ?? "-"
                                        ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                        class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 hover:bg-amber-100 border border-amber-200 transition">
                                    Email Media
                                </button>
                                <?php if ($can_edit): ?>
                                    <a href="edit.php?id=<?= urlencode($cid) ?>" class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-sky-50 text-sky-700 hover:bg-sky-100 border border-sky-200 transition">
                                        Edit
                                    </a>
                                    <form action="delete.php" method="POST" class="inline" onsubmit="return confirm('Hapus pengajuan <?= htmlspecialchars($cid) ?>?')">
                                        <input type="hidden" name="id_copm" value="<?= htmlspecialchars($cid) ?>">
                                        <button type="submit" class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 transition">
                                            Hapus
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Smart Email Notifikasi ke Tim Media -->
<div id="emailModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-xl w-full overflow-hidden">
        <div class="px-6 py-4 bg-[#0f294a] text-white flex items-center justify-between">
            <div>
                <h3 class="font-bold text-base">Kirim Notifikasi Email ke Tim Media</h3>
                <p class="text-xs text-slate-300">Kirim detail pengajuan langsung ke Gmail / email pengurus Tim Media agar segera ditindaklanjuti.</p>
            </div>
            <button type="button" onclick="closeEmailModal()" class="text-slate-300 hover:text-white text-lg font-bold px-2">×</button>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Penerima (Pengurus Tim Media Terdaftar)</label>
                <select id="emailRecipient" onchange="refreshEmailLinks()" class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                    <?php
                    $all_emails = array_filter(array_column($media_team, 'email_anggota'));
                    $all_emails_str = !empty($all_emails) ? implode(',', $all_emails) : 'media@ormawa-ipb.ac.id';
                    ?>
                    <option value="<?= htmlspecialchars($all_emails_str) ?>">
                        Semua Pengurus Tim Media (<?= count($media_team) ?> Anggota)
                    </option>
                    <?php foreach ($media_team as $mt): ?>
                        <option value="<?= htmlspecialchars($mt['email_anggota']) ?>">
                            <?= htmlspecialchars($mt['nama_anggota'] . ' — ' . $mt['jabatan'] . ' (' . $mt['email_anggota'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Subjek Email</label>
                <input type="text" id="emailSubject" oninput="refreshEmailLinks()"
                       class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm font-medium focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Isi Pesan Notifikasi</label>
                <textarea id="emailBody" rows="7" oninput="refreshEmailLinks()"
                          class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-xs font-mono leading-relaxed focus:outline-none focus:ring-2 focus:ring-sky-500"></textarea>
            </div>

            <div class="pt-2 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200">
                <button type="button" id="copyBtn" onclick="copyEmailText()"
                        class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 transition">
                    Salin Isi Pesan
                </button>
                <div class="flex flex-wrap items-center gap-2">
                    <a id="mailtoLink" href="#"
                       class="inline-flex items-center px-3.5 py-2 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 transition">
                        App Email Default
                    </a>
                    <a id="gmailLink" href="#" target="_blank" rel="noopener"
                       class="inline-flex items-center px-4 py-2 rounded-lg text-xs font-semibold bg-[#0f294a] hover:bg-sky-900 text-white shadow-sm transition">
                        Kirim via Gmail →
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let sortState = { col: -1, asc: true };

function sortCopmTable(colIdx) {
    const table = document.getElementById('copmTable');
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr')).filter(r => r.cells.length > 1);
    if (rows.length === 0) return;

    const asc = (sortState.col === colIdx) ? !sortState.asc : true;
    sortState = { col: colIdx, asc };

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

function openEmailModal(data) {
    const subject = `[COPM ${data.id}] ${data.judul} —${data.divisi}`;
    const body =
`Halo Tim Media & Publikasi,

Mohon bantuannya untuk memproses permohonan publikasi (COPM) berikut:

- ID Pengajuan    : ${data.id}
- Judul Konten    : ${data.judul}
- Divisi Pengaju  : ${data.divisi}
- Terkait Event   : ${data.event}
- Jenis Konten    : ${data.konten}
- Kumpul Materi   : ${data.deadline}
- Target Tayang   : ${data.tayang}
- Status Saat Ini : ${data.status}
- Catatan/Konsep  : ${data.deskripsi}

Terima kasih atas koordinasinya!`;

    document.getElementById('emailSubject').value = subject;
    document.getElementById('emailBody').value = body;
    refreshEmailLinks();
    document.getElementById('emailModal').classList.remove('hidden');
}

function closeEmailModal() {
    document.getElementById('emailModal').classList.add('hidden');
}

function refreshEmailLinks() {
    const to = document.getElementById('emailRecipient').value;
    const sub = encodeURIComponent(document.getElementById('emailSubject').value);
    const body = encodeURIComponent(document.getElementById('emailBody').value);
    document.getElementById('mailtoLink').href = `mailto:${to}?subject=${sub}&body=${body}`; document.getElementById('gmailLink').href = `https://mail.google.com/mail/?view=cm&fs=1&to=${encodeURIComponent(to)}&su=${sub}&body=${body}`;
}

function copyEmailText() {
    const sub = document.getElementById('emailSubject').value;
    const body = document.getElementById('emailBody').value;
    navigator.clipboard.writeText(`Subjek: ${sub}\n\n${body}`).then(() => {
        const btn = document.getElementById('copyBtn');
        btn.textContent = 'Tersalin ke Clipboard!';
        setTimeout(() => { btn.textContent = 'Salin Isi Pesan'; }, 2000);
    });
}
</script>

<?php if ($auto_notify_id !== ''): ?>
    <?php
    foreach ($copm_list as $item) {
        if (trim($item['id_copm']) === $auto_notify_id) {
            $sp = [];
            if ($item['ukuran_poster']) $sp[] = "Poster ({$item['ukuran_poster']})";
            if ($item['format_video']) $sp[] = "Video ({$item['durasi_detik']}d {$item['format_video']})";
            if ($item['jumlah_karakter']) $sp[] = "Caption ({$item['jumlah_karakter']} kar)";
            $auto_payload = json_encode([
                'id'        => trim($item['id_copm']),
                'judul'     => $item['judul_copm'],
                'divisi'    => $item['nama_divisi'],
                'event'     => $item['nama_event'] ?? 'Non-Event / Umum',
                'deadline'  => $item['deadline_materi'],
                'tayang'    => $item['tgl_posting_diminta'],
                'status'    => $item['status_copm'],
                'konten'    => implode(', ', $sp),
                'deskripsi' => $item['deskripsi_kebutuhan'] ?? '-',
            ], JSON_HEX_APOS | JSON_HEX_QUOT);
            echo "<script>window.addEventListener('DOMContentLoaded', () => openEmailModal({$auto_payload}));</script>";
            break;
        }
    }
    ?>
<?php endif; ?>

<?php require_once '../layout/footer.php'; ?>