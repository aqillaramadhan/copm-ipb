-- ============================================================================
-- 1. PEMBERSIHAN OBJEK LAMA (IDEMPOTENT DROP)
-- ============================================================================
DROP TRIGGER IF EXISTS trg_copm_status_log ON COPM;
DROP FUNCTION IF EXISTS fn_log_status_change();

DROP TABLE IF EXISTS COPM_CAPTION, COPM_VIDEO, COPM_POSTER CASCADE;
DROP TABLE IF EXISTS FILE_HASIL, STATUS_LOG, JADWAL_POSTING, REVISI, PENUGASAN CASCADE;
DROP TABLE IF EXISTS COPM, AKUN_MEDIA, EVENT, ANGGOTA, DIVISI CASCADE;

-- ============================================================================
-- 2. PEMBUATAN 13 TABEL RELASIONAL 3NF (ENTITAS KUAT, LEMAH, ASOSIASI, SUBTYPE)
-- ============================================================================

-- Tabel 1: DIVISI (Entitas Kuat)
CREATE TABLE DIVISI (
    id_divisi       CHAR(10)     NOT NULL,
    nama_divisi     VARCHAR(100) NOT NULL,
    ketua_divisi    VARCHAR(100) NOT NULL,
    email_divisi    VARCHAR(150) NOT NULL,
    no_hp_divisi    VARCHAR(20),
    CONSTRAINT pk_divisi PRIMARY KEY (id_divisi),
    CONSTRAINT uq_divisi_email UNIQUE (email_divisi)
);

-- Tabel 2: ANGGOTA (Entitas Kuat dengan Relasi Rekursif Supervisi)
CREATE TABLE ANGGOTA (
    id_anggota      CHAR(10)     NOT NULL,
    nama_anggota    VARCHAR(100) NOT NULL,
    jabatan         VARCHAR(50)  NOT NULL,
    email_anggota   VARCHAR(150) NOT NULL,
    id_divisi       CHAR(10)     NOT NULL,
    id_supervisor   CHAR(10),
    CONSTRAINT pk_anggota PRIMARY KEY (id_anggota),
    CONSTRAINT uq_anggota_email UNIQUE (email_anggota),
    CONSTRAINT fk_anggota_divisi FOREIGN KEY (id_divisi)
        REFERENCES DIVISI (id_divisi)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_anggota_supervisor FOREIGN KEY (id_supervisor)
        REFERENCES ANGGOTA (id_anggota)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_anggota_no_self_sup CHECK (
        id_supervisor IS NULL OR id_supervisor <> id_anggota
    )
);

-- Tabel 3: EVENT (Entitas Kuat)
CREATE TABLE EVENT (
    id_event        CHAR(10)     NOT NULL,
    nama_event      VARCHAR(200) NOT NULL,
    deskripsi_event TEXT,
    tgl_mulai       DATE         NOT NULL,
    tgl_selesai     DATE         NOT NULL,
    id_divisi       CHAR(10)     NOT NULL,
    CONSTRAINT pk_event PRIMARY KEY (id_event),
    CONSTRAINT fk_event_divisi FOREIGN KEY (id_divisi)
        REFERENCES DIVISI (id_divisi)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_event_tanggal CHECK (tgl_selesai >= tgl_mulai)
);

-- Tabel 4: AKUN_MEDIA (Entitas Kuat)
CREATE TABLE AKUN_MEDIA (
    id_akun         CHAR(10)     NOT NULL,
    platform        VARCHAR(30)  NOT NULL,
    username        VARCHAR(100) NOT NULL,
    link_profil     VARCHAR(500),
    status_aktif    BOOLEAN      NOT NULL DEFAULT TRUE,
    CONSTRAINT pk_akun PRIMARY KEY (id_akun),
    CONSTRAINT uq_akun_username UNIQUE (username),
    CONSTRAINT uq_akun_link_profil UNIQUE (link_profil),
    CONSTRAINT chk_platform CHECK (
        platform IN ('Instagram', 'TikTok', 'X', 'YouTube', 'LinkedIn', 'Facebook', 'Threads')
    )
);

-- Tabel 5: COPM (Entitas Kuat Pusat / Superclass)
CREATE TABLE COPM (
    id_copm             CHAR(10)     NOT NULL,
    judul_copm          VARCHAR(200) NOT NULL,
    deskripsi_kebutuhan TEXT,
    tgl_masuk           DATE         NOT NULL,
    tgl_posting_diminta DATE         NOT NULL,
    deadline_materi     DATE         NOT NULL,
    status_copm         VARCHAR(20)  NOT NULL DEFAULT 'Masuk',
    id_divisi           CHAR(10)     NOT NULL,
    id_event            CHAR(10),
    CONSTRAINT pk_copm PRIMARY KEY (id_copm),
    CONSTRAINT fk_copm_divisi FOREIGN KEY (id_divisi)
        REFERENCES DIVISI (id_divisi)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_copm_event FOREIGN KEY (id_event)
        REFERENCES EVENT (id_event)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_status_copm CHECK (
        status_copm IN ('Masuk', 'Diproses', 'Review', 'Disetujui', 'Terjadwal', 'Tayang')
    ),
    CONSTRAINT chk_copm_tgl_posting CHECK (
        tgl_posting_diminta >= tgl_masuk + INTERVAL '3 days'
    ),
    CONSTRAINT chk_copm_deadline CHECK (
        deadline_materi < tgl_posting_diminta
    )
);

