# Web Verifikasi Pertanggungjawaban – Versi 3

Perubahan dari versi 2:

1. **Lembar Verifikasi** bisa diunduh dalam **Word (.docx)** dan **Excel (.xlsx)** dengan format seperti contoh Anda (lembar PPK dan lembar PPSPM).
2. **Staf PPK dan Bendahara** dapat **menambah dan menghapus jenis pertanggungjawaban** (yang 11 itu) beserta **daftar dokumennya** (menu *Jenis & Dokumen*).
3. **Dashboard** hanya memuat dua kotak, **Proses** dan **Selesai**, khusus untuk peran yang login (tahap pihak lain tidak ditampilkan).
4. **Hanya Staf PPK dan Bendahara yang mengunggah bukti.** PPK dan PPSPM hanya memberi **centang ✓ (diterima)** atau **silang ✗ (ditolak/dikembalikan)**.

## Yang TIDAK ada di zip

`database/seeders/data/seed.json` (hasil impor Excel: 11 jenis, 63 dokumen, 177 baris checklist) tidak disertakan. File itu sudah ada di proyek Anda; jangan dihapus. Bila hilang, ambil dari `Downloads\verifikasi-laravel\database\seeders\data\`.

## Cara pasang

1. Ekstrak zip. Salin folder **app, config, database, public, resources, routes** ke `C:\laragon\www\verifikasi`, pilih Replace/Timpa.
2. Pastikan `.env` berisi `DB_DATABASE=verifikasi` (bukan `db_simpadi`).
3. Di terminal VS Code (folder proyek):
   ```
   php artisan config:clear
   php artisan route:clear
   php artisan view:clear
   php artisan migrate:fresh --seed
   php artisan serve
   ```
   `migrate:fresh` **menghapus data uji lama** (aman untuk data contoh). Disarankan, karena pembagian dokumen per peran berubah (lihat bawah) sehingga pengajuan lama tidak cocok.
4. Ekspor Word/Excel memakai ekstensi **zip** PHP. Di Laragon biasanya sudah aktif. Cek dengan `php -m` (cari `zip`). Tidak perlu `composer require` apa pun.

Isi tetap pada lembar (Divisi, Bidang) bisa diubah di `config/verifikasi.php` atau lewat `.env`:
```
VERIFIKASI_DIVISI="Balai Harta Peninggalan Medan"
VERIFIKASI_BIDANG="Sub Bagian Umum"
```

## Pembagian peran pada dua lembar

| Lembar | Pengunggah bukti (cek + unggah) | Penyetuju (centang/silang) |
|---|---|---|
| Lembar Verifikasi **PPK** | Staf PPK (kolom *Staff PPK*) | PPK (kolom *PPK*) |
| Lembar Verifikasi **PPSPM** | Bendahara (kolom *BPP*) | PPSPM (kolom *PPSPM*) |

Alur tetap: Staf PPK → PPK → Bendahara → PPSPM → Selesai. Kembalikan = mundur satu tahap, alasan wajib.

**Catatan perubahan logika:** di versi 2 Bendahara memeriksa ulang daftar dokumen PPK. Sekarang Bendahara memegang daftar dokumen **PPSPM** (kolom BPP pada lembar PPSPM), sesuai contoh lembar Anda. Kolom *Verifikator* dan *BPG* pada lembar PPSPM dibiarkan kosong karena bukan peran di aplikasi (untuk paraf manual).

## Cara pakai

- **Staf PPK / Bendahara:** pilih hasil tiap dokumen (Ada / Tidak ada / Tidak berlaku), unggah bukti (PDF/JPG/PNG, maks. 5 MB), isi catatan bila perlu, lalu klik tombol kirim. *Simpan saja* menyimpan tanpa mengirim.
- **PPK / PPSPM:** klik ✓ (diterima) atau ✗ (ditolak) pada tiap dokumen. Bukti yang diunggah terlihat di kolom pengunggah (*Lihat bukti*). Setuju hanya bisa bila semua dokumen wajib bertanda ✓; bila ada ✗ pilih **Kembalikan** dan isi alasan. Centang/silang dan catatan ikut tersimpan saat keputusan diambil.
- **Unduh:** di halaman pengajuan, kartu *Unduh Lembar Verifikasi*: Excel (sheet PPK dan PPSPM) dan Word per lembar. Tanda pada kolom: `√` diterima/ada, `X` ditolak/tidak ada, `-` tidak berlaku, kosong belum diperiksa. Catatan pada lembar berisi alasan pengembalian dari riwayat.
- **Jenis & Dokumen** (menu hanya untuk Staf PPK dan Bendahara):
  - *Tambah jenis*: ketik nama, lalu isi dokumennya di halaman berikutnya (jenis tanpa dokumen belum bisa dipakai membuat pengajuan).
  - *Tambah/hapus dokumen* pada Lembar PPK atau Lembar PPSPM, tandai wajib/opsional.
  - Dokumen baru ikut muncul di pengajuan yang **belum selesai**; dokumen yang dihapus dilepas dari pengajuan yang belum selesai.
  - Bila jenis atau dokumen sudah tercatat di **pengajuan selesai**, ia **disembunyikan** (bukan dihapus) agar arsip lama tetap utuh.

## Pembaruan v5 (11 Des 2026): role Bagian Anggaran dan modul pengadaan

**Memasang dari v4:** salin isi zip (timpa), lalu `php artisan migrate` (data lama tetap). Lalu buat akun Bagian Anggaran:

```
php artisan user:buat "Bagian Anggaran" anggaran@verifikasi.test anggaran --password=password
```

(Untuk uji bersih dengan data contoh lengkap termasuk 3 RO/KRO: `php artisan migrate:fresh --seed`.)

Peran sekarang lima: **Bagian Anggaran, Staf PPK, PPK, Bendahara, PPSPM** (+ Admin hanya melihat).

| Peran | Menu |
|---|---|
| Bagian Anggaran | Revisi Anggaran, Manajemen RKAKL |
| Staf PPK | Paket Pengadaan, Realisasi Pengadaan, Lembar Verifikasi, Manajemen RKAKL, Administrasi (Jenis & Dokumen) |
| PPK | Lembar Verifikasi, Validasi Void RO/KRO |
| Bendahara | Pembayaran, Lembar Verifikasi, Administrasi (Jenis & Dokumen) |
| PPSPM | Lembar Verifikasi |

**Alur:**
1. **Manajemen RKAKL** (Anggaran/Staf PPK): tambah RO/KRO (kode, nama, nominal), ubah kode/nama.
2. **Revisi Anggaran** (Anggaran): isi *Revisi ke-N*, tanggal pengesahan, cari RO/KRO, isi nominal sesudah (sebelum terlihat otomatis). Simpan: nominal RO/KRO berubah dan riwayat sebelum/sesudah tercatat; Total Pagu paket ikut berubah otomatis.
3. **Void RO/KRO**: Anggaran/Staf PPK mengajukan dengan alasan → **PPK memvalidasi** (setuju atau tolak + alasan). Setelah disetujui RO/KRO tidak bisa dipilih untuk paket/realisasi baru dan tidak tampil di Pembayaran Bendahara; tetap tampil di Paket Pengadaan Staf PPK (berlabel Void) untuk pembaruan.
4. **Paket Pengadaan** (Staf PPK): Tambah / Revisi / Hapus. Isi: RO/KRO, Kode RUP, Nama Paket, Metode Pemilihan, Jenis Pengadaan, Waktu Pelaksanaan; Total Pagu otomatis dari RO/KRO. *Simpan & Proses* membuatnya tampil di **Pembayaran** Bendahara (RO/KRO, nominal, nama paket).
5. **Realisasi Pengadaan** (Staf PPK): tombol *Input Realisasi* → pilih paket, jenis, nomor, nominal sesuai bukti → otomatis menjadi pengajuan pada Lembar Verifikasi (Staf PPK → PPK → Bendahara → PPSPM). MAK terisi dari RO/KRO. Tiga kotak: Total Nilai Paket, Proses Realisasi (belum dibayar Bendahara), Total Realisasi (setelah Bendahara meneruskan). Kolom informasi: "Transaksi sedang diproses oleh PPK/Bendahara/PPSPM", "Realisasi telah selesai".

**Aturan yang saya tetapkan (karena dokumen tidak merinci):**
- Satu RO/KRO punya paling banyak satu paket.
- Nominal realisasi tidak boleh melebihi **sisa pagu paket** (pagu dikurangi realisasi sebelumnya).
- RO/KRO yang masih punya transaksi belum selesai tidak bisa diajukan void.
- Modul "Administrasi" Staf PPK = menu Jenis & Dokumen yang sudah ada (halaman dokumen terpotong di bagian ini).
- Bagian Anggaran tidak melihat Lembar Verifikasi.

## Pembaruan v4 (8 Des 2026)

**Cara memasang dari v3:** salin isi zip ke `C:\laragon\www\verifikasi` (timpa), lalu jalankan **`php artisan migrate`** (tanpa `fresh`, data Anda tetap aman). Migrasi baru menambah kolom `ttd_path` di tabel `users`.

1. **Font lebih besar.** Teks dasar 14 → 17 px, tabel, tombol, kolom isian, tombol ✓/✗, dan sidebar ikut diperbesar; warna teks abu-abu dipekatkan agar kontras. Ukuran masih bisa diubah lewat `Ctrl +` / `Ctrl -` di browser.
2. **Specimen tanda tangan.** Menu **Kelola Akun → Tanda Tangan Saya**: tiap pengguna mengunggah gambar tanda tangannya sendiri (PNG/JPG, maks 2 MB; PNG transparan paling bagus). Gambar muncul di:
   - **Word**: di atas nama pada kolom tanda tangan.
   - **Excel**: pada baris *Paraf & Tanggal*, di kolom peran masing-masing.

   Gambar hanya dicetak **setelah peran itu menyetujui** pengajuan; sebelum itu kolomnya kosong. Berkasnya disimpan di `storage/app/private/ttd` (tidak bisa dibuka lewat alamat publik). Dashboard menampilkan pengingat selama specimen belum diunggah.

**Uji:** login tiap peran → unggah specimen → jalankan skenario di bawah sampai Selesai → unduh Word/Excel, tanda tangan harus tampil pada peran yang sudah menyetujui.

**Syarat PHP:** ekstensi `zip` harus aktif (Laragon → klik kanan → PHP → Extensions → zip), kalau tidak unduhan Word/Excel error `Class "ZipArchive" not found`.

## Data tambahan pada pengajuan

Form *Pengajuan Baru* kini punya **MAK/Kode** dan **Pelaksana** (opsional). Dipakai pada lembar Word/Excel. Pelaksana kosong → Excel menulis "TERLAMPIR".

## Akun uji (password: `password`)

| Peran | Email |
|---|---|
| Staf PPK | staf@verifikasi.test |
| PPK | ppk@verifikasi.test |
| Bendahara | bendahara@verifikasi.test |
| PPSPM | ppspm@verifikasi.test |
| Admin (hanya melihat) | admin@verifikasi.test |
| Bagian Anggaran | anggaran@verifikasi.test |

## Skenario uji

1. Staf PPK → *Pengajuan Baru* (isi MAK dan Pelaksana) → buat.
2. Lembar PPK: pilih **Ada** pada semua dokumen, unggah bukti pada beberapa → **Kirim ke PPK**.
3. PPK: beri ✓ semua → **Setujui & teruskan ke Bendahara**. Coba juga ✗ pada satu dokumen lalu Setujui (harus ditolak), lalu **Kembalikan** dengan alasan (kembali ke Staf PPK, ✗ terlihat).
4. Bendahara: Lembar PPSPM, pilih **Ada** + unggah bukti → kirim ke PPSPM.
5. PPSPM: ✓ semua → **Setujui & selesaikan** → status **Selesai**.
6. Dashboard tiap peran: hanya kotak Proses dan Selesai milik peran itu.
7. Unduh Excel dan Word dari halaman pengajuan, bandingkan dengan contoh.
8. Staf PPK/Bendahara → *Jenis & Dokumen*: tambah jenis, tambah dokumen, hapus dokumen. PPK/PPSPM tidak melihat menu itu (akses langsung memberi 403).

## Catatan

- Semua file PHP lulus `php -l`, struktur tampilan sudah diperiksa, dan penulis Word/Excel diuji dengan data contoh lalu dirender ulang. Aplikasi penuh belum dijalankan di Laravel (tidak bisa dipasang di lingkungan pembuatnya). Bila ada error, kirim pesannya lengkap atau isi `storage/logs/laravel.log`.
- Berkas Excel/Word diuji di LibreOffice dan pembaca berkas lain, belum di Microsoft Office. Bila Excel/Word menampilkan peringatan "perbaiki berkas", kirim tangkapan layarnya.
- Untuk produksi: hapus akun contoh dan lindungi akses berkas unggahan.
