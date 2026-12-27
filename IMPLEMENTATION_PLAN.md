# Implementation Plan — Pembaruan Aplikasi Manajemen Anggaran & Pengadaan (DIPA / RKKL / RUP / Verifikasi)

Dokumen ini merupakan hasil sintesis transkrip sesi *walkthrough* dan *review* aplikasi manajemen anggaran serta pengadaan (rekaman `20261214_095442.aac`, durasi 49 menit 26 detik). Seluruh kebutuhan fitur, restrukturisasi alur kerja, perubahan UI/UX, aturan validasi antar-peran, dan perbaikan *bug* disusun ke dalam rencana implementasi bertahap.

---

## Ringkasan Perubahan Utama

| Area / Modul | Perubahan Inti | Prioritas |
| :--- | :--- | :--- |
| **Navigasi & Menu** | Penataan ulang struktur menu menjadi `Manajemen`, `Pengadaan`, dan `Administrasi` sesuai urutan alur kerja. | Tinggi |
| **Dashboard (`Beranda`)** | Akumulasi otomatis dari data input, pemisahan statistik *Transaksi Aktif* vs *Selesai*, serta indikator warna pada widget *Posisi Peran*. | Tinggi |
| **Manajemen RKKL & Revisi** | Input lump sum untuk akun `51`, dropdown *searchable* KRO/MAK untuk `52`/`53`, hapus skema perkalian satuan, serta auto-format ribuan dan audit *catatan* pada revisi. | Tinggi |
| **RUP** | Filter khusus akun `52` & `53`, pertahankan 6 metode pemilihan, hapus form kontrak/pencairan/pembayaran dari RUP. | Tinggi |
| **Realisasi Pengadaan** | Sumber data dari paket RUP, layout *split* kiri–kanan (Sisa Pagu real-time), tambah field wajib `Nama Transaksi`, auto-format nominal. | Tinggi |
| **Kelengkapan Dokumen & Lembar Verifikasi** | Upload non-mandatory & *auto-save*, sinkronisasi aktual lintas peran, panel riwayat *collapsible*, serta aturan ketat PPK/Bendahara/PPSPM. | Kritis |
| **Administrasi (Cetak Dokumen)** | Modul independen untuk cetak Word (`.docx`) `BAHP`, `BAST`, `BAP / Kuitansi Pembayaran` dengan terbilang otomatis, *backdate*, dan generate Nomor SPS. | Sedang |
| **Penyelesaian** | Menu terpisah di bawah `Lembar Verifikasi` untuk pencatatan nomor administratif pasca-validasi PPSPM. | Selesai |
| **Perbaikan Bug & Error Handling** | Tangani *500 Server Error* pada proses upload/submit dan validasi format file secara bersih. | Kritis |

---

## Fase 1: Restrukturisasi Navigasi & Dashboard (`Beranda`)

### 1.1 Struktur Menu Utama
Susun ulang sidebar/navigasi aplikasi agar mencerminkan alur kerja aktual dan memisahkan master data dari transaksi:

- [ ] **Menu `Manajemen`** (menggantikan pengelompokan lama "Anggaran" / "Administrasi" untuk master data):
  1. `Manajemen RKKL`
  2. `Master Penyedia`
  3. `Jenis Dokumen Verifikasi` (dipindah ke `Manajemen` sebagai database master jenis dokumen verifikasi)
  4. `Kelola Akun` (termasuk pengelolaan tanda tangan digital pengguna)
- [ ] **Menu `Pengadaan`** (diurutkan sesuai siklus transaksi):
  1. `RUP` (Rencana Umum Pengadaan — menggantikan label "Paket Pengadaan")
  2. `Realisasi Pengadaan`
  3. `Lembar Verifikasi`
  4. `Penyelesaian` (menu baru di bawah `Lembar Verifikasi`, dipindah keluar dari `RUP`)
- [ ] **Menu `Administrasi` (Cetak BAST, BAHP, BAP / Kuitansi Pembayaran)**:
  - Diposisikan terpisah dari `Jenis Dokumen Verifikasi` di `Manajemen` dan bersifat independen dari proses `Lembar Verifikasi`.

