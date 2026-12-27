# System Development Documentation — Web Verifikasi Pertanggungjawaban (v5)

Dokumen ini menjelaskan arsitektur teknis, stack teknologi, struktur basis data, modul aplikasi, serta panduan pengembangan dan instalasi untuk proyek **Web Verifikasi Pertanggungjawaban**.

---

## 1. Gambaran Umum Sistem

**Web Verifikasi Pertanggungjawaban** adalah aplikasi web berbasis **Laravel** yang digunakan untuk mengelola:
1. **Verifikasi Dokumen Pertanggungjawaban** secara berjenjang dalam dua lembar pemeriksaan (**Lembar Verifikasi PPK** dan **Lembar Verifikasi PPSPM**).
2. **Manajemen Anggaran & Pengadaan (RKAKL)** meliputi pengelolaan RO/KRO, Revisi Anggaran, Validasi Void RO/KRO, Paket Pengadaan, dan Realisasi Pengadaan.
3. **Ekspor Dokumen** Lembar Verifikasi ke format **Word (`.docx`)** dan **Excel (`.xlsx`)** lengkap dengan specimen tanda tangan digital.

---

## 2. Stack Teknologi & Persyaratan Sistem

Berdasarkan `composer.json` dan `PANDUAN.md`:
- **Bahasa Pemrograman:** PHP `^8.3`
- **Framework:** Laravel `^13.17`
- **Ekstensi PHP Wajib:** `zip` (`ZipArchive` digunakan untuk menghasilkan file ekspor `.docx` dan `.xlsx` tanpa library eksternal tambahan).
- **Database:** MySQL / MariaDB (default konfigurasi Laragon: `DB_DATABASE=verifikasi`).
- **Frontend:** Blade Templates + Vite (`vite.config.js`, `package.json`).
- **Testing:** PHPUnit `^12.5.12`.

---

## 3. Peran Pengguna & Hak Akses

Sistem memiliki 5 peran utama dan 1 peran pengawas (*read-only*):

| Peran | Menu / Modul yang Diakses | Tugas Utama |
|---|---|---|
| **Bagian Anggaran** | Revisi Anggaran, Manajemen RKAKL | Menambah/mengubah RO/KRO, melakukan revisi nominal anggaran, mengajukan void RO/KRO. |
| **Staf PPK** | Paket Pengadaan, Realisasi Pengadaan, Lembar Verifikasi, Manajemen RKAKL, Administrasi (Jenis & Dokumen) | Mengelola paket & realisasi pengadaan, memeriksa kelengkapan dokumen PPK, mengunggah bukti, dan mengelola jenis/dokumen. |
| **PPK** | Lembar Verifikasi, Validasi Void RO/KRO | Menyetujui (`✓`) atau menolak/mengembalikan (`✗`) dokumen pada Lembar PPK, serta memvalidasi pengajuan void RO/KRO. |
| **Bendahara** | Pembayaran, Lembar Verifikasi, Administrasi (Jenis & Dokumen) | Mengelola pembayaran paket, memeriksa kelengkapan dokumen PPSPM (kolom BPP), mengunggah bukti, dan mengelola jenis/dokumen. |
| **PPSPM** | Lembar Verifikasi | Menyetujui (`✓`) atau menolak/mengembalikan (`✗`) dokumen pada Lembar PPSPM hingga status **Selesai**. |
| **Admin** | *(Read-only)* | Hanya melihat data tanpa melakukan perubahan. |

---

## 4. Alur Bisnis Utama

### A. Alur Verifikasi Pertanggungjawaban
```text
Staf PPK (Lembar PPK: cek + unggah bukti)
   │
   ▼
PPK (Lembar PPK: ✓ / ✗) ──[✗ Kembalikan + Alasan]──► Staf PPK
   │ [✓ Setujui]
   ▼
Bendahara (Lembar PPSPM: cek + unggah bukti)
   │
   ▼
PPSPM (Lembar PPSPM: ✓ / ✗) ──[✗ Kembalikan + Alasan]──► Bendahara
   │ [✓ Setujui & Selesaikan]
   ▼
Selesai
```

