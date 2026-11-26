BEGIN;

-- 1. INSERT DIVISI (6 Record)
INSERT INTO DIVISI (id_divisi, nama_divisi, ketua_divisi, email_divisi, no_hp_divisi) VALUES
('DIV01', 'Divisi Akademik dan Prestasi',      'Ahmad Fauzi',           'akademik@ormawa.ipb.ac.id',      '081234567801'),
('DIV02', 'Divisi Media Branding',             'Muhammad Rizqi Kamil',  'mediabranding@ormawa.ipb.ac.id', '081234567802'),
('DIV03', 'Divisi Humas dan Kemitraan',        'Nadya Putri Maharani',  'humas@ormawa.ipb.ac.id',         '081234567803'),
('DIV04', 'Divisi Pengembangan SDM',           'Dimas Pratama Putra',   'psdm@ormawa.ipb.ac.id',          '081234567804'),
('DIV05', 'Divisi Riset dan Teknologi',        'Naufal Alif Ramadhan',  'ristek@ormawa.ipb.ac.id',        '081234567805'),
('DIV06', 'Divisi Sosial Masyarakat',          'Aulia Zahra Salsabila', 'sosmas@ormawa.ipb.ac.id',        '081234567806');

-- 2. INSERT ANGGOTA (8 Record - Hierarki Supervisi Acyclic di Divisi Media Branding)
INSERT INTO ANGGOTA (id_anggota, nama_anggota, jabatan, email_anggota, id_divisi, id_supervisor) VALUES
('A001', 'Muhammad Rizqi Kamil',     'Koordinator Media Branding', 'rizqi.kamil@apps.ipb.ac.id',     'DIV02', NULL),
('A002', 'Sekar Ayu Ramadhani',      'Supervisor Konten Visual',   'sekar.ramadhani@apps.ipb.ac.id', 'DIV02', 'A001'),
('A003', 'Muhammad Aqilla Ramadhan', 'Staf Desain dan Video',      'aqilla.ramadhan@apps.ipb.ac.id', 'DIV02', 'A002'),
('A004', 'Marsya Aufa Sabrina',      'Staf Copywriting dan Admin', 'marsya.sabrina@apps.ipb.ac.id',  'DIV02', 'A002'),
('A005', 'Bimasakti Nayottama',      'Staf Desain Grafis',         'bimasakti.n@apps.ipb.ac.id',     'DIV02', 'A002'),
('A006', 'Rezzi Maulana',            'Staf Videografi dan Reels',  'rezzi.maulana@apps.ipb.ac.id',   'DIV02', 'A002'),
('A007', 'Ahmad Fauzi',              'Ketua Divisi Akademik',      'ahmad.fauzi@apps.ipb.ac.id',     'DIV01', NULL),
('A008', 'Nadya Putri Maharani',     'Ketua Divisi Humas',         'nadya.putri@apps.ipb.ac.id',     'DIV03', NULL);

-- 3. INSERT EVENT (6 Record - Memenuhi tgl_selesai >= tgl_mulai)
INSERT INTO EVENT (id_event, nama_event, deskripsi_event, tgl_mulai, tgl_selesai, id_divisi) VALUES
('EVT01', 'Seminar Nasional Artificial Intelligence IPB 2026', 'Seminar nasional perkembangan AI dan Sains Data bersama praktisi industri.', '2026-09-20', '2026-09-21', 'DIV01'),
('EVT02', 'Company Visit ARTESION ke blu by BCA Digital',      'Kunjungan industri mahasiswa AI IPB ke kantor pusat blu by BCA Digital.',    '2026-11-18', '2026-11-18', 'DIV03'),
('EVT03', 'Upgrading Pengurus dan Leadership Camp Ormawa',     'Pelatihan kepemimpinan dan manajemen organisasi bagi pengurus baru.',        '2026-10-03', '2026-10-04', 'DIV04'),
('EVT04', 'Kompetisi Data Science dan Hackathon AICF 2026',    'Kompetisi nasional pemodelan machine learning dan analisis data.',          '2026-11-01', '2026-11-15', 'DIV05'),
('EVT05', 'Bakti Sosial dan Donasi Yatim Village Bogor',       'Kegiatan pengabdian masyarakat dan penyaluran donasi pendidikan.',          '2026-12-05', '2026-12-06', 'DIV06'),
('EVT06', 'Workshop Desain Grafis dan Branding Organisasi',    'Pelatihan internal pembuatan aset visual menggunakan standar brand IPB.',     '2026-09-12', '2026-09-12', 'DIV02');

