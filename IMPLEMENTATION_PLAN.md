# Implementation Plan: Sistem Procurement & Realisasi Anggaran Kementerian (Lengkap)

## Goal Description
Mengembangkan proyek **Web Verifikasi Pertanggungjawaban (v5)** menjadi sistem **Procurement & Realisasi Anggaran Kementerian/Lembaga (APBN)** yang komprehensif, akuntabel, dan selaras dengan regulasi keuangan negara Indonesia untuk 5 peran utama:
1. **Manajer Anggaran** (`anggaran` / Bagian Anggaran)
2. **Staff PPK** (`staf_ppk`)
3. **PPK** (`ppk` — Pejabat Pembuat Komitmen)
4. **Bendahara** (`bendahara` — Bendahara Pengeluaran)
5. **PPSPM** (`ppspm` — Pejabat Penandatangan Surat Perintah Membayar)

---

## Hasil Riset Mendalam: Regulasi & Standar Proses Kementerian (APBN)

Berdasarkan riset terhadap regulasi dan praktik operasional Satuan Kerja (Satker) Kementerian/Lembaga di Indonesia:
- **PMK No. 62 Tahun 2023** (*Perencanaan Anggaran, Pelaksanaan Anggaran, serta Akuntansi dan Pelaporan Keuangan*): mengatur siklus DIPA, komitmen (kontrak/keputusan), mekanisme pembayaran (**LS, UP, TUP, GUP, GUP Nihil**), dokumen pembayaran (**SPBy, SPP, SPM, SP2D**), TTE, serta SLA pengujian PPSPM (**maks. 2 hari kerja** untuk UP/TUP, **4 hari kerja** untuk GUP, **5 hari kerja** untuk LS).
- **Perpres No. 16 Tahun 2018 jo. Perpres No. 12 Tahun 2021** (*Pengadaan Barang/Jasa Pemerintah*): mengatur tahapan persiapan pengadaan (KAK/Spesifikasi Teknis, RAB, **HPS**, RUP), pemilihan penyedia, pelaksanaan kontrak (**Termin/Progress Billing**, **Adendum Kontrak** maksimal +10% / pemberian kesempatan & denda keterlambatan), **BAST Termin / PHO / FHO**, serta **Retensi 5%** untuk masa pemeliharaan.
- **Ketentuan Perpajakan Instansi Pemerintah (PMK 58/59 Tahun 2022 & PMK terkait)**: Bendahara/Instansi Pemerintah wajib memungut/memotong pajak atas pengadaan:
  - **PPN (11%)**: dipungut jika nilai transaksi > **Rp1.000.000** (bukan pembayaran dipecah) dan rekanan PKP (KAP-KJS `411211-910`).
  - **PPh Pasal 22 (Barang)**: dipungut jika pembayaran > **Rp2.000.000** (di luar PPN), tarif **1,5%** (ber-NPWP) atau **3%** (tanpa NPWP) (KAP-KJS `411122-9xx`).
  - **PPh Pasal 23 (Jasa/Sewa/Katering)**: **tanpa batas minimal**, tarif **2%** (ber-NPWP) atau **4%** (tanpa NPWP) (KAP-KJS `411124-100`).
  - Penyetoran dicatat melalui **Kode Billing** dan **NTPN (Nomor Transaksi Penerimaan Negara)** serta e-Bupot Unifikasi.
- **Arsitektur Modul SAKTI Kemenkeu**: mengintegrasikan 4 pilar utama dalam satu *single database*: **Modul Penganggaran**, **Modul Komitmen**, **Modul Pembayaran**, dan **Modul Bendahara** agar pagu DIPA mengunci komitmen dan mencegah *pagu minus*.

### Alur End-to-End Procurement & Realisasi Anggaran Kementerian

```mermaid
flowchart TD
    A["1. Penganggaran (Manajer Anggaran)<br/>DIPA/RKAKL (RO/KRO), Target RPD, Revisi & Void"] --> B["2. Persiapan Pengadaan (Staff PPK & PPK)<br/>KAK, HPS, Kode RUP, Paket Pengadaan"]
    B --> C["3. Kontrak & Penyedia (Staff PPK & PPK)<br/>Master Penyedia (NPWP/PKP/Bank), SPK/Kontrak, Adendum"]
    C --> D["4. Pelaksanaan & Serah Terima (Staff PPK & PPK)<br/>Progress Termin, BAST Termin / PHO / FHO, Retensi 5%, Denda"]
    D --> E{"Jalur Pembayaran?"}
    E -->|LS Langsung| F1["Verifikasi PPK & Penerbitan SPP-LS<br/>(Staff PPK input nomor + Lembar PPK -> PPK setuju)"]
    E -->|UP / TUP / GUP| F2["Penerbitan SPBy & Pembayaran Kas UP<br/>(Bendahara: Potong Pajak PPN/PPh, Billing, NTPN, BKU)"]
    F1 --> G["Verifikasi Bendahara (Lembar PPSPM / Pajak)<br/>& Pengujian PPSPM (SLA 2/4/5 Hari Kerja)"]
    F2 --> G
    G --> H["Penerbitan SPM & Pencairan SP2D (KPPN)<br/>Realisasi Selesai, Kartu Pengawasan & Laporan (LRA / LPJ)"]
```