### 1.2 Dashboard (`Beranda`)
- [ ] **Akumulasi Otomatis Pagu DIPA**: Pastikan seluruh angka ringkasan anggaran di dashboard dihitung otomatis dari data yang diinput pada `Manajemen RKKL` (bukan input manual), sehingga totalnya selalu cocok dengan pagu DIPA.
- [ ] **Pemisahan Panel Statistik Transaksi**:
  - **Panel Kiri (`Data Proses / Transaksi Aktif`)**: Menampilkan jumlah transaksi yang sedang berjalan beserta `Nilai Transaksi Aktif` (contoh: Rp 1.000.000).
  - **Panel Kanan (`Data Selesai / Akumulasi Realisasi`)**: Menampilkan jumlah transaksi selesai dan total nilai realisasi (contoh: 50 transaksi selesai).
  - **Transisi Status**: Saat **PPSPM** menyelesaikan validasi akhir, transaksi harus otomatis keluar dari panel *Aktif* (nilai aktif berkurang/menjadi `0` jika tidak ada antrean) dan masuk ke akumulasi panel *Selesai*.
- [ ] **Widget `Posisi Peran Anda dalam Siklus`**:
  - Tampilkan alur berurutan: `Staf PPK -> PPK -> Bendahara -> PPSPM`.
  - Terapkan pembedaan warna status untuk peran yang sedang login (misalnya: Bendahara dapat melihat antrean masuk dari PPK dan penerusan ke PPSPM dengan warna status yang jelas).

---

## Fase 2: Modul `Manajemen RKKL`, `Revisi Anggaran`, dan `RUP`

### 2.1 Manajemen RKKL
- [ ] **Belanja Pegawai (Akun `51`)**:
  - Sediakan input **totalan langsung (*lump sum*)** tanpa rincian gaji, tukin, atau uang makan (pembayaran gaji dikelola terpisah).
  - Data akun `51` tetap disimpan di RKKL agar total pagu DIPA sesuai, namun dikecualikan dari modul `RUP`.
- [ ] **Belanja Barang (Akun `52`) & Belanja Modal (Akun `53`)**:
  - Pada modal/form `Tambah`, sediakan **dropdown/select *searchable*** untuk memilih `KRO` dan `Kode Anggaran / MAK` dari database hasil impor Excel (misalnya ketik `523` memunculkan `5231`, atau `522141` untuk *Belanja Sewa*).
  - Hapus skema perkalian `unit × kegiatan × satuan`. Pengguna cukup mengisi **nama detail item** (misalnya `"sewa kendaraan"`) dan **total nominal langsung**, karena realisasi dilakukan dengan memotong total pagu secara bertahap.
- [ ] **Hierarki & Aksi Tombol**:
  - Baris induk (misalnya `"Layanan Perkantoran"`) bersifat *read-only* sebagai agregasi otomatis dari item detail di bawahnya.
  - Edit baris yang sudah terisi menggunakan tombol **`Simpan`** (cegah duplikasi baris baru); tombol **`Tambah`** hanya digunakan untuk menambah baris baru.
  - Tombol **`Detail`** menampilkan seluruh KRO/item penyusun angka induk tersebut.

### 2.2 Revisi Anggaran
- [ ] **Alur Revisi Baru**: Pengguna membuat `Revisi Baru` (nomor urut revisi & tanggal), lalu memilih item/kata kunci anggaran yang direvisi (contoh: belanja bahan dari `25.000.000` menjadi `20.000.000`).
- [ ] **Auto-Format Pemisah Ribuan**: Input nominal harus otomatis memformat pemisah ribuan dengan titik (contoh: `20.000.000`) secara *real-time* saat diketik untuk mencegah kesalahan jumlah nol.
- [ ] **Field `Catatan` (Opsional)**: Tambahkan kolom catatan tidak wajib di bawah nominal revisi untuk mencatat pergeseran dana (misalnya `"-5 juta dipindah ke..."`) sebagai *audit trail*.
- [ ] **Propagasi Otomatis**: Menyimpan revisi harus langsung memperbarui nominal terbaru di `Manajemen RKKL` (terlihat pada tampilan `Detail`) dan otomatis tersinkron ke modul Staf PPK / `RUP`.

### 2.3 Modul `RUP` (Rencana Umum Pengadaan)
- [ ] **Sumber Data Terfilter**: Tarik data RKKL khusus untuk akun **`52` dan `53`** (kecualikan akun `51`).
- [ ] **Field yang Dipertahankan**:
  - `Kode RUP`
  - `Nama Paket`
  - `Metode Pemilihan` (6 opsi: `e-Purchasing`, `Pengadaan Langsung`, `Penunjukan Langsung`, `Seleksi`, `Tender`, `Tender Cepat`)
  - `Nilai Pagu`
  - `Waktu Pelaksanaan` (Rentang Tanggal/Bulan Mulai – Selesai, misalnya Januari–Desember)