-- 4. INSERT AKUN_MEDIA (6 Record)
INSERT INTO AKUN_MEDIA (id_akun, platform, username, link_profil, status_aktif) VALUES
('AK01', 'Instagram', '@ormawa.ipb',          'https://instagram.com/ormawa.ipb',          TRUE),
('AK02', 'TikTok',    '@ormawa.ipb.official', 'https://tiktok.com/@ormawa.ipb.official', TRUE),
('AK03', 'X',         '@ormawa_ipb',          'https://x.com/ormawa_ipb',                  TRUE),
('AK04', 'YouTube',   'Ormawa IPB TV',        'https://youtube.com/@OrmawaIPBTV',          TRUE),
('AK05', 'LinkedIn',  'Ormawa IPB University','https://linkedin.com/company/ormawa-ipb',   TRUE),
('AK06', 'Threads',   '@ormawa.ipb.threads',  'https://threads.net/@ormawa.ipb.threads',   FALSE);

-- 5. INSERT COPM (8 Record - Memenuhi H-3 dan deadline_materi < tgl_posting_diminta)
INSERT INTO COPM (id_copm, judul_copm, deskripsi_kebutuhan, tgl_masuk, tgl_posting_diminta, deadline_materi, status_copm, id_divisi, id_event) VALUES
('C001', 'Publikasi Open Registration Seminar Nasional AI IPB 2026',   'Poster feed, video teaser 30 detik, dan caption pendaftaran peserta.',       '2026-09-01', '2026-09-10', '2026-09-07', 'Tayang',    'DIV01', 'EVT01'),
('C002', 'Poster dan Caption Pengumuman Pembicara Utama Seminar AI',   'Carousel profil 3 keynote speaker beserta caption narasi informatif.',      '2026-09-05', '2026-09-14', '2026-09-11', 'Tayang',    'DIV01', 'EVT01'),
('C003', 'Video Teaser Reels Company Visit blu by BCA Digital',        'Video reels vertikal persiapan kunjungan industri dan caption ajakan.',       '2026-11-01', '2026-11-10', '2026-11-07', 'Terjadwal', 'DIV03', 'EVT02'),
('C004', 'Infografis Panduan Peserta Leadership Camp Ormawa',          'Poster infografis perlengkapan wajib dan rundown kegiatan untuk peserta.',   '2026-09-20', '2026-09-28', '2026-09-25', 'Disetujui', 'DIV04', 'EVT03'),
('C005', 'Pengumuman Finalis dan Aftermovie Teaser AICF 2026',         'Poster daftar top-10 finalis dan video teaser cuplikan penyisihan.',         '2026-10-25', '2026-11-05', '2026-11-01', 'Review',    'DIV05', 'EVT04'),
('C006', 'Video Highlight dan Recap Hari Pertama Kompetisi AICF',      'Video dokumenter 60 detik hari pertama dan caption ringkasan acara.',       '2026-11-02', '2026-11-08', '2026-11-06', 'Review',    'DIV05', 'EVT04'),
('C007', 'Open Donation dan Poster Ajakan Bakti Sosial Bogor',         'Poster publikasi rekening donasi dan caption persuasif penggalangan dana.',  '2026-11-10', '2026-11-20', '2026-11-17', 'Diproses',  'DIV06', 'EVT05'),
('C008', 'Kampanye Hari Pahlawan dan Apresiasi Mahasiswa Berprestasi', 'Paket lengkap poster ucapan, video pendek wawancara, dan caption resmi.',    '2026-11-04', '2026-11-10', '2026-11-08', 'Masuk',     'DIV03', NULL);