---

## Peta Cakupan Fitur Lengkap vs Kondisi Saat Ini

| Pilar Modul | Fitur Standar Kementerian | Peran Utama | Status |
|---|---|---|---|
| **1. Penganggaran (RKAKL)** | Manajemen RO/KRO, Revisi Anggaran, Void RO/KRO (Validasi PPK), Monitoring Serapan Anggaran | Manajer Anggaran, PPK | ✅ Sudah Ada |
| **1. Penganggaran (Lanjutan)** | Rencana Penarikan Dana (RPD) Bulanan/Triwulanan & Kartu Pengawasan Pagu (Pagu vs Komitmen vs Realisasi vs Sisa per RO/KRO) | Manajer Anggaran | ⬜ Belum (Task 7) |
| **2. Pra-Kontrak & Penyedia** | Master Penyedia/Rekanan (NPWP, status PKP, No. Rekening, Bank), Dokumen KAK/Spek Teknis & HPS (validasi Nilai Kontrak ≤ HPS ≤ Pagu) | Staff PPK, PPK | ⬜ Belum (Task 3) |
| **3. Manajemen Kontrak** | Kode RUP, Jalur Pembayaran (LS & UP/GU), Input Nomor Kontrak/BAST/SPP/SPM/SP2D | Staff PPK | ✅ Sudah Ada |
| **3. Manajemen Kontrak (Lanjutan)** | Jadwal **Termin (Progress Billing)**, **Adendum Kontrak** (perubahan nilai ≤ 10% / perpanjangan waktu), **Retensi 5%**, **BAST PHO & FHO**, & Perhitungan Denda Keterlambatan | Staff PPK, PPK | ⬜ Belum (Task 4) |
| **4. Verifikasi & Pencairan** | Lembar Verifikasi PPK & PPSPM berjenjang, Unggah Bukti, Alasan Pengembalian, Specimen TTD, Ekspor Word/Excel | Staff PPK, PPK, Bendahara, PPSPM | ✅ Sudah Ada |
| **4. Verifikasi (Lanjutan)** | Tracking **SLA Pengujian** (PMK 62/2023: 2/4/5 hari kerja), Nomor Dokumen Kontrak/SPP/SPM/SP2D tampil di Lembar Verifikasi & Ekspor Word/Excel | Semua Peran | ⬜ Belum (Task 7 & 8) |
| **5. Perpajakan Bendahara** | Kalkulator otomatis DPP, **PPN 11%**, **PPh 22 (1,5%/3%)**, **PPh 23 (2%/4%)**, input **Kode Billing**, **NTPN**, Bukti Potong, dan Nilai Bersih Transfer ke Rekanan | Bendahara | ⬜ Belum (Task 5) |
| **6. Kas & Uang Persediaan** | Manajemen Saldo **UP / TUP / GUP / GUP Nihil**, pencatatan **SPBy**, **Buku Kas Umum (BKU)**, dan Rekap **LPJ Bendahara** | Bendahara, PPK | ⬜ Belum (Task 6) |
| **7. Pelaporan & Audit** | Laporan Realisasi Anggaran (LRA) per RO/KRO, Daftar Kontrak & Status Pencairan, Rekap Pajak (Export Excel), dan Log Audit Aktivitas | Manajer Anggaran, PPK, Bendahara, PPSPM | ⬜ Belum (Task 8) |

---

## Keputusan Desain (Confirmed)

1. **Penamaan Role:** Role `anggaran` di database tetap dipertahankan (secara fungsi sama dengan **Manajer Anggaran**), tidak perlu mengubah slug database.
2. **Input Nomor Dokumen:** Seluruh input nomor dokumen (Kontrak/SPK, BAST, SPP, SPM, SP2D) dilakukan oleh **Staff PPK**.
3. **Jalur Pembayaran:** Mendukung mekanisme pembayaran **LS (Langsung ke Rekanan)** dan **UP/GU (Uang Persediaan melalui Bendahara)**, dengan perluasan dukungan **TUP** dan **GUP Nihil** pada modul Kas Bendahara.

