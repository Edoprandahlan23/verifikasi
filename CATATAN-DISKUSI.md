# Catatan Proyek: Web Verifikasi Pertanggungjawaban (PPK – PPSPM)

Dicatat: 2 Desember 2026
Stack: Laravel 13 + MySQL (Laragon) + VS Code
Sumber data: `Resume_Verifikasi_PPK_PPSPM_per_Jenis.xlsx`

---

## 1. Tujuan

Mengubah file Excel resume verifikasi menjadi website dengan **4 verifikator** (user) yang punya kewenangan berbeda. Verifikasi dilakukan bertahap dan saling berkaitan.

## 2. Keputusan alur (sudah final)

```
Staf PPK → PPK → Bendahara → PPSPM → Selesai
   ↑_________↑_________↑________|   (dikembalikan + alasan)
```

| Tahap | Peran | Tugas | Kewenangan |
|---|---|---|---|
| 1 | Staf PPK | Input pengajuan, upload dokumen, ceklis awal | Buat/edit pengajuan, kirim ke PPK. Tidak bisa menyetujui |
| 2 | PPK | Verifikasi checklist PPK | Setuju → Bendahara. Kembalikan → Staf PPK |
| 3 | Bendahara | Verifikasi tahap tengah | Setuju → PPSPM. Kembalikan → PPK |
| 4 | PPSPM | Verifikasi akhir (SPP, SPM, dll.) | Setuju → **Selesai**. Kembalikan → Bendahara |

Catatan penting:
- **PPSPM adalah verifikator terakhir** (sempat tertukar dengan Bendahara di rancangan awal, sudah dikoreksi).
- Setuju = maju satu tahap. Kembalikan = **mundur satu tahap**, alasan wajib diisi.
- Tahap 1 (Staf PPK) tidak bisa mengembalikan.
- Setuju diblokir bila masih ada dokumen wajib berstatus "Belum diperiksa" atau "Tidak ada".
- Riwayat verifikasi bersifat audit trail: hanya ditambah, tidak diubah/dihapus.

## 3. Temuan dari file Excel

- 11 jenis pertanggungjawaban: Honor Narasumber, Perjalanan Dinas Riil, Perjalanan Dinas Uang Muka, Transport Lokal, LS Kontraktual, LS Non-Kontraktual, LS Bendahara, UP, TUP, GUP, PTUP.
- Excel hanya berisi checklist **PPK** dan **PPSPM**. "LS Bendahara" adalah nama **jenis** pertanggungjawaban, bukan checklist peran Bendahara.
- Keputusan: Staf PPK, PPK, dan Bendahara memakai daftar set PPK; PPSPM memakai daftar set PPSPM. Kolom `dicek_bendahara` per item bisa dimatikan bila Bendahara tidak memeriksa item tertentu.
- Nama dokumen tidak seragam (contoh: "Sakter" vs "Satker", "Fotocopy" vs "Fotokopi"). Dirapikan dari 70 versi menjadi **63 dokumen unik**, total **177 baris checklist**. Jumlah per jenis sudah dicocokkan dengan sheet DAFTAR RESUME dan semuanya cocok.
- Sengaja tidak digabung karena bisa jadi beda dokumen: "Fotokopi Rekening Koran **Penyedia**" dan "Surat Perjanjian/Kontrak **Asli**".

## 4. Perubahan arah teknologi

- Awal: usulan Next.js + Supabase (skema PostgreSQL, sudah teruji alurnya di PostgreSQL 16).
- Berubah: Anda memilih **Laragon + VS Code**, maka diganti ke **Laravel + MySQL**. File `schema.sql` dan `seed.sql` versi PostgreSQL tidak dipakai lagi.
- Kode Laravel ditulis lengkap (migrasi, model, mesin alur, controller, tampilan, seeder). Sandbox tidak bisa memasang Laravel (Packagist diblokir), jadi kode **dicek sintaksnya saja** sebelum dikirim, lalu diuji langsung di komputer Anda.

