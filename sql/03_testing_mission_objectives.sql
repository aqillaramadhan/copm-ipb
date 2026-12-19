-- ============================================================================
-- TUGAS PROYEK FASE 3: PENGUJIAN MISSION OBJECTIVES & TRANSACTION REQUIREMENTS
-- Sistem Basis Data Coordinate Posting Media (COPM) Organisasi Mahasiswa IPB
-- DBMS Target   : PostgreSQL 15+
-- Kelompok      : Kelompok 7 / Praktikum Paralel 8 Basis Data
-- ============================================================================

-- ============================================================================
-- KELOMPOK 1: TO MAINTAIN (ENTER, UPDATE, DELETE - CRUD & TRIGGER AUDIT TEST)
-- ============================================================================

-- 1A. DATA ENTRY (TE-03 & TE-04): Pengajuan COPM baru & Penugasan PIC Utama
INSERT INTO COPM (id_copm, judul_copm, deskripsi_kebutuhan, tgl_masuk, tgl_posting_diminta, deadline_materi, status_copm, id_divisi, id_event)
VALUES ('C009', 'Publikasi Open Recruitment Staf Magang Riset', 'Poster feed rekrutmen magang dan caption syarat pendaftaran.', '2026-11-12', '2026-11-18', '2026-11-15', 'Masuk', 'DIV05', NULL);

INSERT INTO COPM_POSTER (id_copm, ukuran_poster, warna_dominan)
VALUES ('C009', '1080x1350 px (4:5 Feed)', 'Biru IPB & Sian');

INSERT INTO COPM_CAPTION (id_copm, jumlah_karakter, hashtag)
VALUES ('C009', 495, '#OprecMagangRistek #OrmawaIPB #IPBUniversity');

INSERT INTO PENUGASAN (id_copm, id_anggota, tgl_penugasan, is_pic_utama, tgl_akhir_penugasan)
VALUES ('C009', 'A005', '2026-11-12', TRUE, NULL);

-- 1B. DATA UPDATE (TU-01): Perubahan status COPM yang memicu Trigger trg_copm_status_log
-- Pengujian langsung di DBeaver tanpa SET app.current_user_id (menggunakan fallback 'A001')
UPDATE COPM
SET status_copm = 'Diproses'
WHERE id_copm = 'C009';

-- Verifikasi bahwa Trigger otomatis mencatat transisi status ke tabel STATUS_LOG
SELECT id_copm, id_log, status_lama, status_baru, tgl_perubahan, catatan_perubahan, id_anggota
FROM STATUS_LOG
WHERE id_copm = 'C009'
ORDER BY id_log DESC;

-- 1C. DATA DELETE (TD-01): Penghapusan COPM dibatalkan dengan ON DELETE CASCADE
-- Menghapus C009 otomatis menghapus entri di COPM_POSTER, COPM_CAPTION, PENUGASAN, dan STATUS_LOG
DELETE FROM COPM WHERE id_copm = 'C009';

-- Verifikasi tidak ada orphan record tersisa setelah CASCADE DELETE
SELECT COUNT(*) AS sisa_log_c009 FROM STATUS_LOG WHERE id_copm = 'C009';


-- ============================================================================
-- KELOMPOK 2: TO PERFORM SEARCHES ON (PENCARIAN MULTI-KRITERIA)
-- ============================================================================

-- 2A. Pencarian Personel Divisi Media dan Publikasi beserta Hierarki Supervisor (Self-Join)
SELECT a.id_anggota,
       a.nama_anggota,
       a.jabatan,
       d.nama_divisi,
       COALESCE(s.nama_anggota, 'Top-Level Koordinator') AS nama_supervisor
FROM ANGGOTA a
JOIN DIVISI d ON a.id_divisi = d.id_divisi
LEFT JOIN ANGGOTA s ON a.id_supervisor = s.id_anggota
WHERE d.id_divisi = 'DIV02'
ORDER BY a.id_anggota;

