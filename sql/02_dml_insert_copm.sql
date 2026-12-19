-- ============================================================================
-- TUGAS PROYEK FASE 3 & 4: POPULASI DATA DUMMY FIKTIF (91 BARIS TERVALIDASI)
-- Sistem Basis Data Coordinate Posting Media (COPM) Organisasi Mahasiswa
-- ============================================================================

BEGIN;

-- 1. INSERT DIVISI (6 Record Fiktif)
INSERT INTO DIVISI (id_divisi, nama_divisi, ketua_divisi, email_divisi, no_hp_divisi) VALUES
('DIV01', 'Divisi Pendidikan dan Penalaran',   'Bagas Prakoso',         'pendidikan@ormawa-dummy.ac.id', '081200000101'),
('DIV02', 'Divisi Media dan Publikasi',        'Raka Aditya Pratama',   'media@ormawa-dummy.ac.id',      '081200000102'),
('DIV03', 'Divisi Relasi dan Kemitraan',       'Nadia Larasati',        'relasi@ormawa-dummy.ac.id',     '081200000103'),
('DIV04', 'Divisi Kaderisasi dan SDM',         'Fajar Nugroho',         'kaderisasi@ormawa-dummy.ac.id', '081200000104'),
('DIV05', 'Divisi Inovasi dan Teknologi',      'Ilham Saputra',         'inovasi@ormawa-dummy.ac.id',    '081200000105'),
('DIV06', 'Divisi Pengabdian Masyarakat',      'Salsabila Putri',       'pengmas@ormawa-dummy.ac.id',    '081200000106');

-- 2. INSERT ANGGOTA (8 Record Fiktif - Hierarki Supervisi Acyclic di DIV02)
INSERT INTO ANGGOTA (id_anggota, nama_anggota, jabatan, email_anggota, id_divisi, id_supervisor) VALUES
('A001', 'Raka Aditya Pratama',   'Koordinator Media Publikasi', 'raka.aditya@dummy.ac.id',     'DIV02', NULL),
('A002', 'Citra Dewi Lestari',    'Supervisor Konten Visual',    'citra.dewi@dummy.ac.id',      'DIV02', 'A001'),
('A003', 'Damar Wijaya',          'Staf Desain Grafis',          'damar.wijaya@dummy.ac.id',    'DIV02', 'A002'),
('A004', 'Intan Permatasari',     'Staf Copywriting dan Admin',  'intan.permata@dummy.ac.id',   'DIV02', 'A002'),
('A005', 'Galih Ramadhan',        'Staf Ilustrasi dan Layout',   'galih.ramadhan@dummy.ac.id',  'DIV02', 'A002'),
('A006', 'Nisa Rahmawati',        'Staf Videografi dan Motion',  'nisa.rahmawati@dummy.ac.id',  'DIV02', 'A002'),
('A007', 'Bagas Prakoso',         'Ketua Divisi Pendidikan',     'bagas.prakoso@dummy.ac.id',   'DIV01', NULL),
('A008', 'Nadia Larasati',        'Ketua Divisi Relasi',         'nadia.larasati@dummy.ac.id',  'DIV03', NULL);

-- 3. INSERT EVENT (6 Record Fiktif - Memenuhi tgl_selesai >= tgl_mulai)
INSERT INTO EVENT (id_event, nama_event, deskripsi_event, tgl_mulai, tgl_selesai, id_divisi) VALUES
('EVT01', 'Simposium Nasional Teknologi Hijau 2026',          'Forum diskusi ilmiah inovasi keberlanjutan bersama akademisi.',          '2026-09-20', '2026-09-21', 'DIV01'),
('EVT02', 'Kunjungan Industri Nusantara Tech Hub',            'Studi lapangan mahasiswa ke pusat riset dan inkubator teknologi.',       '2026-11-18', '2026-11-18', 'DIV03'),
('EVT03', 'Latihan Kepemimpinan Manajemen Mahasiswa',         'Pelatihan tata kelola organisasi dan komunikasi tim pengurus.',          '2026-10-03', '2026-10-04', 'DIV04'),
('EVT04', 'Lomba Karya Tulis dan Inovasi Digital 2026',       'Kompetisi pengembangan prototipe aplikasi tingkat mahasiswa.',          '2026-11-01', '2026-11-15', 'DIV05'),
('EVT05', 'Gerakan Desa Binaan dan Literasi Buku',            'Program pemberdayaan masyarakat dan donasi taman bacaan desa.',          '2026-12-05', '2026-12-06', 'DIV06'),
('EVT06', 'Pelatihan Internal Identitas Visual Organisasi',   'Workshop penyusunan standar tipografi dan palet warna publikasi.',       '2026-09-12', '2026-09-12', 'DIV02');