---

## Roadmap & Proposed Changes (Bertahap)

### Task 1: Penyelarasan Role & Dashboard Monitoring Serapan Anggaran — ✅ Selesai
#### [MODIFY] `app/Http/Controllers/DashboardController.php` & `resources/views/dashboard_anggaran.blade.php`
- [x] Mempertahankan slug role `anggaran` (tanpa mengubah skema `users`).
- [x] Menambahkan ringkasan monitoring serapan anggaran (**Total Pagu RKAKL**, **Total Nilai Paket**, **Proses Realisasi**, **Total Realisasi Selesai**) pada dashboard `anggaran`.

---

### Task 2: Perluasan Data Procurement & Jalur Pembayaran (`LS` & `UP/GU`) — ✅ Selesai
#### [NEW] `database/migrations/2026_12_13_000007_tambah_field_procurement_dan_pencairan.php`
- [x] Menambahkan kolom pada tabel `paket_pengadaan`: `jalur_pembayaran` (`LS` / `UP/GU`), `nama_penyedia`, `nomor_kontrak`, `tanggal_kontrak`, `nomor_bast`, `tanggal_bast`, `nomor_spp`, `tanggal_spp`, `nomor_spm`, `tanggal_spm`, `nomor_sp2d`, `tanggal_sp2d`.
#### [MODIFY] `app/Http/Controllers/PaketController.php`, `app/Services/KelolaPaket.php`, `resources/views/paket/form.blade.php`, & `resources/views/paket/pembayaran.blade.php`
- [x] Menambahkan pilihan **Jalur Pembayaran (`LS` / `UP/GU`)** serta input nomor Kontrak, BAST, SPP, SPM, SP2D pada form **Staff PPK**.
- [x] Menampilkan kolom **Jalur** (`LS` / `UP/GU`) pada daftar **Pembayaran** Bendahara.

---

### Task 3: Master Penyedia (Vendor/Supplier) & Pra-Kontrak (KAK & HPS) — ✅ Selesai
#### [NEW] `database/migrations/2026_12_14_000008_buat_tabel_penyedia_dan_hps.php`
- [x] Membuat tabel `penyedia`: `id`, `nama`, `npwp` (nullable), `is_pkp` (boolean), `alamat`, `nama_bank`, `nomor_rekening`, `atas_nama_rekening`, `kontak`.
- [x] Menambahkan kolom pra-kontrak pada `paket_pengadaan`: `penyedia_id` (FK nullable), `nilai_hps` (decimal), `nilai_kontrak` (decimal), `jenis_kontrak` (`Lumsum`, `Harga Satuan`, `Gabungan`, `Terima Jadi`, `Kontrak Payung`).
#### [NEW] `app/Models/Penyedia.php`, `app/Http/Controllers/PenyediaController.php`, & `resources/views/penyedia/`
- [x] CRUD Master Penyedia (dikelola oleh **Staff PPK** & dapat dilihat PPK/Bendahara/PPSPM/Admin).
#### [MODIFY] `app/Http/Controllers/PaketController.php` & `app/Services/KelolaPaket.php`
- [x] Validasi aturan pengadaan pemerintah: `nilai_hps <= totalPagu` dan `nilai_kontrak <= nilai_hps`.
- [x] Pilihan relasi Penyedia (otomatis mengisi `nama_penyedia`).

---

### Task 4: Manajemen Pelaksanaan Kontrak (Termin, Adendum, Retensi 5%, PHO/FHO, Denda) — ⬜ Belum
#### [NEW] `database/migrations/2026_12_14_000009_buat_tabel_termin_dan_adendum.php`
- [ ] Membuat tabel `paket_termin`: `paket_id`, `termin_ke`, `uraian`, `persentase_fisik`, `nominal_tagihan`, `potongan_retensi` (5% jika konstruksi/pemeliharaan), `denda_keterlambatan`, `jenis_bast` (`Termin`, `PHO`, `FHO`), `nomor_bast`, `tanggal_bast`, `pengajuan_id` (FK nullable), `status`.
- [ ] Membuat tabel `paket_adendum`: `paket_id`, `adendum_ke`, `nomor_adendum`, `tanggal_adendum`, `jenis_perubahan` (`Nilai`, `Waktu`, `Lingkup`, `Pemberian Kesempatan`), `nilai_sebelum`, `nilai_sesudah`, `tanggal_selesai_baru`, `alasan`, `disetujui_ppk_at`.
#### [NEW] `app/Models/PaketTermin.php`, `app/Models/PaketAdendum.php`, `app/Http/Controllers/KontrakController.php`
- [ ] **Staff PPK** dapat mencatat jadwal termin, memicu pengajuan realisasi langsung dari termin, serta mencatat pengajuan adendum kontrak.
- [ ] Validasi aturan Perpres PBJ: kenaikan nilai adendum maksimal **10%** dari nilai kontrak awal dan total kontrak sesudah adendum tidak boleh melebihi pagu RO/KRO.
- [ ] **PPK** memvalidasi/menyetujui adendum kontrak serta memantau pelepasan dana retensi 5% saat FHO.

