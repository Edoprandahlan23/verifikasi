# Codebase Map (Symbol & Route Index)

Gunakan peta ini untuk langsung menemukan **file** dan **nama fungsi** tanpa eksplorasi direktori berulang.
Untuk melompat ke baris tepatnya, jalankan: `rg -n "function <namaFungsi>" app/`

---

## 1. Auth, Profil & Akun

| Fitur | File | Fungsi / Method Utama |
| :--- | :--- | :--- |
| Login / Logout | `app/Http/Controllers/AuthController.php` | `form()`, `login()`, `logout()`, `kunciThrottle()` |
| Specimen TTD & Password | `app/Http/Controllers/ProfilController.php` | `ttd()`, `simpanTtd()`, `hapusTtd()`, `lihatTtd()`, `password()`, `ubahPassword()`, `bersihkanGambar()`, `berkasAda()`, `hapusBerkas()` |
| Kelola Akun | `app/Http/Controllers/AkunController.php` | `index()`, `create()`, `store()`, `edit()`, `update()`, `toggleAktif()`, `simpanTtd()`, `hapusTtd()`, `lihatTtd()`, `izin()` |
| Log Audit (Read-Only) | `app/Http/Controllers/AuditLogController.php` | `index()` |
| Audit Logger Service | `app/Services/AuditLogger.php` | `catat()`, `bersihkan()` |
| Role & Akses | `app/Support/Peran.php` | `tahapDari()`, `peranDari()`, `label()`, `labelTahap()`, `bolehUnggah()`, `penyetuju()`, `bolehKelolaMaster()`, `setDari()`, `bolehLihatPengajuan()`, `bolehCatatPenyelesaian()`, `kelompokFieldPenyelesaian()`, `bolehUbahFieldPenyelesaian()`, `fieldPenyelesaianUntuk()`, `labelAksesPenyelesaian()`, `bolehLihatRkakl()`, `bolehKelolaRkakl()`, `bolehRevisiAnggaran()`, `validatorVoid()` |

## 2. Dashboard & Realisasi

| Fitur | File | Fungsi / Method Utama |
| :--- | :--- | :--- |
| Dashboard | `app/Http/Controllers/DashboardController.php` | `index()` |
| Realisasi | `app/Http/Controllers/RealisasiController.php` | `index()`, `nomorOtomatis()`, `store()`, `update()`, `destroy()`, `notaPdf()` |

## 3. Pengajuan, Verifikasi & Export

| Fitur | File | Fungsi / Method Utama |
| :--- | :--- | :--- |
| Pengajuan CRUD & Proses | `app/Http/Controllers/PengajuanController.php` | `index()`, `create()`, `store()`, `show()`, `simpanChecklist()`, `proses()`, `simpanItems()`, `lihatBukti()` |
| Workflow Pengajuan | `app/Services/AlurPengajuan.php` | `buat()`, `proses()`, `pastikanChecklistLengkap()`, `baris()` |
| Export XLSX / DOCX | `app/Http/Controllers/ExportController.php` | `xlsx()`, `docx()`, `namaFile()` |
| Generator Lembar | `app/Services/Export/LembarData.php` | `dari()`, `tanda()`, `keterangan()`, `catatan()`, `penanda()`, `nama()` |
| Generator Lembar DOCX | `app/Services/Export/LembarDocx.php` | `buat()`, `judul()`, `tabelIdentitas()`, `tabelDokumen()`, `blokCatatan()`, `tabelTtd()` |
| Generator Lembar XLSX | `app/Services/Export/LembarXlsx.php` | `buat()`, `sheet()`, `hitungBaris()`, `ringkas()` |
| Engine XLSX Ringan | `app/Services/Export/MiniXlsx.php` | `tambahSheet()`, `simpan()`, `xf()`, `stylesXml()` |
| Sheet Helper | `app/Services/Export/MiniSheet.php` | `isi()`, `gabung()`, `garis()`, `gambar()`, `lebarKolom()`, `tinggiBaris()`, `xml()` |
| Terbilang | `app/Services/Export/Terbilang.php` | `rupiah()`, `angka()`, `sisa()` |

## 4. RKAKL, Revisi Anggaran & Validasi Void

| Fitur | File | Fungsi / Method Utama |
| :--- | :--- | :--- |
| RKAKL | `app/Http/Controllers/RkaklController.php` | `index()`, `store()`, `show()`, `update()`, `destroy()`, `void()`, `storeDetil()`, `updateDetil()`, `destroyDetil()`, `izinLihat()`, `tolakRkakl()`, `izin()` |
| Revisi Anggaran | `app/Http/Controllers/RevisiAnggaranController.php` | `index()`, `create()`, `store()`, `storeAkunBaru()`, `hapusAkun()`, `show()`, `izin()`, `tolakRevisi()` |
| Validasi Void | `app/Http/Controllers/ValidasiVoidController.php` | `indexAnggaran()`, `prosesAnggaran()`, `index()`, `proses()`, `izin()` |
| Service Anggaran | `app/Services/KelolaAnggaran.php` | `tambah()`, `ubah()`, `hapusPos()`, `simpanDetil()`, `hapusDetil()`, `hitungRollupKeAtas()`, `validasiBatasPaguInduk()`, `revisi()`, `ajukanVoid()`, `validasiVoid()`, `validasiInduk()`, `pastikanKodeUnikDiInduk()`, `izinRkakl()`, `harusAktif()` |

## 5. Paket Pengadaan & Penyedia