-- 4. INSERT AKUN_MEDIA (6 Record Fiktif)
INSERT INTO AKUN_MEDIA (id_akun, platform, username, link_profil, status_aktif) VALUES
('AK01', 'Instagram', '@ormawa.kampus',          'https://instagram.com/ormawa.kampus',          TRUE),
('AK02', 'TikTok',    '@ormawa.kampus.official', 'https://tiktok.com/@ormawa.kampus.official', TRUE),
('AK03', 'X',         '@ormawa_kampus',          'https://x.com/ormawa_kampus',                  TRUE),
('AK04', 'YouTube',   'Ormawa Kampus Channel',   'https://youtube.com/@OrmawaKampusChannel',   TRUE),
('AK05', 'LinkedIn',  'Ormawa Mahasiswa Kampus', 'https://linkedin.com/company/ormawa-kampus',   TRUE),
('AK06', 'Threads',   '@ormawa.kampus.threads',  'https://threads.net/@ormawa.kampus.threads',   FALSE);

-- 5. INSERT COPM (8 Record Fiktif - Memenuhi minimal H+3 dari tgl_masuk dan deadline_materi < tgl_posting_diminta)
INSERT INTO COPM (id_copm, judul_copm, deskripsi_kebutuhan, tgl_masuk, tgl_posting_diminta, deadline_materi, status_copm, id_divisi, id_event) VALUES
('C001', 'Publikasi Pendaftaran Simposium Nasional Teknologi Hijau',  'Poster feed pendaftaran, video teaser 30 detik, dan caption alur daftar.', '2026-09-01', '2026-09-10', '2026-09-07', 'Tayang',    'DIV01', 'EVT01'),
('C002', 'Carousel Pengumuman Narasumber Utama Simposium 2026',        'Poster carousel 5 slide profil pembicara beserta caption informatif.',   '2026-09-05', '2026-09-14', '2026-09-11', 'Tayang',    'DIV01', 'EVT01'),
('C003', 'Video Teaser Kunjungan Industri Nusantara Tech Hub',        'Video vertikal 45 detik cuplikan agenda kunjungan dan ajakan peserta.',  '2026-11-01', '2026-11-10', '2026-11-07', 'Terjadwal', 'DIV03', 'EVT02'),
('C004', 'Infografis Panduan Peserta Latihan Kepemimpinan',           'Poster infografis tata tertib, perlengkapan wajib, dan jadwal sesi.',    '2026-09-20', '2026-09-28', '2026-09-25', 'Disetujui', 'DIV04', 'EVT03'),
('C005', 'Pengumuman Finalis Lomba Inovasi Digital 2026',             'Poster daftar 10 tim finalis dan video cuplikan karya peserta.',         '2026-10-25', '2026-11-05', '2026-11-01', 'Review',    'DIV05', 'EVT04'),
('C006', 'Video Dokumentasi Hari Pertama Babak Final Lomba',          'Video recap 60 detik suasana presentasi final dan caption ringkasan.',   '2026-11-02', '2026-11-08', '2026-11-06', 'Review',    'DIV05', 'EVT04'),
('C007', 'Poster Open Donasi Buku Gerakan Desa Binaan',               'Poster informasi titik pengumpulan buku dan caption ajakan donasi.',     '2026-11-10', '2026-11-20', '2026-11-17', 'Diproses',  'DIV06', 'EVT05'),
('C008', 'Kampanye Hari Pendidikan dan Apresiasi Prestasi Mahasiswa', 'Paket lengkap poster ucapan, video wawancara singkat, dan caption.',     '2026-11-04', '2026-11-10', '2026-11-08', 'Masuk',     'DIV03', NULL);

-- 6. INSERT SUBTYPE OVERLAPPING: COPM_POSTER (6 Record)
INSERT INTO COPM_POSTER (id_copm, ukuran_poster, warna_dominan) VALUES
('C001', '1080x1350 px (4:5 Feed)',   'Biru Tua & Putih'),
('C002', '1080x1080 px (Carousel 5)', 'Biru Navy & Emas'),
('C004', '1080x1920 px (Story/Info)', 'Hijau Tosca & Krem'),
('C005', '1080x1350 px (4:5 Feed)',   'Ungu Gelap & Sian'),
('C007', '1080x1350 px (4:5 Feed)',   'Oranye Hangat & Putih'),
('C008', '1080x1350 px (4:5 Feed)',   'Merah Putih & Biru');

-- 7. INSERT SUBTYPE OVERLAPPING: COPM_VIDEO (5 Record)
INSERT INTO COPM_VIDEO (id_copm, durasi_detik, format_video) VALUES
('C001', 30, 'REELS'),
('C003', 45, 'REELS'),
('C005', 35, 'MP4'),
('C006', 60, 'MP4'),
('C008', 50, 'SHORT');