### B. Alur Anggaran & Pengadaan (v5)
1. **Manajemen RKAKL:** Bagian Anggaran / Staf PPK menambahkan RO/KRO (kode, nama, nominal).
2. **Revisi Anggaran:** Bagian Anggaran mencatat revisi ke-*N*, tanggal pengesahan, dan nominal sesudah; sistem otomatis memperbarui nominal RO/KRO serta Total Pagu paket terkait.
3. **Void RO/KRO:** Bagian Anggaran / Staf PPK mengajukan void dengan alasan → divalidasi oleh **PPK**. RO/KRO yang masih memiliki transaksi belum selesai tidak dapat diajukan void.
4. **Paket Pengadaan:** Staf PPK membuat/merevisi paket (1 RO/KRO maksimal 1 paket). *Simpan & Proses* meneruskan paket ke menu **Pembayaran** Bendahara.
5. **Realisasi Pengadaan:** Staf PPK menginput realisasi (nominal tidak boleh melebihi sisa pagu paket) → otomatis membuat pengajuan baru di **Lembar Verifikasi**.

---

## 5. Arsitektur Kode (`app/`)

### A. Controllers (`app/Http/Controllers/`)
- `AuthController.php` — Autentikasi login/logout pengguna.
- `DashboardController.php` — Menampilkan ringkasan **Proses** dan **Selesai** sesuai peran yang login.
- `PengajuanController.php` — Proses utama pengajuan, pemeriksaan checklist, unggah bukti, persetujuan, dan pengembalian.
- `ExportController.php` — Ekspor Lembar Verifikasi PPK & PPSPM ke `.docx` dan `.xlsx` beserta penyisipan gambar tanda tangan.
- `MasterController.php` — Manajemen *Jenis Pertanggungjawaban* dan *Master Dokumen* (menu Jenis & Dokumen).
- `ProfilController.php` — Pengelolaan akun dan unggah specimen tanda tangan (`ttd_path`).
- `RkaklController.php` — Manajemen data RO/KRO.
- `RevisiAnggaranController.php` — Pencatatan revisi anggaran dan riwayat perubahan nominal.
- `ValidasiVoidController.php` — Pengajuan dan validasi void RO/KRO oleh PPK.
- `PaketController.php` — Manajemen Paket Pengadaan dan tampilan Pembayaran Bendahara.
- `RealisasiController.php` — Input dan pemantauan Realisasi Pengadaan.

### B. Models (`app/Models/`)
- **Pengguna:** `User`
- **Master Data:** `JenisPertanggungjawaban`, `MasterDokumen`, `TemplateChecklist`
- **Verifikasi:** `Pengajuan`, `PengajuanChecklist`, `RiwayatVerifikasi`
- **Anggaran & Pengadaan:** `RoKro`, `RevisiAnggaran`, `RevisiAnggaranItem`, `PaketPengadaan`

---

## 6. Struktur Database (`database/migrations/`)

Urutan migrasi yang membangun skema database:
1. `0001_01_01_000000_create_users_table.php` — Tabel `users`, `password_reset_tokens`, `sessions`.
2. `0001_01_01_000001_create_cache_table.php` — Tabel cache Laravel.
3. `0001_01_01_000002_create_jobs_table.php` — Tabel queue jobs.
4. `2026_11_23_000001_tambah_peran_ke_users.php` — Penambahan kolom peran pada `users`.
5. `2026_11_23_000002_buat_tabel_master.php` — Tabel master jenis pertanggungjawaban, dokumen, dan template checklist.
6. `2026_11_23_000003_buat_tabel_pengajuan.php` — Tabel `pengajuan`, `pengajuan_checklist`, dan `riwayat_verifikasi`.
7. `2026_12_03_000004_perluasan_master_dan_pengajuan.php` — Perluasan kolom master dan pengajuan (seperti MAK/Kode, Pelaksana, dsb.).
8. `2026_12_08_000005_tambah_tanda_tangan_ke_users.php` — Penambahan kolom `ttd_path` pada `users` (disimpan di `storage/app/private/ttd`).
9. `2026_12_11_000006_modul_anggaran_dan_paket.php` — Tabel modul anggaran & pengadaan (`ro_kro`, `revisi_anggaran`, `revisi_anggaran_items`, `paket_pengadaan`, dll.).

---

## 7. Panduan Setup & Development Lokal

1. **Konfigurasi Environment:**
   Salin `.env.example` menjadi `.env` dan sesuaikan koneksi database:
   ```env
   DB_DATABASE=verifikasi
   VERIFIKASI_DIVISI="Balai Harta Peninggalan Medan"
   VERIFIKASI_BIDANG="Sub Bagian Umum"
   ```
2. **Instalasi Dependensi:**
   ```bash
   composer install
   npm install && npm run build
   ```
3. **Migrasi & Seeding Database:**
   ```bash
   php artisan key:generate
   php artisan migrate:fresh --seed
   ```
   *(Pastikan file `database/seeders/data/seed.json` tersedia untuk data awal 11 jenis pertanggungjawaban dan 63 dokumen).*