-- 6. INSERT SUBTYPE OVERLAPPING: COPM_POSTER (6 Record)
INSERT INTO COPM_POSTER (id_copm, ukuran_poster, warna_dominan) VALUES
('C001', '1080x1350 px (4:5 Feed)',   'Biru IPB & Putih'),
('C002', '1080x1080 px (Carousel 5)', 'Biru Navy & Emas'),
('C004', '1080x1920 px (Story/Info)', 'Hijau Tosca & Krem'),
('C005', '1080x1350 px (4:5 Feed)',   'Ungu Gelap & Sian'),
('C007', '1080x1350 px (4:5 Feed)',   'Hangat Oranye & Putih'),
('C008', '1080x1350 px (4:5 Feed)',   'Merah Putih & Biru IPB');

-- 7. INSERT SUBTYPE OVERLAPPING: COPM_VIDEO (5 Record)
INSERT INTO COPM_VIDEO (id_copm, durasi_detik, format_video) VALUES
('C001', 30, 'REELS'),
('C003', 45, 'REELS'),
('C005', 35, 'MP4'),
('C006', 60, 'MP4'),
('C008', 50, 'SHORT');

-- 8. INSERT SUBTYPE OVERLAPPING: COPM_CAPTION (7 Record)
INSERT INTO COPM_CAPTION (id_copm, jumlah_karakter, hashtag) VALUES
('C001', 620, '#SemnasAIIPB2026 #KecerdasanBuatanIPB #OrmawaIPB #IPBUniversity'),
('C002', 540, '#KeynoteSpeaker #SemnasAIIPB #DataScienceIndonesia #IPB2026'),
('C003', 410, '#CompanyVisit #ARTESIONIPB #blubyBCADigital #TechVisit2026'),
('C004', 485, '#LeadershipCamp2026 #UpgradingOrmawa #MahasiswaIPB'),
('C006', 515, '#AICF2026 #HackathonIPB #KompetisiDataScience #Day1Recap'),
('C007', 690, '#BaktiSosialIPB #PeduliSesama #YatimVillageBogor #DonasiPendidikan'),
('C008', 580, '#HariPahlawan2026 #MahasiswaBerprestasi #BanggaIPB #OrmawaIPB');

-- 9. INSERT PENUGASAN (10 Record - Seluruh PIC berasal dari Divisi Media Branding DIV02)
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
('C001', 1, 'Sesuaikan palet warna biru utama dengan brand guideline IPB 2026.',       '2026-09-06 14:30:00', '2026-09-08', 'A002'),
('C001', 2, 'Perbesar ukuran tipografi tanggal pelaksanaan pada slide pertama poster.', '2026-09-08 10:15:00', '2026-09-09', 'A002'),
('C002', 1, 'Perbaiki penulisan gelar akademik narasumber pada slide profil pembicara.', '2026-09-10 16:00:00', '2026-09-12', 'A002'),
('C003', 1, 'Tambahkan subtitle bahasa Indonesia dan logo sponsor di akhir video.',    '2026-11-06 11:20:00', '2026-11-08', 'A002'),
('C005', 1, 'Sinkronkan transisi audio beat pada detik ke-15 hingga ke-25 teaser.',    '2026-11-02 15:45:00', '2026-11-04', 'A002'),
('C006', 1, 'Perjelas informasi jadwal babak final pada caption dan thumbnail video.',  '2026-11-06 19:00:00', '2026-11-07', 'A001');

-- 11. INSERT JADWAL_POSTING (7 Record - Bebas bentrok waktu antar akun)
INSERT INTO JADWAL_POSTING (id_copm, id_jadwal, id_akun, waktu_tayang_rencana, waktu_tayang_realisasi, link_postingan, status_jadwal) VALUES
('C001', 'JDW001', 'AK01', '2026-09-10 10:00:00', '2026-09-10 10:02:15', 'https://instagram.com/p/ormawa_semnas_ai_01',             'Tayang'),
('C001', 'JDW002', 'AK02', '2026-09-10 13:00:00', '2026-09-10 13:01:40', 'https://tiktok.com/@ormawa.ipb.official/video/741001',    'Tayang'),
('C002', 'JDW003', 'AK01', '2026-09-14 16:00:00', '2026-09-14 16:00:50', 'https://instagram.com/p/ormawa_speaker_ai_02',            'Tayang'),
('C002', 'JDW004', 'AK05', '2026-09-14 19:00:00', '2026-09-14 19:03:10', 'https://linkedin.com/posts/ormawa-ipb_semnas-ai-2026',    'Tayang'),
('C003', 'JDW005', 'AK01', '2026-11-10 12:00:00', NULL,                  NULL,                                                      'Terjadwal'),
('C003', 'JDW006', 'AK02', '2026-11-10 18:30:00', NULL,                  NULL,                                                      'Terjadwal'),
('C004', 'JDW007', 'AK03', '2026-09-28 09:00:00', NULL,                  NULL,                                                      'Dibatalkan');

