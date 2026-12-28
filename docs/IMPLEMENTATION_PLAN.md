# Rencana Implementasi Revisi Mentor — IFPAS

Dokumen ini memetakan seluruh poin revisi mentor dari PDF **PERBAIKAN APLIKASI IFPAS (30 halaman)** terhadap kondisi codebase saat ini, lalu memecahnya menjadi **tahapan implementasi bertahap** yang aman dan terukur.

> **Status:** Draft rencana kerja (dikerjakan bertahap).
> **Sumber:** PDF *Perbaikan Aplikasi IFPAS* (Bagian A, Bagian B, Lampiran A.1, dan Lampiran B.1–B.4).

---

## 1. Ringkasan Celah (*Gap Analysis*) Kondisi Saat Ini vs Revisi

Yang **sudah tersedia** di codebase:
- Hierarki 7 level di `RoKro` (`program`, `kegiatan`, `kro`, `ro`, `komponen`, `subkomponen`, `akun`) dengan `parent_id` dan `sumber_dana`.
- Tabel rincian akun `ro_kro_detil` (`RoKroDetil`) dengan kolom `tipe` (`grup | subgrup | item`), `uraian`, `volume`, `satuan`, `harga_satuan`, `jumlah`, `keterangan`.
- Modul `RevisiAnggaran`, `RevisiAnggaranItem`, `ValidasiVoidController`, `PaketPengadaan`, `Pengajuan`, `PenyelesaianController`, `AdministrasiController`, dan `Terbilang`.

Yang **perlu diubah/dibangun baru**:
1. **RKAKL:** CRUD berjenjang per level (Program → Kegiatan → KRO → RO → Komponen → Sub Komponen → Akun Belanja & Detail) dengan **validasi sisa pagu parent**, **indikator balance interaktif** (`0` hijau / selisih merah), **rollup otomatis** dari detail ke atas, tombol `+` drill-down, dan **Filter RKA-K/L** berjenjang.
2. **Revisi Anggaran:** KPI Dashboard (Jumlah Revisi & Akumulasi Nilai), **Filter RKAKL cascading** + pilih **Akun Belanja & Detail Akun Belanja**, tabel **`Sebelum | Menjadi | Selisih`** (dengan kolom `Jumlah` & `Blokir`), tombol pop-up **`Akun/MAK Baru`** dan **`Hapus Akun/MAK`**.
3. **Void Akun/MAK:** Terhubung dari *Hapus Akun/MAK* pada Revisi Anggaran, KPI dashboard (`Jumlah Void Proses`, `Nilai Void Proses`, `Selesai`), alur tombol **`Proses`** → isi alasan → **`Void`** → validasi PPK → **`Sukses Void`**.
4. **Menu Tanda Tangan:** Dialihkan ke Admin *(perlu konfirmasi cakupan — lihat §4)*.
5. **Dashboard Staf PPK:** Kartu pohon **Struktur Anggaran** (`MAK 52/53/57/56/54,55,58`), **To Do List** + **Pencatatan Transaksi** + **Nilai Realisasi**, hapus baris *Antrean Perlu Tindakan*.
6. **Paket Pengadaan / RUP:** Relasi **multi-detail akun belanja** per paket (`paket_ro_kro_detil`), toggle **Pengadaan Dikecualikan** (sembunyikan Metode Pengadaan jika Ya), input **Bulan Awal–Akhir**, hapus **Jalur Pembayaran** & **Penyedia** dari form RUP, **pop-up Detail RUP** (tanggal penyusunan, history paket, nilai realisasi, **Print PDF**).
7. **Realisasi Pengadaan:** Entitas/pemisahan transaksi realisasi vs lembar verifikasi (bisa **1..N transaksi digabung ke 1 Lembar Verifikasi**, mis. GUP), **Nomor Transaksi auto-prefix 3 digit** (`GUP - 001`, `HN - 001`, dst. & nomor bisa dipakai ulang jika dihapus), **2 pertanyaan opsional** (perlu Lembar Verifikasi? perlu BAST/BAHP/BAP/Kwitansi?), **Hitung Rincian HPS + PPN 11% / Include PPN**, dan **cetak Nota Pembayaran `.pdf`**.
8. **Lembar Verifikasi:** KPI (`Semua Transaksi | Dalam Proses | Dikembalikan | Selesai`), **`+Pengajuan Baru`** multi-select transaksi yang belum punya Lembar Verifikasi.
9. **Menu Cetak BAST, BAHP, BAP:** Penyesuaian menu `Administrasi` + filter transaksi aktif dari pertanyaan opsional #2 + tombol *Tambah BAST/BAHP/BAP* khusus LS Kontraktual / LS Non Kontraktual.