---

### Task 5: Modul Perpajakan Bendahara (PPN, PPh 22, PPh 23, e-Billing & NTPN) — ⬜ Belum
#### [NEW] `database/migrations/2026_12_14_000010_buat_tabel_pajak_pengajuan.php`
- [ ] Membuat tabel `pajak_transaksi`: `pengajuan_id`, `jenis_belanja` (`Barang`, `Jasa`, `Konstruksi`, `Honorarium/Lainnya`), `nilai_bruto`, `dpp`, `tarif_ppn`, `nominal_ppn`, `kap_ppn`, `jenis_pph` (`PPh 22`, `PPh 23`, `PPh 21`, `PPh 4(2)`, `Bebas`), `tarif_pph`, `nominal_pph`, `kap_pph`, `nilai_bersih_rekanan`, `kode_billing_ppn`, `ntpn_ppn`, `kode_billing_pph`, `ntpn_pph`, `tanggal_setor`, `bukti_setor_path`.
#### [NEW] `app/Services/HitungPajakInstansi.php`, `app/Http/Controllers/PajakController.php`, & `resources/views/pajak/`
- [ ] Kalkulator pajak otomatis sesuai regulasi Kemenkeu:
  - **PPN 11%:** otomatis aktif jika `nilai_bruto > 1.000.000` dan penyedia berstatus **PKP** (`DPP = 100/111 * bruto`).
  - **PPh 22 (Barang):** otomatis aktif jika `DPP > 2.000.000`, tarif **1,5%** (ada NPWP) atau **3%** (non-NPWP).
  - **PPh 23 (Jasa/Sewa/Katering):** tanpa batas minimal, tarif **2%** (ada NPWP) atau **4%** (non-NPWP).
  - Tetap menyediakan opsi override manual oleh **Bendahara** (misal untuk SKB/UMKM PPh Final 0,5% atau PPh Final Konstruksi).
- [ ] Form perekaman **Kode Billing**, **NTPN**, dan unggah Bukti Penerimaan Negara (BPN) oleh **Bendahara**.

---

### Task 6: Manajemen Kas & Uang Persediaan Bendahara (UP, TUP, GUP, SPBy, BKU, LPJ) — ⬜ Belum
#### [NEW] `database/migrations/2026_12_14_000011_buat_tabel_kas_bendahara.php`
- [ ] Membuat tabel `uang_persediaan`: `tahun_anggaran`, `jenis` (`UP`, `TUP`, `GUP`, `GUP_NIHIL`), `nomor_spm_sp2d`, `tanggal`, `nominal`, `batas_pertanggungjawaban` (khusus TUP), `status`, `keterangan`.
- [ ] Membuat tabel `buku_kas_umum` (BKU): `tanggal`, `nomor_bukti` (SPBy/Kuitansi/SP2D), `uraian`, `pengajuan_id` (nullable), `sumber_dana` (`UP`, `TUP`, `LS`, `Pajak`), `debit` (penerimaan), `kredit` (pengeluaran), `saldo`.
#### [NEW] `app/Http/Controllers/KasBendaharaController.php` & `resources/views/kas/`
- [ ] Pengelolaan pagu & sisa kas **UP/TUP**, pengajuan revolving **GUP** (menghimpun transaksi jalur `UP/GU` yang belum di-GUP-kan), serta **GUP Nihil**.
- [ ] Pencatatan **SPBy (Surat Perintah Bayar)** untuk transaksi UP/GU.
- [ ] Tampilan **Buku Kas Umum (BKU)** bulanan dan rekap **LPJ Bendahara** (Saldo Awal, Penerimaan, Pengeluaran, Saldo Kas Tunai/Bank, & Saldo Pajak Belum Disetor).

---