- [ ] **Field yang Dihapus dari Form RUP**:
  - Hapus `Jenis Kontrak`, `Dokumen Kontrak & Pencairan`, serta `Pembayaran (LS/dll)` dari form RUP dan pindahkan pencatatannya ke modul `Penyelesaian`.

---

## Fase 3: Modul `Realisasi Pengadaan`

- [ ] **Sumber Data Paket**: Ambil daftar paket dari modul **RUP** yang sudah diumumkan (bukan langsung dari baris mentah RKKL), karena nama paket RUP sudah terpetakan ke kode MAK/anggaran (misalnya `522141` / `5201`).
- [ ] **Layout *Split* Kiri–Kanan**:
  - Sisi kiri: Form pemilihan paket RUP dan detail pengajuan.
  - Sisi kanan: Tampilkan **Sisa Pagu / Sisa Anggaran** terbaru secara otomatis dan *real-time* saat paket RUP dipilih.
- [ ] **Field Input Realisasi**:
  - `Jenis Pertanggungjawaban` (misalnya `LS Non-Kontraktual` / `LS Bendahara`)
  - `Nomor Pengajuan` (misalnya `LS-100`)
  - **`Nama Transaksi`** *(field baru wajib)*: Input ringkas yang menjelaskan transaksi spesifik (contoh: `"Pembayaran WiFi bulan Januari"`) agar transaksi dengan paket RUP panjang atau nominal sama mudah dibedakan.
  - `Nominal Realisasi`: Terapkan **auto-format pemisah ribuan** dengan titik saat diketik.
  - `Pelaksana / Penyedia`: Dropdown *searchable* yang mengambil data dari `Master Penyedia`.
- [ ] **Daftar Transaksi**: Tampilkan seluruh transaksi realisasi pada menu `Realisasi Pengadaan`, termasuk transaksi yang berstatus selesai.

---

## Fase 4: Modul `Kelengkapan Dokumen` & `Lembar Verifikasi`

### 4.1 Tampilan Tabel & UI Lembar Verifikasi
- [ ] **Kolom `Nama Transaksi`**: Tambahkan kolom `Nama Transaksi` pada tabel daftar verifikasi (di sebelah `Jenis` dan `Nominal`) agar verifikator mudah mengenali tiap pengajuan.
- [ ] **Panel Riwayat Status *Collapsible***:
  - Panel ringkasan status/riwayat verifikasi dari peran sebelumnya di bagian atas halaman dibuat berbentuk **dropdown / *collapsible*** (tertutup secara *default*, dapat dibuka saat dibutuhkan).
  - Lembar verifikasi aktif milik peran yang sedang login tetap terbuka permanen di bagian bawah agar halaman tidak terlalu panjang.

### 4.2 Upload Non-Mandatory, Auto-Save, & Sinkronisasi Lintas Peran
- [ ] **Upload Opsional di Staf PPK**: Pada tahap **Staf PPK**, field unggah dokumen (seperti Kuitansi bermaterai, Faktur Pajak, SSP, Fotokopi NPWP) bersifat **opsional / tidak wajib terisi semua** saat klik `Simpan`, karena dokumen pajak/pembayaran sering dipegang oleh Bendahara.
- [ ] **Auto-Save saat Upload**: Begitu file selesai diunggah pada salah satu baris dokumen, sistem langsung menyimpannya otomatis dan memunculkan tombol `Lihat` tanpa perlu klik tombol simpan terpisah.
- [ ] **Validasi Format File**: Tolak unggahan yang formatnya tidak sesuai dengan pesan error yang jelas di UI (cegah *crash* atau *500 Server Error*).
- [ ] **Sinkronisasi Aktual Antar-Peran**:
  - Dokumen yang sudah diunggah oleh Staf PPK otomatis tampil terisi (menampilkan tombol `Lihat`) di tampilan **Bendahara**.
  - Dokumen yang masih kosong di Staf PPK tetap memunculkan tombol `Upload` di tampilan **Bendahara**.
  - Saat **Bendahara** mengunggah dokumen yang sebelumnya kosong, lembar verifikasi di tampilan **Staf PPK dan PPK harus otomatis ikut ter-update** menggunakan data aktual terbaru.

### 4.3 Aturan Validasi Peran Verifikator