---

## 2. Tahapan Implementasi

### Tahap 1 — Fondasi Data & Rollup RKAKL (`A.1` + `Lampiran A.1`)
**Tujuan:** Pengelolaan anggaran akurat sampai level Detail Akun Belanja dengan rollup otomatis dan validasi balance.

- [x] **1.1 Migrasi & Model RKAKL**
  - Tambah kolom pendukung di `ro_kro` bila perlu: `tahun_anggaran`, `ppk_id` (opsional, delegasi PPK), `pagu_blokir` (untuk kolom Blokir di Revisi Anggaran).
  - Tambah `pagu_blokir` (atau flag blokir) pada `ro_kro_detil` bila blokir dicatat per detail.
  - Tambah helper di `RoKro` / `KelolaAnggaran`: `sisaPaguUntukAnak()`, `hitungRollupKeAtas()`, `validasiBatasPaguInduk()`.
- [x] **1.2 Halaman CRUD Berjenjang RKAKL (Ala INAPROC/SIRUP)**
  - Rute & tampilan drill-down: Program → Kegiatan → KRO → RO → Komponen → Sub Komponen → Akun Belanja & Detail.
  - Setiap halaman level menampilkan: breadcrumb hierarki, **indikator balance interaktif** (total anak, selisih `0` hijau / negatif merah), tombol `+` menuju level anak, edit/hapus, dan **modal konfirmasi simpan**.
  - Validasi server-side & client-side: jika pagu anak > sisa pagu parent, tolak dengan pesan *"Nilai pagu ... tidak boleh melebihi pagu ... tersedia: Rp..."*.
- [x] **1.3 Form Akun Belanja & Sub-Detail Dinamis**
  - Tabel input inline di level Sub Komponen: Kode Akun, Nama Akun, Total otomatis, tombol `v` (Simpan & Tambah Detail), `*` (Tambah Keterangan Sub-detail/grup, mis. `>> Kab Asahan`), baris item (`Jumlah`, `Satuan`, `Harga Satuan`, `Total`, tombol `+`/`v`).
- [x] **1.4 Filter RKA-K/L di Dashboard Manajemen RKAKL**
  - Filter berjenjang `Program → Kegiatan → KRO → RO → Komponen` + tombol `Terapkan Filter` & `Reset Filter`.
  - Tombol `+` (expand) di setiap baris untuk melihat rincian hingga level Detail Akun Belanja.
- **Target File:** `app/Models/RoKro.php`, `app/Models/RoKroDetil.php`, `app/Services/KelolaAnggaran.php`, `app/Http/Controllers/RkaklController.php`, `resources/views/rkakl/*`, `routes/web.php`.
- **Verifikasi:** Feature test CRUD berjenjang, validasi melebihi pagu induk, rollup otomatis saat detail berubah.

---

### Tahap 2 — Revisi Anggaran & Void Akun/MAK (`A.2`, `A.3`, `A.4`)
**Tujuan:** Revisi anggaran berjalan terhubung langsung ke Detail Akun Belanja, dengan dukungan kolom Blokir, tambah akun baru, dan alur Void ke PPK.

- [x] **2.1 Migrasi Revisi & Void**
  - Tambah kolom di `revisi_anggaran_item`: `ro_kro_detil_id` (nullable), `jenis_perubahan` (`ubah | tambah | hapus`), `blokir_sebelum`, `blokir_sesudah`.
  - Tambah kolom pelacakan sumber revisi pada alur void (`revisi_id`, `void_nominal`, status `draft_dari_revisi` / `void_diajukan` / `void` / `ditolak`).