-- 8. INSERT SUBTYPE OVERLAPPING: COPM_CAPTION (7 Record)
INSERT INTO COPM_CAPTION (id_copm, jumlah_karakter, hashtag) VALUES
('C001', 620, '#SimposiumTeknologiHijau #OrmawaKampus #MahasiswaInovatif'),
('C002', 540, '#NarasumberSimposium #DiskusiIlmiah #Kampus2026'),
('C003', 410, '#KunjunganIndustri #NusantaraTechHub #RelasiKampus'),
('C004', 485, '#LatihanKepemimpinan #KaderisasiOrmawa #MahasiswaAktif'),
('C006', 515, '#LombaInovasiDigital #BabakFinal #KaryaMahasiswa'),
('C007', 690, '#DesaBinaan #DonasiBuku #PengabdianMasyarakat'),
('C008', 580, '#ApresiasiPrestasi #MahasiswaBerprestasi #OrmawaKampus');

-- 9. INSERT PENUGASAN (10 Record)
INSERT INTO PENUGASAN (id_copm, id_anggota, tgl_penugasan, is_pic_utama, tgl_akhir_penugasan) VALUES
('C001', 'A003', '2026-09-02', TRUE,  '2026-09-09'),
('C001', 'A004', '2026-09-02', FALSE, '2026-09-09'),
('C002', 'A005', '2026-09-06', TRUE,  '2026-09-13'),
('C003', 'A006', '2026-11-02', TRUE,  '2026-11-09'),
('C004', 'A005', '2026-09-21', TRUE,  '2026-09-27'),
('C005', 'A003', '2026-10-26', TRUE,  NULL),
('C005', 'A004', '2026-10-26', FALSE, NULL),
('C006', 'A006', '2026-11-03', TRUE,  NULL),
('C007', 'A003', '2026-11-11', TRUE,  NULL),
('C007', 'A004', '2026-11-11', FALSE, NULL);

-- 10. INSERT REVISI (6 Record - Maksimal 3 putaran per COPM)
INSERT INTO REVISI (id_copm, no_revisi, catatan_revisi, tgl_revisi, tgl_deadline_revisi, id_supervisor) VALUES
('C001', 1, 'Sesuaikan palet warna biru utama dengan panduan identitas visual.',    '2026-09-06 14:30:00', '2026-09-08', 'A002'),
('C001', 2, 'Perbesar ukuran tipografi tanggal pelaksanaan pada slide pertama poster.', '2026-09-08 10:15:00', '2026-09-09', 'A002'),
('C002', 1, 'Perbaiki penulisan gelar akademik narasumber pada slide profil pembicara.', '2026-09-10 16:00:00', '2026-09-12', 'A002'),
('C003', 1, 'Tambahkan takarir bahasa Indonesia dan logo mitra di akhir video.',       '2026-11-06 11:20:00', '2026-11-08', 'A002'),
('C005', 1, 'Sinkronkan transisi audio pada detik ke-15 hingga ke-25 video teaser.',   '2026-11-02 15:45:00', '2026-11-04', 'A002'),
('C006', 1, 'Perjelas informasi jadwal sesi penutupan pada caption dan thumbnail.',    '2026-11-06 19:00:00', '2026-11-07', 'A001');

-- 11. INSERT JADWAL_POSTING (7 Record - Bebas bentrok waktu antar akun)
INSERT INTO JADWAL_POSTING (id_copm, id_jadwal, id_akun, waktu_tayang_rencana, waktu_tayang_realisasi, link_postingan, status_jadwal) VALUES
('C001', 'JDW001', 'AK01', '2026-09-10 10:00:00', '2026-09-10 10:02:15', 'https://instagram.com/p/ormawa_simposium_01',             'Tayang'),
('C001', 'JDW002', 'AK02', '2026-09-10 13:00:00', '2026-09-10 13:01:40', 'https://tiktok.com/@ormawa.kampus.official/video/741001', 'Tayang'),
('C002', 'JDW003', 'AK01', '2026-09-14 16:00:00', '2026-09-14 16:00:50', 'https://instagram.com/p/ormawa_narasumber_02',            'Tayang'),
('C002', 'JDW004', 'AK05', '2026-09-14 19:00:00', '2026-09-14 19:03:10', 'https://linkedin.com/posts/ormawa-kampus_simposium-2026', 'Tayang'),
('C003', 'JDW005', 'AK01', '2026-11-10 12:00:00', NULL,                  NULL,                                                      'Terjadwal'),
('C003', 'JDW006', 'AK02', '2026-11-10 18:30:00', NULL,                  NULL,                                                      'Terjadwal'),
('C004', 'JDW007', 'AK03', '2026-09-28 09:00:00', NULL,                  NULL,                                                      'Dibatalkan');