| Fitur | File | Fungsi / Method Utama |
| :--- | :--- | :--- |
| Paket Pengadaan | `app/Http/Controllers/PaketController.php` | `index()`, `create()`, `store()`, `edit()`, `update()`, `destroy()`, `pdf()`, `pembayaran()`, `validasi()`, `roTersedia()`, `formData()`, `khusus()` |
| Service Paket | `app/Services/KelolaPaket.php` | `simpan()`, `hapus()` |
| Master Penyedia | `app/Http/Controllers/PenyediaController.php` | `index()`, `create()`, `store()`, `edit()`, `update()`, `destroy()`, `validasi()` |

## 6. Master Jenis & Dokumen

| Fitur | File | Fungsi / Method Utama |
| :--- | :--- | :--- |
| Master Controller | `app/Http/Controllers/MasterController.php` | `index()`, `show()`, `storeJenis()`, `destroyJenis()`, `storeDokumen()`, `destroyDokumen()`, `izin()` |
| Service Master | `app/Services/KelolaMaster.php` | `tambahJenis()`, `hapusJenis()`, `tambahDokumen()`, `hapusDokumen()`, `sebarKePengajuanBerjalan()`, `rapikan()`, `kodeUnik()` |

## 7. Penyelesaian & Administrasi (Cetak Dokumen)

| Fitur | File | Fungsi / Method Utama |
| :--- | :--- | :--- |
| Penyelesaian | `app/Http/Controllers/PenyelesaianController.php` | `index()`, `simpan()`, `finalisasi()`, `riwayat()`, `nilaiTeks()`, `labelField()`, `labelKelompok()` |
| Administrasi / Cetak | `app/Http/Controllers/AdministrasiController.php` | `index()`, `tambahBast()`, `cetak()` |
| Verifikasi Dokumen Publik | `app/Http/Controllers/DokumenVerifikasiController.php` | `show()`, `cekHash()` |
| Generator QR PNG | `app/Services/Export/MiniQrPng.php` | `buat()`, `matriks()` |
| Data Dokumen Admin | `app/Services/Export/DokumenAdministrasiData.php` | `dari()`, `penandatangan()` |
| Generator DOCX Admin | `app/Services/Export/DokumenAdministrasiDocx.php` | `buat()`, `kop()`, `judul()`, `draft()`, `pembuka()`, `pihak()`, `isi()`, `tabelDetail()`, `penutup()`, `tandaTangan()` |

## 8. Models (`app/Models/`)

- `User.php` (`casts`)
- `AuditLog.php` (`casts`, `booted`, `user`)
- `Pengajuan.php` (`jenis`, `paket`, `sudahDibayar`, `posisiTeks`, `pembuat`, `penyelesaianOleh`, `checklist`, `riwayat`, `dokumenAdministrasi`, `dokumenAdministrasiTerakhir`, `giliran`)
- `PengajuanChecklist.php` (`pengajuan`, `template`, `pemeriksa`)
- `RiwayatVerifikasi.php` (`pengajuan`, `pelaku`)
- `RealisasiTransaksi.php` (`jenis`, `paket`, `penyedia`, `pengajuan`, `pembuat`, `nomorBerikutnya`, `bolehDihapus`, `statusLabel`)
- `JenisPertanggungjawaban.php` (`templates`, `pengajuan`, `prefixOtomatis`, `aturanFilter`)
- `MasterDokumen.php`
- `TemplateChecklist.php` (`jenis`, `dokumen`)
- `RoKro.php` (`deteksiLevel`, `parent`, `ppk`, `children`, `scopeDaun`, `scopeAkunPengadaan`, `pakets`, `detils`, `paket`, `perubahan`, `statusLabel`, `levelLabel`, `aktif`, `adalahAkun`, `adalahAkunPengadaan`, `kodeLengkap`, `teksMak`, `paguEfektif`, `levelBerikutnya`, `rantaiInduk`, `totalPaguAnakAktif`, `paguAcuan`, `selisihBalance`, `sisaPaguUntukAnak`, `totalDialokasikanPaket`, `sisaPaguPaket`, `urutkanPohon`)
- `RoKroDetil.php` (`roKro`)
- `RevisiAnggaran.php` (`item`, `pembuat`)
- `RevisiAnggaranItem.php` (`revisi`, `roKro`)
- `PaketPengadaan.php` (`roKro`, `penyedia`, `pengajuan`, `detils`, `logs`, `nilaiRealisasi`, `totalPagu`)
- `PaketPengadaanLog.php` (`paket`, `user`)
- `Penyedia.php` (`paket`)
- `PenyelesaianLog.php` (`pengajuan`, `pengubah`)
- `DokumenAdministrasi.php` (`pengajuan`, `pencetak`, `labelJenis`)

## 9. Entrypoints Lainnya

- **Routes:** `routes/web.php`, `routes/console.php`
- **Middleware:** `app/Http/Middleware/SecurityHeaders.php` (`handle()`), `app/Http/Middleware/PastikanAkunAktif.php` (`handle()`)
- **Console Command:** `app/Console/Commands/BuatUser.php` (`handle()`), `app/Console/Commands/BackupDrp.php` (`handle()`), `app/Console/Commands/RestoreDrp.php` (`handle()`)
- **Service Provider:** `app/Providers/AppServiceProvider.php` (`register()`, `boot()`)
- **Views (`resources/views/`):** `layouts/app.blade.php`, `dashboard.blade.php`, `dashboard_anggaran.blade.php`, `partials/{badge,form-errors}.blade.php`, serta folder `administrasi/`, `akun/`, `auth/`, `master/`, `paket/`, `pengajuan/`, `penyedia/`, `penyelesaian/`, `profil/`, `realisasi/`, `revisi/`, `rkakl/`, `void/`.