-- 12. INSERT STATUS_LOG (8 Record Historis Awal)
INSERT INTO STATUS_LOG (id_copm, status_lama, status_baru, tgl_perubahan, catatan_perubahan, id_anggota) VALUES
('C001', 'Masuk',     'Diproses',  '2026-09-02 09:00:00', 'PIC utama ditetapkan (Muhammad Aqilla Ramadhan)',       'A001'),
('C001', 'Diproses',  'Review',    '2026-09-06 13:00:00', 'Draf poster dan video selesai diunggah untuk review',   'A003'),
('C001', 'Review',    'Disetujui', '2026-09-09 11:30:00', 'Seluruh catatan revisi telah disetujui supervisor',     'A002'),
('C001', 'Disetujui', 'Terjadwal', '2026-09-09 14:00:00', 'Dijadwalkan tayang di Instagram dan TikTok',            'A004'),
('C001', 'Terjadwal', 'Tayang',    '2026-09-10 10:05:00', 'Konten telah tayang sesuai jadwal dan link tersimpan',  'A004'),
('C003', 'Masuk',     'Diproses',  '2026-11-02 10:00:00', 'Penugasan produksi video teaser kepada Rezzi Maulana',  'A001'),
('C005', 'Masuk',     'Diproses',  '2026-10-26 08:45:00', 'Penugasan tim kreatif publikasi AICF 2026',             'A001'),
('C005', 'Diproses',  'Review',    '2026-11-02 14:20:00', 'Pengajuan review putaran pertama ke supervisor',        'A003');

-- 13. INSERT FILE_HASIL (8 Record Metadata Berkas Final)
INSERT INTO FILE_HASIL (id_copm, id_file, nama_file, tipe_file, ukuran_file, link_file, tgl_unggah) VALUES
('C001', 'FIL001', 'poster_semnas_ai_final_v3.png', 'poster',    4850240,  'https://drive.google.com/file/d/1copm_c001_poster_v3',  '2026-09-09 10:45:00'),
('C001', 'FIL002', 'teaser_semnas_ai_reels.mp4',    'video',     28450120, 'https://drive.google.com/file/d/1copm_c001_video_final','2026-09-09 11:00:00'),
('C001', 'FIL003', 'caption_semnas_ai_final.txt',   'caption',   4250,     'https://drive.google.com/file/d/1copm_c001_caption',    '2026-09-09 11:05:00'),
('C002', 'FIL004', 'carousel_speaker_semnas_ai.png','poster',    6120480,  'https://drive.google.com/file/d/1copm_c002_carousel',   '2026-09-12 15:20:00'),
('C003', 'FIL005', 'reels_comvis_blu_bca_sub.mp4',  'video',     35900400, 'https://drive.google.com/file/d/1copm_c003_reels',      '2026-11-08 17:10:00'),
('C004', 'FIL006', 'infografis_leadership_camp.png','poster',    3920110,  'https://drive.google.com/file/d/1copm_c004_infografis', '2026-09-26 16:30:00'),
('C005', 'FIL007', 'thumbnail_aftermovie_aicf.png', 'thumbnail', 2150400,  'https://drive.google.com/file/d/1copm_c005_thumb',      '2026-11-02 14:15:00'),
('C006', 'FIL008', 'highlight_day1_aicf_2026.mp4',  'video',     42800900, 'https://drive.google.com/file/d/1copm_c006_highlight',  '2026-11-06 18:30:00');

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