-- 2B. Pencarian COPM beserta Kombinasi Subtype Overlapping (Poster / Video / Caption)
SELECT c.id_copm,
       c.judul_copm,
       d.nama_divisi AS divisi_peminta,
       c.status_copm,
       c.tgl_posting_diminta,
       CASE WHEN p.id_copm IS NOT NULL THEN 'Ya' ELSE 'Tidak' END AS perlu_poster,
       CASE WHEN v.id_copm IS NOT NULL THEN 'Ya' ELSE 'Tidak' END AS perlu_video,
       CASE WHEN cap.id_copm IS NOT NULL THEN 'Ya' ELSE 'Tidak' END AS perlu_caption
FROM COPM c
JOIN DIVISI d ON c.id_divisi = d.id_divisi
LEFT JOIN COPM_POSTER p ON c.id_copm = p.id_copm
LEFT JOIN COPM_VIDEO v ON c.id_copm = v.id_copm
LEFT JOIN COPM_CAPTION cap ON c.id_copm = cap.id_copm
ORDER BY c.id_copm;

-- 2C. Pencarian Metadata File Hasil berdasarkan Tipe Berkas dan Status Tayang
SELECT f.id_file,
       c.id_copm,
       c.judul_copm,
       f.nama_file,
       f.tipe_file,
       ROUND(f.ukuran_file / 1048576.0, 2) AS ukuran_mb,
       f.link_file
FROM FILE_HASIL f
JOIN COPM c ON f.id_copm = c.id_copm
WHERE f.tipe_file IN ('poster', 'video')
ORDER BY f.tgl_unggah DESC;


-- ============================================================================
-- KELOMPOK 3: TO TRACK THE STATUS OF (TQ-02, TQ-03, TQ-04)
-- ============================================================================

-- TQ-02: Pelacakan Penugasan Aktif (Diproses / Review) per Anggota & Validasi Maks 5 COPM (C12)
SELECT a.id_anggota,
       a.nama_anggota,
       a.jabatan,
       COUNT(c.id_copm) AS jumlah_copm_aktif,
       (5 - COUNT(c.id_copm)) AS sisa_kapasitas_maks,
       CASE
           WHEN COUNT(c.id_copm) >= 5 THEN 'PENUH (Batas Maksimal C12)'
           ELSE 'TERSEDIA'
       END AS status_kapasitas
FROM ANGGOTA a
LEFT JOIN PENUGASAN p ON a.id_anggota = p.id_anggota
LEFT JOIN COPM c ON p.id_copm = c.id_copm AND c.status_copm IN ('Diproses', 'Review')
WHERE a.id_divisi = 'DIV02'
GROUP BY a.id_anggota, a.nama_anggota, a.jabatan
ORDER BY jumlah_copm_aktif DESC, a.id_anggota;

-- TQ-03: Pelacakan Riwayat Putaran Revisi per COPM (Validasi Maksimal 3 Putaran - C7)
SELECT r.id_copm,
       c.judul_copm,
       r.no_revisi,
       r.catatan_revisi,
       r.tgl_revisi,
       r.tgl_deadline_revisi,
       s.nama_anggota AS supervisor_peninjau
FROM REVISI r
JOIN COPM c ON r.id_copm = c.id_copm
JOIN ANGGOTA s ON r.id_supervisor = s.id_anggota
ORDER BY r.id_copm, r.no_revisi;

-- TQ-04: Pelacakan Jadwal Posting per Akun Media & Deteksi Jeda Antar-Posting (TE-06)
SELECT j.id_jadwal,
       am.platform,
       am.username,
       c.id_copm,
       c.judul_copm,
       j.waktu_tayang_rencana,
       j.status_jadwal,
       EXTRACT(EPOCH FROM (
           j.waktu_tayang_rencana - LAG(j.waktu_tayang_rencana) OVER (
               PARTITION BY j.id_akun ORDER BY j.waktu_tayang_rencana
           )
       )) / 3600.0 AS selisih_jam_dari_posting_sebelumnya
FROM JADWAL_POSTING j
JOIN AKUN_MEDIA am ON j.id_akun = am.id_akun
JOIN COPM c ON j.id_copm = c.id_copm
ORDER BY am.id_akun, j.waktu_tayang_rencana;