### Task 7: Pengendalian SLA Pengujian (PMK 62/2023), RPD & Kartu Pengawasan Pagu — ⬜ Belum
#### [NEW] `database/migrations/2026_12_14_000012_buat_tabel_rpd_dan_sla.php`
- [ ] Membuat tabel `rencana_penarikan_dana` (RPD): `ro_kro_id`, `tahun`, `bulan` (1–12), `target_nominal`.
- [ ] Menambahkan kolom timestamp tahap pada `pengajuan`: `diterima_ppk_at`, `diterima_bendahara_at`, `diterima_ppspm_at`, `batas_sla_ppspm_at`.
#### [MODIFY] `app/Http/Controllers/RkaklController.php`, `app/Http/Controllers/DashboardController.php`, & `app/Http/Controllers/PengajuanController.php`
- [ ] **Kartu Pengawasan Anggaran (Karwas):** halaman khusus **Manajer Anggaran** & **PPK** yang menampilkan tabel per RO/KRO: Pagu Awal, Revisi, Pagu Aktif, Total Komitmen Kontrak, Total Realisasi (LS + UP/GU), Persentase Serapan (%), dan Sisa Pagu Bebas.
- [ ] **RPD vs Realisasi Bulanan:** perbandingan target penarikan dana per bulan/triwulan terhadap realisasi aktual (indikator deviasi IKPA).
- [ ] **Indikator SLA Pengujian PMK 62/2023:** badge otomatis (*On Track* / *Mendekati Batas* / *Melewati SLA*) di antrean **PPSPM** (2 hari kerja UP/TUP, 4 hari GUP, 5 hari LS).

---

### Task 8: Pelaporan Eksekutif, Audit Trail & Pembaruan Ekspor Word/Excel — ⬜ Belum
#### [MODIFY] `app/Http/Controllers/ExportController.php` & `resources/views/pengajuan/show.blade.php`
- [ ] Menampilkan rincian data procurement (**Jalur Pembayaran LS/UP/GU**, **Penyedia**, **Nomor Kontrak/BAST/SPP/SPM/SP2D**, dan **Ringkasan Pajak**) di halaman detail Lembar Verifikasi serta pada hasil ekspor **Word (`.docx`)** dan **Excel (`.xlsx`)**.
#### [NEW] `app/Http/Controllers/LaporanController.php` & `resources/views/laporan/`
- [ ] **Laporan Realisasi Anggaran (LRA)** per RO/KRO & periode (ekspor `.xlsx`).
- [ ] **Daftar Register Kontrak & Monitoring Pencairan** (ekspor `.xlsx`).
- [ ] **Rekapitulasi Pemotongan & Penyetoran Pajak (PPN/PPh + NTPN)** untuk persiapan e-Bupot Unifikasi (ekspor `.xlsx`).
- [ ] **Audit Log:** pencatatan jejak perubahan penting (revisi pagu, perubahan kontrak, approval, void, penyetoran pajak) dengan timestamp dan user pelaku.

---

## Verification Plan

### Automated Tests
Menjalankan test suite PHPUnit Laravel serta menambahkan feature test per modul baru (kalkulasi pajak, batas adendum 10%, batas pagu/HPS, BKU & revolving GUP, SLA):
```bash
php artisan test
```

### Manual Verification (Alur End-to-End Kementerian)
1. **Manajer Anggaran (`anggaran@verifikasi.test`):** Input RO/KRO + Target RPD bulanan → cek Kartu Pengawasan & Dashboard Serapan Anggaran → uji Revisi Anggaran.
2. **Staff PPK (`staf@verifikasi.test`):** Tambah Master Penyedia (NPWP + PKP) → Buat Paket Pengadaan (RUP, HPS, Kontrak, Jalur `LS` atau `UP/GU`) → Catat Termin/Adendum → Input Realisasi & Nomor Kontrak/BAST/SPP/SPM/SP2D → Unggah bukti di Lembar PPK.
3. **PPK (`ppk@verifikasi.test`):** Validasi Void RO/KRO / Adendum → Verifikasi Lembar PPK (`✓` / `✗`) → Teruskan ke Bendahara.
4. **Bendahara (`bendahara@verifikasi.test`):** Cek modul Pembayaran (`LS` / `UP/GU`) → Hitung & catat potongan pajak (PPN/PPh 22/23 + Kode Billing + NTPN) → Catat SPBy & BKU untuk jalur UP/GU → Verifikasi Lembar PPSPM & unggah bukti → Teruskan ke PPSPM.
5. **PPSPM (`ppspm@verifikasi.test`):** Pantau indikator SLA PMK 62/2023 → Verifikasi akhir Lembar PPSPM → Selesaikan → Unduh Lembar Verifikasi `.docx` & `.xlsx` serta Laporan LRA/Pajak.