-- 12. INSERT STATUS_LOG (8 Record Historis Awal Fiktif)
INSERT INTO STATUS_LOG (id_copm, status_lama, status_baru, tgl_perubahan, catatan_perubahan, id_anggota) VALUES
('C001', 'Masuk',     'Diproses',  '2026-09-02 09:00:00', 'PIC utama ditetapkan (Damar Wijaya)',                    'A001'),
('C001', 'Diproses',  'Review',    '2026-09-06 13:00:00', 'Draf poster dan video selesai diunggah untuk review',    'A003'),
('C001', 'Review',    'Disetujui', '2026-09-09 11:30:00', 'Seluruh catatan revisi telah disetujui supervisor',      'A002'),
('C001', 'Disetujui', 'Terjadwal', '2026-09-09 14:00:00', 'Dijadwalkan tayang di Instagram dan TikTok',             'A004'),
('C001', 'Terjadwal', 'Tayang',    '2026-09-10 10:05:00', 'Konten telah tayang sesuai jadwal dan link tersimpan',   'A004'),
('C003', 'Masuk',     'Diproses',  '2026-11-02 10:00:00', 'Penugasan produksi video teaser kepada Nisa Rahmawati',  'A001'),
('C005', 'Masuk',     'Diproses',  '2026-10-26 08:45:00', 'Penugasan tim kreatif publikasi Lomba Inovasi Digital',  'A001'),
('C005', 'Diproses',  'Review',    '2026-11-02 14:20:00', 'Pengajuan review putaran pertama ke supervisor',         'A003');

-- 13. INSERT FILE_HASIL (8 Record Metadata Berkas Final Fiktif)
INSERT INTO FILE_HASIL (id_copm, id_file, nama_file, tipe_file, ukuran_file, link_file, tgl_unggah) VALUES
('C001', 'FIL001', 'poster_simposium_hijau_v3.png', 'poster',    4850240,  'https://drive.google.com/file/d/dummy_c001_poster_v3',  '2026-09-09 10:45:00'),
('C001', 'FIL002', 'teaser_simposium_reels.mp4',    'video',     28450120, 'https://drive.google.com/file/d/dummy_c001_video_final','2026-09-09 11:00:00'),
('C001', 'FIL003', 'caption_simposium_final.txt',   'caption',   4250,     'https://drive.google.com/file/d/dummy_c001_caption',    '2026-09-09 11:05:00'),
('C002', 'FIL004', 'carousel_narasumber_2026.png',  'poster',    6120480,  'https://drive.google.com/file/d/dummy_c002_carousel',   '2026-09-12 15:20:00'),
('C003', 'FIL005', 'reels_kunjungan_industri.mp4',  'video',     35900400, 'https://drive.google.com/file/d/dummy_c003_reels',      '2026-11-08 17:10:00'),
('C004', 'FIL006', 'infografis_kepemimpinan.png',   'poster',    3920110,  'https://drive.google.com/file/d/dummy_c004_infografis', '2026-09-26 16:30:00'),
('C005', 'FIL007', 'thumbnail_lomba_digital.png',   'thumbnail', 2150400,  'https://drive.google.com/file/d/dummy_c005_thumb',      '2026-11-02 14:15:00'),
('C006', 'FIL008', 'recap_final_lomba_2026.mp4',    'video',     42800900, 'https://drive.google.com/file/d/dummy_c006_highlight',  '2026-11-06 18:30:00');

COMMIT;

-- Verifikasi jumlah baris pada seluruh 13 tabel
SELECT 'DIVISI'         AS nama_tabel, COUNT(*) AS jumlah_baris FROM DIVISI
UNION ALL SELECT 'ANGGOTA',        COUNT(*) FROM ANGGOTA
UNION ALL SELECT 'EVENT',          COUNT(*) FROM EVENT
UNION ALL SELECT 'AKUN_MEDIA',     COUNT(*) FROM AKUN_MEDIA
UNION ALL SELECT 'COPM',           COUNT(*) FROM COPM
UNION ALL SELECT 'COPM_POSTER',    COUNT(*) FROM COPM_POSTER
UNION ALL SELECT 'COPM_VIDEO',     COUNT(*) FROM COPM_VIDEO
UNION ALL SELECT 'COPM_CAPTION',   COUNT(*) FROM COPM_CAPTION
UNION ALL SELECT 'PENUGASAN',      COUNT(*) FROM PENUGASAN
UNION ALL SELECT 'REVISI',         COUNT(*) FROM REVISI
UNION ALL SELECT 'JADWAL_POSTING', COUNT(*) FROM JADWAL_POSTING
UNION ALL SELECT 'STATUS_LOG',     COUNT(*) FROM STATUS_LOG
UNION ALL SELECT 'FILE_HASIL',     COUNT(*) FROM FILE_HASIL
ORDER BY nama_tabel;