- [x] **2.2 Dashboard & Form Revisi Anggaran Baru**
  - KPI dashboard: **Jumlah Revisi** & **Total Pagu yang Direvisi (akumulasi)**.
  - Ganti pencarian kata kunci dengan **Filter RKAKL cascading** (`Program → Kegiatan → KRO → RO → Komponen`) → dropdown **Akun Belanja** → dropdown **Detail Akun Belanja** (mendukung sub-group seperti `>> Kab Asahan`).
  - Ubah tabel baris revisi menjadi: **`Akun/MAK | Semula (Jumlah, Blokir) | Menjadi (Jumlah, Blokir) | Selisih (Jumlah, Blokir)`** (naik = positif, turun = negatif).
  - Tambah tombol:
    - **`Akun/MAK Baru`**: pop-up filter berjenjang sampai Sub Komponen & Akun Belanja → form *Tambah Detail Akun* → saat *Simpan Revisi* otomatis masuk ke Manajemen RKAKL dan rollup.
    - **`Hapus Akun/MAK`**: pop-up filter berjenjang + pilih detail akun (menampilkan sisa pagu) → saat *Simpan Revisi* otomatis masuk ke antrean Menu Void Akun/MAK.
- [x] **2.3 Menu Void Akun/MAK**
  - KPI: **Jumlah Void Proses**, **Nilai Void Proses**, **Selesai**.
  - Tabel: `Revisi | Akun/MAK | Nominal | Tanggal | tombol "Proses"`.
  - Aksi **`Proses`**: buka detail + input alasan void → klik **`Void`** → masuk ke validasi PPK → setelah disetujui status menjadi **`Sukses Void`** (arsip tetap).
- [x] **2.4 Pemindahan Menu Tanda Tangan**
  - Pusatkan unggah/ganti/hapus specimen TTD di **Admin** (halaman Kelola Akun) dan catat ke `audit_logs`. User non-admin hanya *read-only* (atau disembunyikan dari sidebar Bagian Anggaran).
- **Target File:** `app/Models/RevisiAnggaran.php`, `app/Models/RevisiAnggaranItem.php`, `app/Services/KelolaAnggaran.php`, `app/Http/Controllers/RevisiAnggaranController.php`, `app/Http/Controllers/ValidasiVoidController.php`, `app/Http/Controllers/ProfilController.php`, `app/Http/Controllers/AkunController.php`, `resources/views/revisi/*`, `resources/views/void/*`.
- **Verifikasi:** Feature test ubah/tambah/hapus detail lewat revisi, rollup otomatis, dan alur void sampai disetujui PPK.

---

### Tahap 3 — Dashboard Staf PPK & Menu RUP / Paket Pengadaan (`B`, `B.1`, `Lampiran B.1–B.3`)
**Tujuan:** Paket pengadaan dapat mengambil beberapa detail akun belanja sekaligus dan menampilkan histori serta cetak PDF.

- [x] **3.1 Dashboard Beranda Staf PPK**
  - Baris atas: bagan pohon **Struktur Anggaran** (`Total Belanja Pengadaan` → `Barang/Jasa MAK:52`, `Modal MAK:53`, `Bantuan Sosial MAK:57`, `Hibah MAK:56`, `Lainnya MAK:54,55,58`).
  - Baris kedua: **To Do List** (proses, target 0 + tombol `Detail`), **Pencatatan Transaksi** (sudah diproses + tombol `Detail`), dan **Nilai Realisasi**.
  - Hapus baris **Antrean Perlu Tindakan**.
  - Halaman daftar *To Do List* & *Pencatatan Transaksi* dengan kolom: `Nomor Transaksi | Nomor Bukti | Tanggal Transaksi | Tanggal Pembukuan | Total Harga | Status | Detail`.
- [x] **3.2 Migrasi Multi-Detail Akun & Histori Paket**
  - Buat tabel pivot `paket_ro_kro_detil` (`paket_id`, `ro_kro_detil_id`, `pagu_alokasi`).
  - Tambah di `paket_pengadaan`: `dikecualikan` (boolean), `bulan_mulai`, `bulan_selesai`.
  - Buat tabel `paket_pengadaan_logs` untuk mencatat perubahan nama, pagu, waktu, dan komponen akun belanja (*History Paket*).
