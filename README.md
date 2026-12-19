# Coordinate Posting Media (COPM) — Portal Manajemen Publikasi Ormawa

Sistem manajemen basis data terpusat untuk mengelola permohonan publikasi konten media organisasi kemahasiswaan (Ormawa) lintas divisi. Aplikasi ini menggantikan pencatatan manual berbasis spreadsheet dengan alur pengajuan terstruktur, validasi jadwal otomatis, notifikasi langsung ke Tim Media, serta rekam jejak (*audit trail*) perubahan status produksi secara *real-time*.

---

## Fitur Utama

1. **Autentikasi Berbasis Sesi & Dua Sudut Pandang Pengguna (2 POV)**
   - **Divisi Pengaju:** Mengajukan permohonan publikasi untuk divisinya sendiri, memantau progres produksi, dan menyunting/menghapus pengajuan selama status masih `Masuk`.
   - **Tim Media & Publikasi (`DIV02`):** Mengelola seluruh antrean publikasi lintas divisi, memperbarui tahapan status produksi (`Masuk` → `Diproses` → `Review` → `Disetujui` → `Terjadwal` → `Tayang`), serta memantau beban kerja produksi.
2. **Pengajuan Multi-Format Konten (*Overlapping Subtypes*)**
   - Satu permohonan COPM dapat mencakup kombinasi kebutuhan **Poster** (ukuran & palet warna), **Video** (durasi & format), dan **Caption** (jumlah karakter & hashtag).
3. **Validasi Aturan Bisnis Otomatis**
   - Memastikan target tanggal tayang minimal **H+3** dari tanggal pengajuan masuk, serta tenggat pengumpulan materi selalu lebih awal dari target tanggal tayang.
4. **Notifikasi Email Langsung ke Tim Media**
   - Formulir ringkasan otomatis berisi detail pengajuan dan daftar penerima Tim Media yang dapat langsung dikirim melalui **Gmail**, aplikasi email bawaan, atau disalin ke papan klip agar tidak ada pengajuan yang terlewat.
5. **Audit Trail Aktivitas & Perubahan Status Otomatis**
   - Setiap pengajuan baru maupun perubahan status produksi terekam secara kronologis lengkap dengan waktu perubahan, catatan revisi, dan identitas pengurus yang terverifikasi sesi login (didukung *trigger* PostgreSQL `trg_copm_status_log`).
6. **Ekspor Laporan Excel (`.xlsx`) & Pengurutan Dinamis**
   - Mendukung ekspor data pengajuan beserta spesifikasi konten langsung ke format Microsoft Excel (`.xlsx`), filter berdasarkan status, serta pengurutan naik/turun (*ascending/descending*) pada setiap kolom tabel.
7. **Tampilan Detail Produksi & Akun Media (Baca-Saja)**
   - Halaman detail setiap pengajuan menampilkan penugasan tim (PIC utama), riwayat revisi, jadwal posting per akun, dan metadata file hasil final; halaman Akun Media menampilkan status aktif akun beserta ringkasan jadwal terhubung. Hak akses mengikuti sudut pandang pengguna yang sama.

---

## Arsitektur Basis Data & Teknologi

- **Backend:** PHP 8+ (PDO PostgreSQL)
- **Database:** PostgreSQL 15+ dengan skema relasional ternormalisasi **3NF** yang terdiri dari **13 tabel**:
  - Entitas Utama: `DIVISI`, `ANGGOTA`, `EVENT`, `COPM`
  - Subtipe Konten: `COPM_POSTER`, `COPM_VIDEO`, `COPM_CAPTION`
  - Produksi & Penjadwalan: `PENUGASAN`, `REVISI`, `JADWAL_POSTING`, `FILE_HASIL`, `AKUN_MEDIA`
  - Audit Log: `STATUS_LOG`
- **Frontend:** HTML5, Tailwind CSS, Vanilla JavaScript
- **Deployment:** Siap dijalankan secara lokal (XAMPP + PostgreSQL) maupun kontainer Docker (Render + Neon.tech)

---

## Struktur Direktori

```text
copm-ipb/
├── akun/
│   └── index.php            # Daftar akun media sosial & ringkasan jadwal terhubung (baca-saja)
├── auth/
│   ├── login.php            # Halaman autentikasi pengurus berdasarkan tabel ANGGOTA
│   └── logout.php           # Pembersihan sesi pengguna
├── config/
│   └── db.php               # Koneksi PDO PostgreSQL & deteksi otomatis BASE_URL
├── copm/
│   ├── create.php           # Form pengajuan permohonan publikasi baru
│   ├── delete.php           # Penghapusan pengajuan dengan proteksi hak akses divisi
│   ├── detail.php           # Detail pengajuan: penugasan, revisi, jadwal posting, & file hasil (baca-saja)
│   ├── edit.php             # Pembaruan data & transisi status produksi
│   ├── export_excel.php     # Generator file Microsoft Excel (.xlsx)
│   └── index.php            # Daftar pengajuan COPM, filter status, sort, & modal email
├── layout/
│   ├── footer.php           # Footer global aplikasi
│   └── header.php           # Navigasi utama & indikator hak akses divisi
├── log/
│   └── index.php            # Halaman Audit Trail aktivitas & riwayat status
├── sql/
│   ├── 01_ddl_schema_copm.sql
│   ├── 02_dml_insert_copm.sql
│   └── 03_testing_mission_objectives.sql
├── Dockerfile
├── README.md
└── index.php                # Dashboard ringkasan statistik & antrean prioritas
```

---

## Panduan Menjalankan Secara Lokal

1. **Siapkan Database PostgreSQL**
   - Buat database baru bernama `copm_ipb`.
   - Jalankan skrip `sql/01_ddl_schema_copm.sql` untuk membuat seluruh tabel, *constraint*, dan *trigger*.
   - Jalankan skrip `sql/02_dml_insert_copm.sql` untuk mengisi data awal divisi, pengurus, event, dan sampel pengajuan.
2. **Konfigurasi Koneksi PHP**
   - Pastikan ekstensi `pdo_pgsql` dan `zip` aktif pada `php.ini` di XAMPP.
   - Sesuaikan kredensial database pada `config/db.php` atau melalui *environment variables* (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).
3. **Jalankan Server & Uji Coba**
   - Simpan folder proyek di `htdocs/copm-ipb`, nyalakan Apache dan PostgreSQL, lalu akses `http://localhost/copm-ipb/auth/login.php`.
   - Contoh akun uji terdaftar:
     - **Tim Media (`DIV02`):** `raka.aditya@dummy.ac.id` / ID `A001`
     - **Divisi Pengaju (`DIV01`):** `bagas.prakoso@dummy.ac.id` / ID `A007`

---

## Tim Pengembang

**Kelompok 7 — Paralel 8**  
Program Studi Kecerdasan Buatan, Sekolah Sains Data, Matematika dan Informatika (SSMI)  
IPB University

- **Muhammad Aqilla Ramadhan** (`M0405251012`)
- **Muhammad Rizqi Kamil** (`M0405251038`)
- **Sekar Ayu Ramadhani** (`M0405251077`)