| Peran | Dokumen Kosong | Ada Item Ditandai `Salah` (`X`) | Semua Item `Benar` | Aturan Tombol & Aksi |
| :--- | :--- | :--- | :--- | :--- |
| **PPK** | Boleh lanjut dengan **pop-up konfirmasi** (*"Data ini kosong, apakah mau diteruskan?"* → `Ya`: teruskan ke Bendahara; `Tidak`: kembalikan ke Staf PPK). | **Tidak bisa** diteruskan ke Bendahara; wajib dikembalikan ke Staf PPK. | Dapat disetujui & diteruskan ke Bendahara. | Mengikuti status kelengkapan & tanda verifikasi. |
| **Bendahara** | Bisa melengkapi via tombol `Upload`. Saat klik `Simpan dan Teruskan ke PPSPM` jika masih ada yang kosong, muncul **pop-up konfirmasi/informasi** serupa. | **Tidak bisa** diteruskan ke PPSPM; kembalikan ke tahap sebelumnya. | Dapat diteruskan ke PPSPM. | Tombol `Upload` aktif untuk dokumen yang belum terisi. |
| **PPSPM** | **Tidak diperbolehkan** ada dokumen kosong. | Tombol `Validasi dan Selesaikan` **nonaktif/mati**. PPSPM hanya dapat klik **`Kembalikan ke Bendahara`** (tidak langsung ke Staf PPK). | Tombol `Kembalikan ke Bendahara` **hilang/nonaktif** dan tombol `Validasi dan Selesaikan` **aktif**. | Validasi akhir memindahkan transaksi dari panel *Aktif* ke *Selesai* di Dashboard dan memunculkannya di modul `Penyelesaian`. |

---

## Fase 5: Modul `Administrasi` & Modul `Penyelesaian`

### 5.1 Modul `Administrasi` (Alat Bantu Cetak Dokumen)
- [ ] **Sumber Data & Independensi**: Menampilkan seluruh daftar transaksi yang sudah diinput di `Realisasi Pengadaan`, dan **tidak memblokir** proses di `Lembar Verifikasi`.
- [ ] **Pemilihan Jenis Dokumen**: Staf PPK dapat memilih dokumen yang akan dicetak melalui *checkbox*/kolom per transaksi:
  - `BAHP` (Berita Acara Hasil Pekerjaan)
  - `BAST` (Berita Acara Serah Terima)
  - `BAP` / `Kuitansi Pembayaran` (Berita Acara Pembayaran)
- [ ] **Auto-Fill, Terbilang, & Penomoran**:
  - Tarik otomatis nominal angka (contoh: `1.000.000`), konversi **terbilang otomatis** (contoh: `"Satu Juta Rupiah"`), serta data penyedia ke dalam template Word.
  - Sediakan pemilih tanggal yang mendukung **tanggal mundur (*backdate*)**.
  - Sediakan aksi **generate Nomor SPS** sebelum klik **`Cetak Word (.docx)`**.

### 5.2 Modul `Penyelesaian`
- [x] **Lokasi & Pemicu Data**: Ditempatkan di menu `Pengadaan` tepat di bawah `Lembar Verifikasi`; hanya menampilkan transaksi/paket yang telah lolos validasi akhir **PPSPM**. Dapat diakses juga dari tombol `Buka Penyelesaian` pada detail pengajuan selesai dan kartu dashboard.
- [x] **Form Pencatatan Administratif**: Melalui tombol `Catat Administrasi` / `Ubah Administrasi`, tersedia input **opsional (non-mandatory)** untuk:
  - `Nomor Kontrak` (+ tanggal)
  - `BST` (jika ada) (+ tanggal)
  - `Nomor SPP` (+ tanggal)
  - `Nomor SPM` (+ tanggal)
  - `Nomor SP2D` (+ tanggal)
- [x] **Data per Transaksi & Audit**: Nomor/tanggal disimpan pada transaksi (`pengajuan`), bukan paket, sehingga antar transaksi dalam satu paket tidak saling menimpa. Setiap perubahan mencatat pengguna dan waktu pembaruan.
- [x] **Validasi & Pemisahan Kewenangan**:
  - Nomor dan tanggal harus diisi berpasangan; tanggal tidak boleh di masa depan dan harus berurutan (`kontrak <= BAST`, `kontrak <= SPP <= SPM <= SP2D`).
  - Kontrak/SPK, BAST, dan SPP diisi oleh Staf PPK/PPK; SPM oleh PPSPM; SP2D oleh Bendahara. Field di luar kewenangan bersifat read-only di modal dan ditolak server (403) bila dikirim.