- [x] **3.3 Form & Daftar Paket Pengadaan (RUP)**
  - Dashboard KPI: jumlah Paket Pengadaan, total Nilai Paket Pengadaan.
  - Urutan form: `Kode RUP` → `Nama Paket` → `Jenis Pengadaan` → **`Anggaran`** (daftar seluruh Detail Akun Belanja dengan tombol `+` multi-select) → **`Pengadaan Dikecualikan`** (`Ya`/`Tidak`; jika `Ya`, sembunyikan Metode Pengadaan) → **`Pelaksanaan Kontrak`** (bulan Awal & Akhir).
  - Hapus kolom **`Jalur Pembayaran`** dan **`Penyedia`** dari form RUP.
  - Daftar RUP: `Kode RUP | Nama Paket (hyperlink) | Akun/MAK | Pagu | Jenis Pengadaan | Metode Pengadaan | Edit | Hapus`.
- [x] **3.4 Pop-up Detail RUP & Cetak PDF**
  - Menampilkan rincian detail akun belanja + pagu, waktu pelaksanaan, **Tanggal Penyusunan Paket**, **History Paket**, **Nilai Realisasi** (read-only), dan tombol **`Print` (PDF)**.
- **Target File:** `app/Models/PaketPengadaan.php`, `app/Services/KelolaPaket.php`, `app/Http/Controllers/PaketController.php`, `app/Http/Controllers/DashboardController.php`, `resources/views/dashboard*.blade.php`, `resources/views/paket/*`.
- **Verifikasi:** Feature test buat/edit paket multi-detail, toggle dikecualikan, pencatatan history paket, dan render PDF.

---

### Tahap 4 — Transaksi Realisasi, Nota Pembayaran PDF & Penggabungan Lembar Verifikasi (`B.2`, `B.3`, `Lampiran B.4`)
**Tujuan:** Pemisahan pencatatan Realisasi dari Lembar Verifikasi agar transaksi rutin (seperti GUP) bisa digabung, lengkap dengan penomoran otomatis dan Nota Pembayaran PDF.

- [x] **4.1 Migrasi Model Transaksi Realisasi**
  - Tambah kolom di `jenis_pertanggungjawaban`: `prefix_kode` (`GUP`, `HN`, `LSB`, `LSK`, `LSNK`, `PD/R`, `PD/UM`, `PTUP`, `TL`, `TUP`, `UP`), `aturan_filter_paket` (`semua | dikecualikan | perjadin | transport_lokal`).
  - Buat tabel `realisasi_transaksi` (bisa 1:1 atau N:1 ke `pengajuan`):
    - `nomor_transaksi` (auto-prefix 3 digit, mis. `GUP - 001`; slot yang dihapus dapat dipakai ulang)
    - `tanggal_transaksi`, `jenis_id`, `paket_id`, `penyedia_id`, `nama_transaksi`, `uraian`, `nominal`, `nomor_bukti`, `tanggal_bukti`
    - `pakai_hps` (bool), `mode_ppn` (`none | tambah_11 | include`), `rincian_json` (detail item HPS atau rincian langsung)
    - `perlu_lembar_verifikasi` (bool), `perlu_dokumen_bast` (bool), `pengajuan_id` (nullable FK)
- [x] **4.2 Form Tambah Realisasi Pengadaan**
  - Urutan: `Jenis Pertanggungjawaban` → `Paket/RUP` (dengan pencarian keyword & filter sesuai tabel aturan jenis) → `Nomor Transaksi` otomatis → `Nama Transaksi` → `Nominal Realisasi` (opsi **Hitung Rincian HPS** + **+PPN 11%** / *Include PPN*) → `Pelaksana/Penyedia` → `Nomor bukti/dokumen` → `Tanggal bukti/dokumen`.
  - **2 pertanyaan opsional** sebelum tombol **`Simpan dan Buat Nota`** aktif:
    1. *Apakah transaksi ini memerlukan Lembar verifikasi?* (`YA`/`TIDAK`)
    2. *Apakah transaksi ini memerlukan dokumen BAHP/BAST/BAP/Kwitansi?* (`YA`/`TIDAK`)
