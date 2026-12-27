# Web Verifikasi Pertanggungjawaban

Aplikasi web berbasis **Laravel 13** untuk mengelola verifikasi dokumen pertanggungjawaban secara berjenjang, manajemen anggaran RKAKL, paket & realisasi pengadaan, hingga penyelesaian dan pencetakan dokumen administrasi.

---

## Fitur Utama

- **Verifikasi Pertanggungjawaban Berjenjang**
  Pemeriksaan dokumen dalam dua lembar berpasangan (**Lembar Verifikasi PPK** dan **Lembar Verifikasi PPSPM**), lengkap dengan unggah bukti, catatan persetujuan/pengembalian, dan riwayat verifikasi.
- **Manajemen Anggaran (RKAKL)**
  Pengelolaan hierarki RO/KRO, pencatatan **Revisi Anggaran** dengan pembaruan pagu otomatis, serta pengajuan dan validasi **Void RO/KRO** oleh PPK.
- **Paket Pengadaan, Realisasi & Penyedia**
  Pembuatan paket pengadaan berbasis akun RKAKL, master data penyedia, pemantauan pembayaran Bendahara, serta input realisasi yang otomatis membuat pengajuan verifikasi.
- **Penyelesaian & Cetak Dokumen Administrasi**
  Pencatatan dan finalisasi penyelesaian pengajuan beserta log perubahan, serta pencetakan dokumen administrasi (`.docx`).
- **Ekspor Dokumen Native (`.docx` & `.xlsx`)**
  Ekspor Lembar Verifikasi PPK dan PPSPM ke format Word dan Excel lengkap dengan penyisipan specimen tanda tangan digital tanpa library eksternal tambahan (berbasis `ZipArchive`).
- **Manajemen Akun & Master Data**
  Pengelolaan akun pengguna beserta status aktif/nonaktif, specimen tanda tangan pribadi, serta master jenis pertanggungjawaban dan template checklist dokumen.

---

## Alur Verifikasi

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
Selesai ──► Penyelesaian & Administrasi (Cetak Dokumen)
```

---

## Peran Pengguna

| Peran | Kode (`Peran.php`) | Tanggung Jawab Utama |
| :--- | :--- | :--- |
| **Bagian Anggaran** | `anggaran` | Mengelola RO/KRO, mencatat revisi anggaran, dan mengajukan void RO/KRO. |
| **Staf PPK** | `staf_ppk` | Mengelola paket & realisasi pengadaan, master penyedia, jenis/dokumen, serta memeriksa & mengunggah bukti pada Lembar PPK. |
| **PPK** | `ppk` | Menyetujui atau mengembalikan pengajuan pada Lembar PPK dan memvalidasi pengajuan void RO/KRO. |
| **Bendahara** | `bendahara` | Memantau pembayaran paket, mengelola jenis/dokumen, serta memeriksa & mengunggah bukti pada Lembar PPSPM. |
| **PPSPM** | `ppspm` | Menyetujui atau mengembalikan pengajuan pada Lembar PPSPM hingga selesai. |
| **Admin** | `admin` | Mengelola akun pengguna dan memantau data aplikasi. |

---

## Tech Stack & Prasyarat

- **PHP:** `^8.3` (wajib mengaktifkan ekstensi `zip` / `ZipArchive`)
- **Framework:** Laravel `^13.17`
- **Database:** MySQL / MariaDB atau SQLite
- **Frontend:** Blade Templates, Tailwind CSS v4, Vite 8
- **Testing:** PHPUnit `^12.5`

---

## Instalasi Lokal

1. **Clone repository & masuk ke direktori proyek**
   ```bash
   git clone -b dev-phase https://github.com/Edoprandahlan23/verifikasi.git
   cd verifikasi
   ```

2. **Install dependency PHP & Node.js**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi database (`DB_*`) di file `.env`.

4. **Migrasi & build aset**
   ```bash
   php artisan migrate --seed
   npm run build
   ```

5. **Jalankan server pengembangan**
   ```bash
   composer run dev
   ```
   *(Atau jalankan `php artisan serve` dan `npm run dev` secara terpisah.)*

---

## Pengujian

Jalankan seluruh test suite atau filter spesifik menggunakan Artisan:

```bash
php artisan test
php artisan test --filter=ProcurementEndToEndTest
```

---

## Dokumentasi

- [AGENTS.md](AGENTS.md) — Aturan kerja & efisiensi konteks untuk coding agent.
- [CODEBASE_MAP.md](CODEBASE_MAP.md) — Peta indeks file, route, model, service, dan fungsi utama.
- [docs/SYSTEM_DEVELOPMENT.md](docs/SYSTEM_DEVELOPMENT.md) — Arsitektur teknis, skema database, dan alur bisnis.
- [docs/PANDUAN.md](docs/PANDUAN.md) — Panduan penggunaan aplikasi.
- [docs/DESIGN.md](docs/DESIGN.md) — Pedoman desain UI/UX.
- [docs/TOKEN_STRATEGY.md](docs/TOKEN_STRATEGY.md) — Strategi penghematan token dan pemeliharaan peta kodebase.