-- Tabel 6: PENUGASAN (Tabel Asosiasi M:N antara COPM dan ANGGOTA)
CREATE TABLE PENUGASAN (
    id_copm             CHAR(10) NOT NULL,
    id_anggota          CHAR(10) NOT NULL,
    tgl_penugasan       DATE     NOT NULL,
    is_pic_utama        BOOLEAN  NOT NULL DEFAULT FALSE,
    tgl_akhir_penugasan DATE,
    CONSTRAINT pk_penugasan PRIMARY KEY (id_copm, id_anggota),
    CONSTRAINT fk_penugasan_copm FOREIGN KEY (id_copm)
        REFERENCES COPM (id_copm)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_penugasan_anggota FOREIGN KEY (id_anggota)
        REFERENCES ANGGOTA (id_anggota)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_penugasan_tanggal CHECK (
        tgl_akhir_penugasan IS NULL OR tgl_akhir_penugasan >= tgl_penugasan
    )
);

-- Tabel 7: REVISI (Entitas Lemah bergantung pada COPM)
CREATE TABLE REVISI (
    id_copm             CHAR(10)  NOT NULL,
    no_revisi           SMALLINT  NOT NULL,
    catatan_revisi      TEXT      NOT NULL,
    tgl_revisi          TIMESTAMP NOT NULL DEFAULT NOW(),
    tgl_deadline_revisi DATE      NOT NULL,
    id_supervisor       CHAR(10)  NOT NULL,
    CONSTRAINT pk_revisi PRIMARY KEY (id_copm, no_revisi),
    CONSTRAINT fk_revisi_copm FOREIGN KEY (id_copm)
        REFERENCES COPM (id_copm)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_revisi_supervisor FOREIGN KEY (id_supervisor)
        REFERENCES ANGGOTA (id_anggota)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_no_revisi CHECK (no_revisi BETWEEN 1 AND 3)
);

-- Tabel 8: JADWAL_POSTING (Entitas Lemah bergantung pada COPM)
CREATE TABLE JADWAL_POSTING (
    id_copm                CHAR(10)     NOT NULL,
    id_jadwal              CHAR(10)     NOT NULL,
    id_akun                CHAR(10)     NOT NULL,
    waktu_tayang_rencana   TIMESTAMP    NOT NULL,
    waktu_tayang_realisasi TIMESTAMP,
    link_postingan         VARCHAR(500),
    status_jadwal          VARCHAR(15)  NOT NULL DEFAULT 'Terjadwal',
    CONSTRAINT pk_jadwal PRIMARY KEY (id_copm, id_jadwal),
    CONSTRAINT fk_jadwal_copm FOREIGN KEY (id_copm)
        REFERENCES COPM (id_copm)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_jadwal_akun FOREIGN KEY (id_akun)
        REFERENCES AKUN_MEDIA (id_akun)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT uq_jadwal_akun_waktu UNIQUE (id_akun, waktu_tayang_rencana),
    CONSTRAINT chk_status_jadwal CHECK (
        status_jadwal IN ('Terjadwal', 'Tayang', 'Dibatalkan')
    )
);

-- Tabel 9: STATUS_LOG (Entitas Lemah Audit Trail)
CREATE TABLE STATUS_LOG (
    id_copm           CHAR(10)    NOT NULL,
    id_log            SERIAL      NOT NULL,
    status_lama       VARCHAR(20) NOT NULL,
    status_baru       VARCHAR(20) NOT NULL,
    tgl_perubahan     TIMESTAMP   NOT NULL DEFAULT NOW(),
    catatan_perubahan TEXT,
    id_anggota        CHAR(10)    NOT NULL,
    CONSTRAINT pk_statuslog PRIMARY KEY (id_copm, id_log),
    CONSTRAINT fk_statuslog_copm FOREIGN KEY (id_copm)
        REFERENCES COPM (id_copm)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_statuslog_anggota FOREIGN KEY (id_anggota)
        REFERENCES ANGGOTA (id_anggota)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_statuslog_lama CHECK (
        status_lama IN ('Masuk', 'Diproses', 'Review', 'Disetujui', 'Terjadwal', 'Tayang')
    ),
    CONSTRAINT chk_statuslog_baru CHECK (
        status_baru IN ('Masuk', 'Diproses', 'Review', 'Disetujui', 'Terjadwal', 'Tayang')
    )
);