- [x] **4.3 Generator Nota Pembayaran (`.pdf`)**
  - Format sesuai Lampiran B.4 (hal. 29–30):
    - Mode **dengan HPS**: `No | Keterangan/Item | Jumlah | Satuan | Total | Keterangan`, `JUMLAH`, `PPN 11%` (jika aktif), `TOTAL`, `Terbilang` (*sudah termasuk pajak*).
    - Mode **tanpa HPS**: `No | Keterangan | Jumlah | Keterangan`, `TOTAL`, `Terbilang` (*sudah termasuk pajak*).
  - Engine PDF: gunakan **`barryvdh/laravel-dompdf`** agar hasil cetak presisi, konsisten antar perangkat, dan mudah diarsipkan/diverifikasi.
- [x] **4.4 Tabel Dashboard Realisasi Pengadaan**
  - Kolom: `Nomor Transaksi | Tanggal Transaksi | Jenis Transaksi | Nama Transaksi | Akun/MAK | Nominal | Status`.
  - Aksi: **`Detail`** (ke Lembar Verifikasi), **`Dok`** (pop-up data realisasi dengan `Edit` & `Nota`), **`Hapus`** (hapus + bebaskan nomor urut).
- [x] **4.5 Pembaruan Menu Lembar Verifikasi & `+Pengajuan Baru`**
  - KPI: `Semua Transaksi | Dalam Proses | Dikembalikan | Selesai`.
  - Form `+Pengajuan Baru` untuk menggabung transaksi yang dijawab **TIDAK** perlu lembar verifikasi: `Jenis Transaksi` → `Tanggal Transaksi` → `Nomor Transaksi` → `Pilih Transaksi` (**multi-select**) → `Nominal Realisasi` (terkunci, otomatis total terpilih) → `Kegiatan/Uraian` (`Akun/MAK` & `Pelaksana/Penyedia` otomatis terisi).
- **Target File:** `app/Models/RealisasiTransaksi.php` (baru), `app/Models/JenisPertanggungjawaban.php`, `app/Models/Pengajuan.php`, `app/Services/AlurPengajuan.php`, `app/Http/Controllers/RealisasiController.php`, `app/Http/Controllers/PengajuanController.php`, `resources/views/realisasi/*`, `resources/views/pengajuan/*`.
- **Verifikasi:** Feature test auto-numbering (termasuk reuse nomor setelah hapus), filter paket per jenis, pembuatan nota PDF, dan penggabungan multi-transaksi GUP ke 1 pengajuan.

---

### Tahap 5 — Menu Cetak BAST, BAHP, BAP (`B.9` + `B.2.d`)
**Tujuan:** Menyesuaikan menu Administrasi agar terintegrasi dengan jawaban opsional pada Realisasi.

- [x] Ubah label/navigasi **Administrasi** menjadi **Cetak BAST, BAHP, BAP**.
- [x] Default menampilkan transaksi dengan `perlu_dokumen_bast = true`.
- [x] Tambahkan tombol **`Tambah BAST/BAHP/BAP`** khusus untuk transaksi jenis **LS Kontraktual** dan **LS Non Kontraktual** yang sebelumnya dijawab `TIDAK`.
- **Target File:** `app/Http/Controllers/AdministrasiController.php`, `resources/views/administrasi/*`, `resources/views/layouts/app.blade.php`.
- **Verifikasi:** Feature test filter transaksi BAST dan penambahan manual khusus LSK/LSNK.

---

## 3. Item Belum Dirinci di PDF (Menunggu Revisi Lanjutan)

Pada halaman 9 PDF revisi, poin berikut belum memiliki rincian:
- `c) Modul PPK`
- `d) Modul Bendahara`
- `e) Modul PPSPM`

---

## 4. Keputusan Arsitektur (Terkunci)

1. **Menu Tanda Tangan:** Dipusatkan di **Admin** (Kelola Akun); user non-admin tidak dapat mengunggah/mengubah TTD sendiri (*separation of duties* + jejak `audit_logs`).
2. **Engine PDF:** Menggunakan **`barryvdh/laravel-dompdf`** untuk cetak **Detail RUP** dan **Nota Pembayaran**.
3. **Nomor Transaksi saat Hapus:** Menggunakan **isi celah terkecil** (mis. `001`, `003` → `002`) **khusus** untuk transaksi yang belum masuk tahap verifikasi/selesai; tetap memakai `SoftDeletes` dan tercatat di `audit_logs`.
4. **Urutan Pengerjaan:** Dimulai dari **Tahap 1 (RKAKL)** sebagai fondasi data untuk Tahap 2–5.
