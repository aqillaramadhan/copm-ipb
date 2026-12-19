<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

$is_media    = !empty($_SESSION['is_media']);
$user_div_id = $_SESSION['user_divisi_id'] ?? '';
$status_filter = $_GET['status'] ?? '';
$allowed_status = ['Masuk', 'Diproses', 'Review', 'Disetujui', 'Terjadwal', 'Tayang'];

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
    SELECT c.id_copm, c.judul_copm, d.nama_divisi, e.nama_event,
           c.tgl_masuk, c.deadline_materi, c.tgl_posting_diminta, c.status_copm,
           c.deskripsi_kebutuhan,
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
    ORDER BY c.tgl_posting_diminta ASC, c.id_copm ASC
");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$excel_rows = [[
    'ID COPM',
    'Judul Publikasi',
    'Divisi Pengaju',
    'Nama Event',
    'Tanggal Masuk',
    'Tenggat Kumpul Materi',
    'Target Tanggal Tayang',
    'Status Produksi',
    'Jenis Konten & Spesifikasi',
    'Deskripsi Kebutuhan'
]];

foreach ($rows as $r) {
    $specs = [];
    if (!empty($r['ukuran_poster'])) {
        $specs[] = "Poster ({$r['ukuran_poster']}, {$r['warna_dominan']})";
    }
    if (!empty($r['format_video'])) {
        $specs[] = "Video ({$r['durasi_detik']}d, {$r['format_video']})";
    }
    if (!empty($r['jumlah_karakter'])) {
        $specs[] = "Caption ({$r['jumlah_karakter']} kar, {$r['hashtag']})";
    }

    $excel_rows[] = [
        trim($r['id_copm']),
        $r['judul_copm'],
        $r['nama_divisi'],
        $r['nama_event'] ?? 'Non-Event / Umum',
        $r['tgl_masuk'],
        $r['deadline_materi'],
        $r['tgl_posting_diminta'],
        $r['status_copm'],
        implode(' | ', $specs),
        $r['deskripsi_kebutuhan'] ?? '-'
    ];
}

function xmlEscape($str) {
    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $str);
    return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function colLetter($index) {
    $letter = '';
    while ($index >= 0) {
        $letter = chr($index % 26 + 65) . $letter;
        $index = intdiv($index, 26) - 1;
    }
    return $letter;
}

$sheet_data_xml = '';
foreach ($excel_rows as $r_idx => $cols) {
    $row_num = $r_idx + 1;
    $style   = ($r_idx === 0) ? '1' : '0';
    $ht      = ($r_idx === 0) ? ' ht="24" customHeight="1"' : '';
    $sheet_data_xml .= "<row r=\"{$row_num}\"{$ht}>";
    foreach ($cols as $c_idx => $val) {
        $ref = colLetter($c_idx) . $row_num;
        $sheet_data_xml .= "<c r=\"{$ref}\" t=\"inlineStr\" s=\"{$style}\"><is><t>" . xmlEscape($val) . "</t></is></c>";
    }
    $sheet_data_xml .= "</row>\n";
}

$last_row = count($excel_rows);
$worksheet_xml = <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <cols>
    <col min="1" max="1" width="12" customWidth="1"/>
    <col min="2" max="2" width="38" customWidth="1"/>
    <col min="3" max="3" width="28" customWidth="1"/>
    <col min="4" max="4" width="30" customWidth="1"/>
    <col min="5" max="7" width="16" customWidth="1"/>
    <col min="8" max="8" width="15" customWidth="1"/>
    <col min="9" max="9" width="42" customWidth="1"/>
    <col min="10" max="10" width="45" customWidth="1"/>
  </cols>
  <sheetData>
    {$sheet_data_xml}
  </sheetData>
  <autoFilter ref="A1:J{$last_row}"/>
</worksheet>
XML;

$content_types_xml = <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>
XML;

$rels_xml = <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;

$workbook_xml = <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Daftar COPM IPB" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>
XML;

$workbook_rels_xml = <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;

$styles_xml = <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="2">
    <font><sz val="10"/><name val="Calibri"/></font>
    <font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
  </fonts>
  <fills count="3">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF0F294A"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/></border>
    <border>
      <left style="thin"><color rgb="FFD1D5DB"/></left>
      <right style="thin"><color rgb="FFD1D5DB"/></right>
      <top style="thin"><color rgb="FFD1D5DB"/></top>
      <bottom style="thin"><color rgb="FFD1D5DB"/></bottom>
    </border>
  </borders>
  <cellXfs count="2">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>
  </cellXfs>
</styleSheet>
XML;

$filename = 'Data_COPM_IPB_' . date('Y-m-d') . '.xlsx';

if (class_exists('ZipArchive')) {
    $tmp = tempnam(sys_get_temp_dir(), 'xlsx_');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', $content_types_xml);
    $zip->addFromString('_rels/.rels', $rels_xml);
    $zip->addFromString('xl/workbook.xml', $workbook_xml);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbook_rels_xml);
    $zip->addFromString('xl/styles.xml', $styles_xml);
    $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet_xml);
    $zip->close();

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    unlink($tmp);
    exit;
}

// Fallback SpreadsheetML jika ekstensi zip belum aktif di php.ini
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="Data_COPM_IPB_' . date('Y-m-d') . '.xls"');
echo "<table border='1'>";
foreach ($excel_rows as $idx => $cols) {
    echo "<tr>";
    $tag = ($idx === 0) ? 'th' : 'td';
    foreach ($cols as $c) {
        echo "<{$tag}>" . htmlspecialchars((string) $c) . "</{$tag}>";
    }
    echo "</tr>";
}
echo "</table>";
exit;