## 5. File yang dihasilkan

| File | Isi |
|---|---|
| `verifikasi-laravel.zip` | Kode aplikasi + `PANDUAN.md` |
| `app/Services/AlurPengajuan.php` | Inti alur: buat pengajuan, setuju/kembalikan, validasi, riwayat |
| `app/Support/Peran.php` | Urutan tahap dan label peran |
| `app/Http/Controllers/PengajuanController.php` | Daftar, buat, detail, simpan checklist, proses |
| `database/seeders/data/seed.json` | 11 jenis + 63 dokumen + 177 baris checklist dari Excel |
| `resources/views/pengajuan/show.blade.php` | Halaman utama verifikasi |

## 6. Langkah setup yang sudah dijalankan

1. Laragon: **Menu → Quick app → Laravel**, nama `verifikasi`. Laragon otomatis membuat database **`verifikasi`** (jadi tidak perlu membuat `verifikasi_db`).
2. Folder proyek: `C:\laragon\www\verifikasi`, dibuka di VS Code lewat `code .` dari Terminal Laragon.
3. Folder `app`, `database`, `resources`, `routes` dari zip disalin ke proyek (replace).
4. `.env` diubah: `DB_CONNECTION=mysql`, `DB_DATABASE=verifikasi`, `DB_USERNAME=root`, password kosong, `APP_URL=http://verifikasi.test`, `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`. `APP_KEY` dipertahankan.
5. Perintah dijalankan:
   ```
   php artisan migrate:fresh --seed
   php artisan storage:link
   php artisan serve
   ```
   Migrasi dan seeding berhasil, server berjalan di `http://127.0.0.1:8000`.

## 7. Masalah yang muncul dan penyebabnya

| Masalah | Penyebab | Penanganan |
|---|---|---|
| Salah buka folder di VS Code (garis merah di `BuatUser.php`) | Yang terbuka folder ekstrak zip `verifikasi-laravel`, bukan proyek Laravel | Buka `C:\laragon\www\verifikasi` |
| `verifikasi.test` menampilkan "Index of /" berisi file XAMPP | XAMPP memakai port 80 lebih dulu | Matikan Apache dan MySQL XAMPP, lalu Stop All → Start All di Laragon. Alternatif: pakai `php artisan serve` |
| `Unknown database 'verifikasi'` (error 1049) | Port 3306 dijawab MySQL lain (XAMPP) yang tidak punya database ini; MySQL Laragon sedang mati | Stop MySQL XAMPP, Start All di Laragon, cek database lewat HeidiSQL |

Aturan praktis: **jangan menjalankan XAMPP dan Laragon bersamaan**, karena bentrok di port 80 dan 3306.

## 8. Akun uji coba (password semua: `password`)

| Peran | Email |
|---|---|
| Staf PPK | staf@verifikasi.test |
| PPK | ppk@verifikasi.test |
| Bendahara | bendahara@verifikasi.test |
| PPSPM | ppspm@verifikasi.test |
| Admin (hanya melihat) | admin@verifikasi.test |

Hapus akun contoh sebelum dipakai sungguhan. Tambah akun asli dengan:
```
php artisan user:buat "Nama Lengkap" email@instansi.go.id ppk
```

## 9. Skenario uji

1. Login Staf PPK → **Pengajuan Baru** → jenis **UP** → isi data → buat.
2. Ubah semua dokumen jadi **Ada** → **Simpan checklist** → **Kirim ke PPK**.
3. Login PPK → centang semua → **Setujui & teruskan ke Bendahara**.
4. Login Bendahara → coba **Kembalikan** tanpa alasan (harus ditolak), lalu dengan alasan (balik ke PPK).
5. PPK setujui ulang → Bendahara setujui → PPSPM setujui → status **Selesai**.
6. Cek tabel **Riwayat verifikasi** di bawah halaman pengajuan.

## 10. Status awal (sudah lewat, lihat bagian 12 untuk status terbaru)