-- ============================================================================
-- KELOMPOK 4: TO REPORT ON (TQ-01, TQ-05, TQ-06 & AUDIT LOG)
-- ============================================================================

-- TQ-01: Laporan Rekapitulasi Permintaan COPM per Divisi beserta PIC Utama
SELECT d.id_divisi,
       d.nama_divisi,
       c.id_copm,
       c.judul_copm,
       c.tgl_masuk,
       c.tgl_posting_diminta,
       c.status_copm,
       COALESCE(a.nama_anggota, 'Belum Ditetapkan') AS pic_utama
FROM DIVISI d
JOIN COPM c ON d.id_divisi = c.id_divisi
LEFT JOIN PENUGASAN p ON c.id_copm = p.id_copm AND p.is_pic_utama = TRUE
LEFT JOIN ANGGOTA a ON p.id_anggota = a.id_anggota
WHERE c.tgl_masuk BETWEEN '2026-09-01' AND '2026-12-31'
ORDER BY d.id_divisi, c.tgl_masuk;

-- TQ-05: Laporan Distribusi Total Beban Kerja (Aktif & Selesai) Anggota Divisi Media dan Publikasi
SELECT a.id_anggota,
       a.nama_anggota,
       a.jabatan,
       COUNT(p.id_copm) AS total_penugasan,
       SUM(CASE WHEN p.is_pic_utama THEN 1 ELSE 0 END) AS sebagai_pic_utama,
       SUM(CASE WHEN c.status_copm IN ('Diproses', 'Review') THEN 1 ELSE 0 END) AS sedang_aktif,
       SUM(CASE WHEN c.status_copm = 'Tayang' THEN 1 ELSE 0 END) AS telah_tayang
FROM ANGGOTA a
LEFT JOIN PENUGASAN p ON a.id_anggota = p.id_anggota
LEFT JOIN COPM c ON p.id_copm = c.id_copm
WHERE a.id_divisi = 'DIV02'
GROUP BY a.id_anggota, a.nama_anggota, a.jabatan
ORDER BY total_penugasan DESC, a.id_anggota;

-- TQ-06: Laporan Rekapitulasi Single Source of Truth Link Postingan Berstatus Tayang
SELECT c.id_copm,
       c.judul_copm,
       d.nama_divisi AS divisi_peminta,
       am.platform,
       am.username,
       j.waktu_tayang_rencana,
       j.waktu_tayang_realisasi,
       j.link_postingan
FROM JADWAL_POSTING j
JOIN COPM c ON j.id_copm = c.id_copm
JOIN DIVISI d ON c.id_divisi = d.id_divisi
JOIN AKUN_MEDIA am ON j.id_akun = am.id_akun
WHERE j.status_jadwal = 'Tayang'
ORDER BY j.waktu_tayang_realisasi DESC;


-- ============================================================================
-- 5. PENGUJIAN PERFORMA QUERY DENGAN EXPLAIN ANALYZE (PEMBUKTIAN INDEX B-TREE)
-- ============================================================================
-- Catatan: Pada tabel skala kecil (< 100 baris), PostgreSQL planner kadang memilih
-- Seq Scan karena seluruh tabel muat dalam 1 page 8KB. SET enable_seqscan = OFF
-- digunakan untuk memverifikasi rencana eksekusi Index Scan pada indeks B-Tree.
SET enable_seqscan = OFF;

EXPLAIN ANALYZE
SELECT c.id_copm, c.judul_copm, c.tgl_posting_diminta, d.nama_divisi
FROM COPM c
JOIN DIVISI d ON c.id_divisi = d.id_divisi
WHERE c.status_copm = 'Review'
  AND c.id_divisi = 'DIV05';

EXPLAIN ANALYZE
SELECT id_jadwal, id_copm, waktu_tayang_rencana, status_jadwal
FROM JADWAL_POSTING
WHERE id_akun = 'AK01'
  AND waktu_tayang_rencana BETWEEN '2026-09-01 00:00:00' AND '2026-12-31 23:59:59';

RESET enable_seqscan;