4. **Menjalankan Server Lokal:**
   ```bash
   php artisan serve
   ```
5. **Menjalankan Pengujian:**
   ```bash
   php artisan test
   ```

---

## 8. Akun Uji Default

Password untuk seluruh akun uji adalah `password`:
- **Staf PPK:** `staf@verifikasi.test`
- **PPK:** `ppk@verifikasi.test`
- **Bendahara:** `bendahara@verifikasi.test`
- **PPSPM:** `ppspm@verifikasi.test`
- **Bagian Anggaran:** `anggaran@verifikasi.test`
- **Admin (Read-Only):** `admin@verifikasi.test`

---

## 9. Keamanan Standar Pemerintahan, Audit Trail & DRP

### A. Penguatan Keamanan Aplikasi (BSSN / OWASP ASVS)
- **Rate Limiting Login:** `AuthController::login()` membatasi maksimal **5 percobaan gagal per 60 detik** per kombinasi `email + IP` dan mencatatnya ke log serta `audit_logs`.
- **Security Headers:** Middleware global `App\Http\Middleware\SecurityHeaders` menambahkan `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `X-Permitted-Cross-Domain-Policies`, `Content-Security-Policy`, serta `Strict-Transport-Security` di production/HTTPS.
- **Trusted Proxies:** Dikonfigurasi via `TRUSTED_PROXIES` di `.env` (kosong secara default).
- **Status Akun Aktif Real-Time:** Middleware `PastikanAkunAktif` (`aktif`) memaksa logout akun nonaktif; `AkunController::toggleAktif()` langsung menghapus sesi aktif di tabel `sessions` dan mereset `remember_token`.
- **Kebijakan Password & Ubah Password:** `Password::defaults()` mewajibkan minimal 10 karakter (huruf besar/kecil, angka, simbol). Pengguna dapat mengganti password mandiri di `/profil/password`.
- **Self-Hosted Assets & Hardening Upload:** `apexcharts.min.js` dan `gsap.min.js` disajikan lokal dari `public/js/`. Berkas PDF divalidasi *magic bytes* `%PDF-`, gambar TTD di-*re-encode* melalui GD untuk menghapus metadata EXIF, dan seluruh penyajian berkas menyertakan header `X-Content-Type-Options: nosniff`.

### B. Audit Trail & Integritas Data (SPBE / BPK)
- **Immutable Audit Log:** Tabel `audit_logs` (*append-only*) dicatat melalui `App\Services\AuditLogger::catat()`, menolak `update`/`delete` pada model `App\Models\AuditLog`, dan menyensor otomatis field sensitif (`password`, `_token`, dll.).
- **Halaman Log Audit Admin:** `/audit-log` (`AuditLogController@index`, *read-only*) dengan filter tanggal, pengguna, aksi, dan pencarian teks.
- **SoftDeletes:** Diaktifkan pada `PaketPengadaan`, `Penyedia`, `JenisPertanggungjawaban`, `MasterDokumen`, dan `TemplateChecklist`.

### C. Verifikasi Dokumen Cetak & DRP Backup
- **Verifikasi QR Code + Hash SHA-256:** Setiap dokumen `.docx` dari `/administrasi/{pengajuan}/cetak` menyertakan QR Code (`MiniQrPng`) menuju `/verifikasi-dokumen/{kode}` dan menyimpan `kode_verifikasi`, `hash_sha256`, serta `status_tte` (siap integrasi TTE BSrE). Halaman publik `/verifikasi-dokumen/{kode}` juga menyediakan uji integritas berkas `.docx`.
- **Backup & Restore DRP:**
  - **Backup terjadwal harian (02:00):** `php artisan drp:backup` (terjadwal di `routes/console.php`) mengarsipkan database + `storage/app/private`, mengenkripsi dengan **AES-256-CBC + HMAC-SHA256** (`DRP_BACKUP_KEY` atau `APP_KEY`) ke `storage/app/backups/ifpas-backup-*.enc`, dan menerapkan retensi otomatis (`--retensi=14`).
  - **Prosedur Restore:**
    ```bash
    php artisan drp:restore storage/app/backups/ifpas-backup-YYYYMMDD-His.enc
    ```
    Gunakan `--kunci=` jika memakai kunci kustom di luar `APP_KEY`. Untuk database MySQL/MariaDB, ekstrak `database/database.sql` atau impor dump sesuai kebutuhan operasional.