- Laragon sudah di-Start (tombol berubah jadi **Stop**), HeidiSQL terbuka di Session manager.
- Langkah berikutnya saat itu: pastikan database `verifikasi` ada dan berisi tabel, lalu refresh `http://127.0.0.1:8000`.
- Bila database kosong: `php artisan migrate:fresh --seed` (di terminal baru, bukan yang menjalankan `serve`).

## 11. Rencana pengembangan berikutnya

- Halaman admin: kelola akun, checklist, dan kolom `dicek_bendahara`.
- Laporan dan ekspor Excel/PDF (pengganti file resume).
- Notifikasi ke verifikator berikutnya.
- Untuk produksi: akses berkas upload lewat route yang memeriksa login, ganti Tailwind CDN dengan build Vite, hapus akun contoh.

## 12. Catatan sesi lanjutan (Rabu, 2 Desember 2026)

### 12.1 Database akhirnya jalan
- HeidiSQL awalnya hanya menampilkan database `db_simpadi` (proyek lain: `activity_logs`, `documents`, `users`). Database `verifikasi` memang belum dibuat.
- Penanganan: buat database `verifikasi` (collation `utf8mb4_unicode_ci`) lewat klik kanan Laragon.MySQL → Create new → Database, atau tab **Query** (tab ketiga di HeidiSQL) dengan `CREATE DATABASE verifikasi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` lalu F9.
- Lalu `php artisan config:clear` dan `php artisan migrate:fresh --seed`.
- Peringatan: pastikan `.env` berisi `DB_DATABASE=verifikasi`. Bila terisi `db_simpadi`, `migrate:fresh` akan menghapus tabel proyek lain.
- Hasil: aplikasi tampil di `http://127.0.0.1:8000`, login Staf PPK berhasil, daftar pengajuan menampilkan 2 data uji (UP/001/2026 LS Bendahara berstatus Draft di Staf PPK; UP/002/2026 Honor Narasumber berstatus Dalam proses di PPK).

### 12.2 Pertanyaan yang masih terbuka
- Nomor **UP/002/2026** berjenis Honor Narasumber tetapi berawalan "UP". Perlu diputuskan: awalan nomor mengikuti jenis (misal HN) atau memang urutan umum.
- Skenario uji alur lengkap (PPK → Bendahara → PPSPM → Selesai, termasuk tolak tanpa alasan dan riwayat) belum dilaporkan hasilnya.