-- Tabel 10: FILE_HASIL (Entitas Lemah Komposisi Berkas Final)
CREATE TABLE FILE_HASIL (
    id_copm     CHAR(10)     NOT NULL,
    id_file     CHAR(10)     NOT NULL,
    nama_file   VARCHAR(200) NOT NULL,
    tipe_file   VARCHAR(20)  NOT NULL,
    ukuran_file BIGINT,
    link_file   VARCHAR(500) NOT NULL,
    tgl_unggah  TIMESTAMP    NOT NULL DEFAULT NOW(),
    CONSTRAINT pk_file PRIMARY KEY (id_copm, id_file),
    CONSTRAINT fk_file_copm FOREIGN KEY (id_copm)
        REFERENCES COPM (id_copm)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_tipe_file CHECK (
        tipe_file IN ('poster', 'video', 'caption', 'thumbnail', 'lainnya')
    ),
    CONSTRAINT chk_ukuran_file CHECK (
        ukuran_file IS NULL OR ukuran_file > 0
    )
);

-- Tabel 11: COPM_POSTER (Subtype Overlapping 1)
CREATE TABLE COPM_POSTER (
    id_copm       CHAR(10)    NOT NULL,
    ukuran_poster VARCHAR(50) NOT NULL,
    warna_dominan VARCHAR(50),
    CONSTRAINT pk_copm_poster PRIMARY KEY (id_copm),
    CONSTRAINT fk_copm_poster FOREIGN KEY (id_copm)
        REFERENCES COPM (id_copm)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- Tabel 12: COPM_VIDEO (Subtype Overlapping 2)
CREATE TABLE COPM_VIDEO (
    id_copm      CHAR(10)    NOT NULL,
    durasi_detik INTEGER     NOT NULL,
    format_video VARCHAR(20) NOT NULL,
    CONSTRAINT pk_copm_video PRIMARY KEY (id_copm),
    CONSTRAINT fk_copm_video FOREIGN KEY (id_copm)
        REFERENCES COPM (id_copm)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_durasi_video CHECK (durasi_detik > 0),
    CONSTRAINT chk_format_video CHECK (
        format_video IN ('MP4', 'MOV', 'AVI', 'REELS', 'SHORT', 'WEBM')
    )
);

-- Tabel 13: COPM_CAPTION (Subtype Overlapping 3)
CREATE TABLE COPM_CAPTION (
    id_copm         CHAR(10) NOT NULL,
    jumlah_karakter INTEGER,
    hashtag         TEXT,
    CONSTRAINT pk_copm_caption PRIMARY KEY (id_copm),
    CONSTRAINT fk_copm_caption FOREIGN KEY (id_copm)
        REFERENCES COPM (id_copm)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_jumlah_karakter CHECK (
        jumlah_karakter IS NULL OR jumlah_karakter > 0
    )
);

-- ============================================================================
-- 3. TRIGGER OTOMATIS AUDIT TRAIL STATUS_LOG (PERBAIKAN FALLBACK 'A001')
-- ============================================================================
CREATE OR REPLACE FUNCTION fn_log_status_change()
RETURNS TRIGGER AS $$
DECLARE
    v_actor_id CHAR(10);
BEGIN
    IF OLD.status_copm IS DISTINCT FROM NEW.status_copm THEN
        -- Menggunakan fallback 'A001' (Koordinator Divisi Media dan Publikasi) agar tidak
        -- melanggar fk_statuslog_anggota saat UPDATE dieksekusi langsung di DBeaver
        v_actor_id := COALESCE(
            NULLIF(current_setting('app.current_user_id', TRUE), ''),
            'A001'
        );

        INSERT INTO STATUS_LOG (
            id_copm,
            status_lama,
            status_baru,
            tgl_perubahan,
            catatan_perubahan,
            id_anggota
        )
        VALUES (
            NEW.id_copm,
            OLD.status_copm,
            NEW.status_copm,
            NOW(),
            'Transisi status otomatis: ' || OLD.status_copm || ' -> ' || NEW.status_copm,
            v_actor_id
        );
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_copm_status_log
AFTER UPDATE OF status_copm ON COPM
FOR EACH ROW
EXECUTE FUNCTION fn_log_status_change();

-- ============================================================================
-- 4. INDEKS STRATEGIS B-TREE UNTUK OPTIMASI PERFORMA (< 1 DETIK)
-- ============================================================================
CREATE INDEX idx_copm_status        ON COPM (status_copm);
CREATE INDEX idx_copm_divisi        ON COPM (id_divisi);
CREATE INDEX idx_copm_tgl_posting   ON COPM (tgl_posting_diminta);
CREATE INDEX idx_anggota_divisi     ON ANGGOTA (id_divisi);
CREATE INDEX idx_penugasan_anggota  ON PENUGASAN (id_anggota);
CREATE INDEX idx_jadwal_akun_waktu  ON JADWAL_POSTING (id_akun, waktu_tayang_rencana);
CREATE INDEX idx_statuslog_copm_tgl ON STATUS_LOG (id_copm, tgl_perubahan);