- [x] **Sinkronisasi Cetak BAST & Penjaga BAP**:
  - Cetak BAST oleh Staf PPK/PPK menyimpan nomor/tanggal BAST ke transaksi; peran lain hanya dapat mencetak ulang data BAST yang sudah tercatat.
  - BAP/Kuitansi hanya dapat dicetak setelah transaksi selesai divalidasi PPSPM dan nomor SPP, SPM, SP2D lengkap.
  - BAHP/BAST yang dicetak sebelum transaksi selesai diberi penanda `DOKUMEN BELUM FINAL`; nomor dokumen unik per jenis antar transaksi.
  - Redaksi BAHP/BAST tidak menyebut "Kontrak/SPK" bila nomor/tanggal kontrak belum diisi.

### 5.3 Ditunda ke Fase Berikutnya (Penyelesaian & Administrasi)
- [ ] **Status Pembayaran Terpisah**: Status pembayaran (`SPP`/`SPM`/`SP2D`/`Lunas`) di luar status verifikasi, beserta dashboard realisasi berbasis SP2D.
- [ ] **Restrukturisasi Alur Pencatatan**: Pencatatan SPP/SPM/SP2D mengikuti urutan proses kementerian (sebelum/saat verifikasi), bukan hanya setelah PPSPM menyatakan selesai.
- [ ] **Riwayat Perubahan & Finalisasi**: Audit log per field (nilai lama/baru, pengguna, waktu) dan mekanisme finalisasi/lock data penyelesaian.
- [ ] **Unggah Bukti Scan**: Lampiran scan dokumen administrasi (SPP/SPM/SP2D/BAST) pada transaksi.
- [ ] **Nominal SP2D & Rekonsiliasi**: Pencatatan nominal SP2D dan rekonsiliasi pembayaran per termin.
- [ ] **Snapshot & Cetak Ulang**: Menyimpan snapshot data dokumen saat dicetak, penomoran otomatis, dan alur cetak ulang yang terdokumentasi.
- [ ] **Peran Auditor/Pimpinan**: Akses read-only khusus untuk auditor/pimpinan.
- [ ] **Verifikasi Manual Data Lama Multi-Pengajuan**: Migrasi hanya menyalin data administrasi paket bila paket memiliki tepat satu pengajuan; paket dengan beberapa pengajuan perlu verifikasi manual.

---

## Fase 6: Perbaikan Bug Teknis & QA Checklist

### 6.1 Perbaikan Bug yang Ditemukan saat Walkthrough
- [ ] **Investigasi & Perbaiki *500 Server Error* pada Upload/Submit**:
  - Periksa *error* 500 saat proses klik nomor / unggah dokumen di `Lembar Verifikasi`.
  - Periksa *error* 500 pada modul terkait lainnya (disebutkan saat *walkthrough* pada alur "tes waris" / "permohonan baru" saat unggah/submit).
  - Pastikan seluruh endpoint upload mengembalikan kode HTTP `400`/`422` dengan pesan validasi yang ramah pengguna apabila ekstensi atau ukuran file tidak valid.

### 6.2 Daftar Uji Verifikasi Akhir (QA)
- [ ] Total pagu `Manajemen RKKL` (akun `51` + `52` + `53`) sama persis dengan akumulasi di Dashboard `Beranda`.
- [ ] Akun `51` tersimpan di RKKL tetapi tidak muncul di daftar `RUP`.
- [ ] Revisi anggaran otomatis memformat titik ribuan, menyimpan catatan opsional, dan memperbarui nominal di `Detail` RKKL serta `RUP`.
- [ ] Memilih paket di `Realisasi Pengadaan` langsung menampilkan sisa pagu di panel kanan dan mewajibkan `Nama Transaksi`.
- [ ] Upload di Bendahara otomatis memperbarui status dokumen pada tampilan Staf PPK dan PPK.
- [ ] Aturan pop-up konfirmasi PPK/Bendahara dan penguncian tombol PPSPM berjalan sesuai matriks validasi.
- [ ] Transaksi yang diselesaikan PPSPM berpindah dari statistik *Aktif* ke *Selesai* di Dashboard dan masuk ke daftar `Penyelesaian`.
- [ ] Cetak `.docx` di `Administrasi` menghasilkan nominal, terbilang, tanggal (*backdate*), dan Nomor SPS dengan benar.