### 12.3 Permintaan tampilan
- Pengguna ingin tampilan mirip **Sistem Penomoran Surat BHP Medan** (`sps.batamen.com`): halaman login dengan kartu membulat dan latar gradasi, dashboard dengan sidebar navy, menu aktif kuning (#ffcc00), banner sambutan, kartu statistik. Ditambah **logo Pengayoman**.
- Dibuat: `login.blade.php` (login baru) dan `app.blade.php` (layout sidebar). Keduanya ada di paket `pembaruan-tampilan.zip`.
- Warna acuan: navy `#1b2150`, navy gelap `#121739`, kuning `#ffcc00`, latar `#f3f5fb`. Font: Plus Jakarta Sans.

### 12.4 Masalah logo tidak muncul (selesai dipahami)
- Gejala: `http://127.0.0.1:8000/images/logo-pengayoman.png` memberi 404.
- Penyebab: folder dibuat dengan nama **`image`** (tanpa "s") sedangkan kode memakai `images`. Terkonfirmasi lewat `dir public\images` ("path does not exist") dan tangkapan layar VS Code.
- Solusi: ganti nama folder `public\image` menjadi `public\images` (atau ubah kode menjadi `asset('image/...')`).
- File logo berlatar putih dengan kotak biru di tengah (148x184 px). Bila terlihat kurang rapi di login, perlu logo transparan atau pengaturan latar.

### 12.5 Status terakhir (sebelum batas pemakaian)
- Login baru dan layout baru sudah dikirim. Pengguna sudah melihat login berlogo di tab "Login | Web Verifikasi". **Layout sidebar belum dikonfirmasi** terpasang.
- Pengguna meminta: zip keseluruhan seperti sebelumnya dan pencatatan tiap diskusi, terutama menjelang batas pemakaian.
- Keterbatasan: kode aplikasi lengkap (zip `verifikasi-laravel.zip`) dibuat di percakapan lain berjudul "Website verifikasi bertahap" dan **tidak ada** di sesi ini, sehingga tidak bisa dikemas ulang di sini. Zip utuh tetap ada di percakapan itu. Sesi ini hanya mengemas file tampilan baru plus catatan.

### 12.6 Langkah berikutnya (urut prioritas)
1. Pasang `app.blade.php` ke layout lama, cek alamat menu (`php artisan route:list`) dan nama kolom peran (`peran` atau `role`).
2. Ubah isi **Beranda** menjadi banner sambutan + kartu statistik per tahap (Staf PPK, PPK, Bendahara, PPSPM, Selesai) bergaya sistem penomoran.
3. Rapikan halaman daftar pengajuan dan halaman verifikasi (tombol, badge status, tabel).
4. Jalankan skenario uji alur lengkap dan catat temuan.
5. Putuskan format nomor pengajuan per jenis.
6. Lanjut ke rencana bagian 11: halaman admin, laporan Excel/PDF, notifikasi.

### 12.7 Tips saat pindah percakapan
- Bila batas pemakaian habis, buka percakapan baru, lampirkan file catatan ini, dan tempel kode layout/halaman yang sedang dikerjakan (file `.blade.php` terkait). Itu cukup untuk melanjutkan tanpa mengulang.

## 13. Penulisan ulang seluruh aplikasi (Rabu, 2 Desember 2026, siang)

### 13.1 Permintaan
- Pengguna mengirim file asli (BuatUser, 3 migrasi, DatabaseSeeder, AuthController, DashboardController, PengajuanController) dan meminta seluruh aplikasi dibuat ulang dengan warna dan tampilan sistem penomoran surat.
- Zip lama ada di `Downloads\verifikasi-laravel` (folder app, database, resources, routes + PANDUAN.md).

### 13.2 Yang diketahui dari file yang dikirim
- Tabel: `users` (+`peran`, `aktif`), `jenis_pertanggungjawaban`, `master_dokumen`, `template_checklist` (set `ppk`/`ppspm`, `wajib`, `dicek_bendahara`), `pengajuan` (`tahap` 1-4, `status` draft|proses|dikembalikan|selesai), `pengajuan_checklist` (hasil belum|ada|tidak_ada|na), `riwayat_verifikasi` (keputusan setuju|tolak).
- Login memakai email + password + `aktif=true`; remember me memakai field `ingat`.
- **Nomor pengajuan diketik manual** oleh Staf PPK (validasi unik). Jadi "UP/002/2026" untuk Honor Narasumber hanya karena nomor diketik pengguna, bukan bug. Pertanyaan di 12.2 terjawab.
- Controller memanggil: `Peran::tahapDari()`, `Pengajuan::giliran($user)`, `$pengajuan->checklist()`, `jenis`, `pembuat`, `riwayat.pelaku`, `AlurPengajuan::buat()` dan `::proses()`. Flash message memakai kunci `ok` dan `error`.

### 13.3 Yang ditulis ulang
- `app/Models/*` (6 model), `app/Support/Peran.php`, `app/Services/AlurPengajuan.php`, `routes/web.php`, semua `resources/views/*`.
- File asli tidak diubah: BuatUser, 3 migrasi, DatabaseSeeder, 3 controller.
- `seed.json` tidak dikemas (isinya hasil impor Excel dan tidak ada di sesi ini). Harus tetap memakai file yang sudah ada di proyek.

### 13.4 Keputusan desain yang saya ambil (perlu dikonfirmasi pengguna)
- Status setelah dikembalikan = `dikembalikan` (berlaku di tahap tujuan); setelah tahap itu menyetujui kembali = `proses`.
- Riwayat `ke_tahap` = 5 menandakan selesai; kolom `tahap` pengajuan tetap 4 dengan status `selesai`.
- Baris checklist dibuat saat pengajuan dibuat: set PPK untuk staf_ppk, ppk, bendahara (bendahara hanya item `dicek_bendahara`), set PPSPM untuk ppspm.
- Setuju memeriksa hanya checklist milik peran yang sedang bertugas (item `wajib` tidak boleh "belum" atau "tidak_ada").
- Tailwind CDN dihapus; seluruh gaya ada di `layouts/app.blade.php` (navy #1b2150, kuning #ffcc00, font Plus Jakarta Sans).
- Tombol "Simpan checklist" dan tombol keputusan adalah dua form terpisah; checklist harus disimpan dulu.

### 13.5 Verifikasi yang sudah dilakukan
- Semua file PHP lulus `php -l` (PHP 8.3). Blade dan alur penuh belum dijalankan di sandbox karena Laravel tidak bisa dipasang; pengujian dilakukan di komputer pengguna.

### 13.6 Status terakhir
- Zip `verifikasi-laravel-v2.zip` dikirim bersama PANDUAN.md. Menunggu hasil pemasangan dan skenario uji dari pengguna.
- Langkah berikutnya: perbaiki error bila ada, uji skenario penuh, lalu halaman admin (kelola akun/checklist), laporan Excel/PDF, notifikasi.

## 14. Versi 3: lembar Word/Excel, kelola jenis, dashboard 2 kotak, unggah vs centang (Kamis, 3 Desember 2026)

### 14.1 Permintaan
- Pengguna melampirkan contoh `LEMBAR_VERIFIKASI_PPK_LS_NON.docx` (lembar PPK, kolom Staff PPK + PPK) dan `lembar_verf_ppspm_n_ppk.xlsx` (sheet PPSPM GUP dengan kolom BPP, Verifikator, BPG, PPSPM; sheet PPK GUP). Minta keluaran aplikasi seperti itu.
- Staf PPK dan Bendahara dapat menambah/menghapus jenis dokumen "yang 11 itu".
- Dashboard hanya dua kotak (Proses, Selesai), masing-masing peran melihat miliknya sendiri, tanpa tahap 1-4 pihak lain.
- Hanya Staf PPK dan Bendahara yang mengunggah bukti; PPK dan PPSPM hanya centang (diterima) atau silang (ditolak/dikembalikan).

### 14.2 Keputusan dan tafsiran saya (perlu dikonfirmasi pengguna)
- **"Jenis dokumen yang 11 itu"** ditafsirkan mencakup dua hal: menambah/menghapus **jenis pertanggungjawaban** DAN menambah/menghapus **dokumen pada daftar checklist** tiap jenis. Menu baru: Jenis & Dokumen (hanya staf_ppk dan bendahara, peran lain 403).
- **Bendahara = kolom BPP** pada lembar PPSPM. Maka pembagian baris checklist diubah: set `ppk` -> Staf PPK (unggah) + PPK (centang/silang); set `ppspm` -> Bendahara (unggah) + PPSPM (centang/silang). Bendahara tidak lagi memeriksa ulang set PPK (kolom `dicek_bendahara` kini tidak dipakai). Keputusan lama di bagian 3 digantikan.
- Kolom **Verifikator** dan **BPG** pada lembar PPSPM dibiarkan kosong (bukan peran di aplikasi).
- Pemetaan hasil: centang = `ada`, silang = `tidak_ada`. Tanda cetak: `√` diterima/ada, `X` ditolak/tidak ada, `-` tidak berlaku.
- **Dashboard:** Proses = pengajuan yang sedang di tahap peran itu. Selesai = pengajuan yang bagian peran itu sudah dirampungkan (sudah disetujui dan diteruskan; untuk PPSPM berarti tuntas). Admin melihat total.
- **Hapus** jenis/dokumen: dilepas dari pengajuan yang belum selesai; bila masih tercatat pada pengajuan selesai, dinonaktifkan (`aktif=false`) bukan dihapus. Dokumen baru ikut ditambahkan ke pengajuan yang belum selesai.
- Unggah bukti tidak diwajibkan (hasil "Ada" tanpa berkas tetap boleh).
- Centang/silang, unggah, dan catatan tersimpan bersama keputusan (satu form), tidak perlu menyimpan dulu. Tombol *Simpan saja* tersedia.
- Excel: sheet PPK lebih dulu, lalu PPSPM (mengikuti alur). Excel diatur muat satu halaman lebar A4.

### 14.3 Data baru
- Migrasi `2026_12_03_000004`: kolom `aktif` pada `jenis_pertanggungjawaban` dan `template_checklist`; kolom `mak` dan `pelaksana` pada `pengajuan`.
- `config/verifikasi.php`: Divisi dan Bidang tetap pada lembar (default Balai Harta Peninggalan Medan / Sub Bagian Umum).
- Nama pada tanda tangan: pejabat yang terakhir menyetujui pada pengajuan itu, atau akun aktif pertama dengan peran tersebut.

### 14.4 File baru/berubah
- Baru: `app/Services/KelolaMaster.php`, `app/Services/Export/{Terbilang,MiniXlsx,MiniSheet,LembarXlsx,LembarDocx,LembarData}.php`, `app/Http/Controllers/{MasterController,ExportController}.php`, `resources/views/master/{index,show}.blade.php`, `config/verifikasi.php`, migrasi 000004.
- Diubah: `Peran.php`, `AlurPengajuan.php`, `PengajuanController.php` (aturan unggah vs centang, simpan+keputusan satu form), `DashboardController.php`, `routes/web.php`, model Jenis dan Template, views layout/dashboard/create/show.
- Penulis Word/Excel dibuat tanpa library tambahan (hanya ekstensi zip PHP), sehingga tidak perlu `composer require`.

### 14.5 Verifikasi
- `php -l` lolos semua. Struktur Blade diperiksa dengan pengompil sederhana (0 masalah). Terbilang diuji 10 kasus. Word/Excel dibuat dengan data contoh, divalidasi (XML rapi, sel gabungan tidak tumpang tindih, terbaca openpyxl dan python-docx) dan dirender di LibreOffice, tampak sesuai contoh.
- Belum: dijalankan di Laravel sungguhan, dan dibuka di Microsoft Office.

### 14.6 Status terakhir
- Dikirim: `verifikasi-laravel-v3.zip` (+ PANDUAN.md di dalamnya), catatan ini, dan tiga contoh hasil unduhan. `seed.json` tidak dikemas (sudah ada di proyek pengguna).
- Pasang: salin app, config, database, public, resources, routes; `php artisan migrate:fresh --seed`.
- Menunggu: hasil pemasangan dan uji skenario; konfirmasi tafsiran 14.2.
- Berikutnya: halaman admin (kelola akun), notifikasi, laporan rekap, urutan dokumen (naik/turun) bila diperlukan.


## 15. Pembaruan v4 (8 Des 2026)

Konteks: v3 terpasang. Error yang dialami dan penyelesaiannya:
- `Unknown column 'aktif'` di /master dan /pengajuan/create: migrasi 000004 belum dijalankan → `php artisan migrate:fresh --seed`.
- `Class "ZipArchive" not found` saat unduh Word/Excel: ekstensi PHP `zip` belum aktif di Laragon. Setelah diaktifkan, server lama harus dimatikan (`taskkill /F /IM php.exe`) lalu `php artisan serve` dijalankan ulang. Pesan "PHP Language Server ... connection erroring" di VS Code akibat taskkill itu tidak berbahaya.
- Hasil: aplikasi berjalan, unduhan berfungsi, pengguna menyatakan "secara keseluruhan sudah bagus".

Permintaan baru:
1. "Belum ada specimen untuk tantatangan" → ditafsirkan sebagai **specimen tanda tangan** (bukan "tantangan"). Perlu dikonfirmasi pengguna bila maksudnya lain.
2. "Font terlalu kecil, tidak ramah mata minus" → semua ukuran font ×1,2 (minimum 15 px untuk teks kecil), kontrol (input 50 px, tombol ✓/✗ 44 px, sidebar 300 px) diperbesar, warna muted dipekatkan.

Keputusan desain specimen:
- Kolom `users.ttd_path` (migrasi 2026_12_08_000005). Model User bawaan tidak diubah; penulisan lewat `User::whereKey()->update()`.
- Berkas di disk `local` (`storage/app/private/ttd`), ditampilkan lewat rute terautentikasi `profil.ttd.gambar`; hanya pemilik yang melihat gambarnya sendiri.
- Hanya pemilik akun yang mengunggah/menghapus specimen miliknya.
- Dicetak hanya bila peran itu sudah menyetujui (ada riwayat `setuju`), memakai specimen akun yang menyetujui terakhir.
- Word: gambar sebaris di atas nama (maks 180×70 px). Excel: gambar ditempel pada baris Paraf & Tanggal di kolom peran (maks 80×54 px), tinggi baris 48 bila ada gambar.
- Ukuran gambar dibaca dengan `getimagesize` (tanpa ekstensi GD).
- Diuji: PNG transparan dan JPG di Word dan Excel; validasi python-docx/openpyxl dan render LibreOffice baik.

Belum dikonfirmasi: tampilan di MS Office, uji alur lengkap dengan specimen di Laravel.


## 16. Pembaruan v5: role Bagian Anggaran (11 Des 2026)

Masukan: PDF "website verifikasi pertanggungjawaban" (hasil scan 4 halaman, terpotong di modul Staff PPK poin "d"): permasalahan SPSE vs SAKTI, solusi sistem terintegrasi Anggaran, Staf PPK, PPK, Bendahara, PPSPM. Peran baru: **Bagian Anggaran** (modul Revisi Anggaran dan Manajemen RKAKL). Staf PPK punya 5 modul (Paket Pengadaan, Realisasi Pengadaan, Lembar Verifikasi PPK, Administrasi, Manajemen RKAKL). Bendahara punya Modul Pembayaran.

Keputusan pengguna (jawaban AskUserQuestion): bangun **seluruh sistem sekaligus**; **pengajuan dibuat dari Realisasi**; **tidak ada halaman lanjutan** dokumen (celah diisi asumsi).

Implementasi: tabel `ro_kro`, `revisi_anggaran`, `revisi_anggaran_item`, `paket_pengadaan`, kolom `pengajuan.paket_id` (migrasi 2026_12_11_000006). Layanan `KelolaAnggaran` (tambah, ubah, revisi, ajukan/validasi void), `KelolaPaket`; `AlurPengajuan::buat` menerima paket (cek RO/KRO aktif dan sisa pagu). Menu sidebar dibangun per peran. Void: Anggaran/Staf PPK ajukan, PPK validasi; RO/KRO void tidak bisa dipakai paket/realisasi baru dan disembunyikan dari Pembayaran Bendahara, tetap tampak di Paket Staf PPK.

Asumsi (mohon dikonfirmasi): satu paket per RO/KRO; blokir nominal melebihi sisa pagu; "Administrasi" = Jenis & Dokumen; hanya Anggaran yang mencatat revisi; revisi tidak perlu validasi PPK (hanya void); "Total Realisasi" dihitung saat pengajuan sudah lewat Bendahara; Anggaran tidak melihat Lembar Verifikasi; Bendahara hanya melihat paket (Pembayaran tidak mengubah paket).

Status uji: semua PHP lulus `php -l`, Blade lint 0 masalah. **Belum dijalankan di Laravel** (lingkungan pembuat tidak bisa memasang Laravel), jadi skenario penuh perlu diuji pengguna.
