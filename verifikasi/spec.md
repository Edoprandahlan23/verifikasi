# Project Specification & File Map (`verifikasi`)

This document summarizes every key file in the `verifikasi` Laravel 13 application so you can quickly identify which files to inspect or modify for any feature or bug fix.

---

## Quick Lookup: Where to Modify

| Domain / Feature | Controller | Service / Support | Model(s) | Views (`resources/views/`) |
| :--- | :--- | :--- | :--- | :--- |
| **Authentication** | `AuthController` | — | `User` | `auth/login.blade.php` |
| **Dashboard** | `DashboardController` | `Peran` | `Pengajuan`, `RoKro` | `dashboard.blade.php`, `dashboard_anggaran.blade.php` |
| **Roles & Permissions** | — | `app/Support/Peran.php` | `User` | `layouts/app.blade.php` |
| **Accountability Submissions (Pengajuan)** | `PengajuanController` | `AlurPengajuan` | `Pengajuan`, `PengajuanChecklist`, `RiwayatVerifikasi` | `pengajuan/{index,create,show,_status}.blade.php` |
| **Verification Exports (XLSX / DOCX)** | `ExportController` | `Export/{LembarData,LembarDocx,LembarXlsx,MiniXlsx,MiniSheet,Terbilang}` | `Pengajuan` | — |
| **User Signature (TTD)** | `ProfilController` | — | `User` | `profil/ttd.blade.php` |
| **RKAKL / DIPA Hierarchy** | `RkaklController` | `KelolaAnggaran` | `RoKro`, `RoKroDetil` | `rkakl/{index,show}.blade.php` |
| **Budget Revisions (Revisi Anggaran)** | `RevisiAnggaranController` | `KelolaAnggaran` | `RevisiAnggaran`, `RevisiAnggaranItem` | `revisi/{index,create,show}.blade.php` |
| **Void Validation** | `ValidasiVoidController` | `KelolaAnggaran`, `Peran` | `RoKro` | `void/index.blade.php` |
| **Procurement Packages (Paket)** | `PaketController` | `KelolaPaket` | `PaketPengadaan`, `RoKro`, `Penyedia` | `paket/{index,form,pembayaran}.blade.php` |
| **Budget Realization** | `RealisasiController` | — | `RoKro`, `PaketPengadaan` | `realisasi/index.blade.php` |
| **Vendors (Penyedia)** | `PenyediaController` | — | `Penyedia` | `penyedia/{index,form}.blade.php` |
| **Master Types & Checklists** | `MasterController` | `KelolaMaster` | `JenisPertanggungjawaban`, `MasterDokumen`, `TemplateChecklist` | `master/{index,show}.blade.php` |
| **Phase 5: Settlement & Admin** | `PenyelesaianController`, `AdministrasiController` | — | `Pengajuan` | `penyelesaian/index.blade.php`, `administrasi/index.blade.php` |
| **UI Layout & Styling** | — | — | — | `layouts/app.blade.php`, `partials/{badge,form-errors}.blade.php`, `public/css/{app,login,mobile}.css` |

---

## 1. Root Docs & Configuration
- **`README.md`**: Standard Laravel framework README.
- **`DESIGN.md`**: Active UI/UX upgrade guide (modern, smooth, motion) preserving the `:root` institutional color tokens in `public/css/app.css` and `resources/views/layouts/app.blade.php`.
- **`DESIGN_UI.md`**: Earlier UI/UX refactoring guide ("Quiet Institutional Precision"; superseded by `DESIGN.md` for color palette).
- **`IMPLEMENTATION_PLAN.md`**: Implementation plan synthesized from walkthrough/review of the DIPA/RKAKL/RUP/Verifikasi workflow, role rules, and bug fixes.
- **`SYSTEM_DEVELOPMENT.md`**: Technical architecture, stack, database structure, modules, and installation guide for Web Verifikasi Pertanggungjawaban (v5).
- **`PANDUAN.md`**: User/v3 guide covering Word/Excel exports, Master Jenis & Dokumen management, simplified 2-box dashboard, and upload/approval role separation.
- **`CATATAN-DISKUSI.md`**: Project notes (Dec 2, 2026) for Laravel 13 + MySQL + Laragon based on `Resume_Verifikasi_PPK_PPSPM_per_Jenis.xlsx`.
- **`composer.json`**: PHP `^8.3`, `laravel/framework ^13.17`, `laravel/tinker ^3.0`; dev tools include `laravel/boost`, `laravel/pail`, `laravel/pint`, `phpunit/phpunit ^12.5.12`, `fakerphp/faker`, `mockery/mockery`.
- **`package.json`**: Vite `^8.0.0`, `laravel-vite-plugin ^3.1`, `@tailwindcss/vite ^4.0.0`, `tailwindcss ^4.0.0`, `concurrently ^10.0.3`.

---

## 2. Controllers (`app/Http/Controllers/`)
- **`AuthController.php`**: `form`, `login`, `logout` — session authentication.
- **`DashboardController.php`**: `index` — role-specific dashboard (budget summary or verification process/completed counts).
- **`PengajuanController.php`**: `index`, `create`, `store`, `show`, `simpanChecklist`, `proses`, `lihatBukti` — CRUD & multi-stage verification workflow for accountability submissions, checklist uploads, and evidence viewing.
- **`ExportController.php`**: `xlsx`, `docx` — generates verification sheet downloads in Excel (`.xlsx`) and Word (`.docx`).
- **`ProfilController.php`**: `ttd`, `simpanTtd`, `hapusTtd`, `lihatTtd` — manage user's own signature specimen.
- **`RkaklController.php`**: `index`, `store`, `show`, `update`, `void` — RKAKL/DIPA hierarchy management (Bagian Anggaran & Staf PPK) and void requests.
- **`RevisiAnggaranController.php`**: `index`, `create`, `store`, `show` — budget revision requests (Bagian Anggaran).
- **`ValidasiVoidController.php`**: `index`, `proses` — PPK validation of RO/KRO void requests.
- **`PaketController.php`**: `index`, `create`, `store`, `edit`, `update`, `destroy`, `pembayaran` — procurement package management (Staf PPK) and payment view (Bendahara).
- **`RealisasiController.php`**: `index` — budget realization view (Staf PPK).
- **`PenyediaController.php`**: `index`, `create`, `store`, `edit`, `update`, `destroy` — master vendor/supplier CRUD (Staf PPK; read-only for other roles).
- **`MasterController.php`**: `index`, `show`, `storeJenis`, `destroyJenis`, `storeDokumen`, `destroyDokumen` — manage accountability types & required document templates (Staf PPK & Bendahara).
- **`PenyelesaianController.php`**: `index`, `simpan` — Phase 5 completion/settlement recording.
- **`AdministrasiController.php`**: `index`, `cetak` — Phase 5 document administration & printing.
- **`Controller.php`**: Base abstract controller.

---

## 3. Models (`app/Models/`)
- **`User.php`**: System users with `peran` (role), `aktif`, and signature specimen; authentication model.
- **`JenisPertanggungjawaban.php`**: Accountability types (`templates`, `pengajuan`).
- **`MasterDokumen.php`**: Master document list.
- **`TemplateChecklist.php`**: Maps `JenisPertanggungjawaban` to `MasterDokumen` per checklist set (`ppk`/`ppspm`) (`jenis`, `dokumen`).
- **`Pengajuan.php`**: Accountability submission (`jenis`, `paket`, `pembuat`, `checklist`, `riwayat`, `sudahDibayar`, `posisiTeks`, `giliran`).
- **`PengajuanChecklist.php`**: Checklist items & uploaded evidence per submission (`pengajuan`, `template`, `pemeriksa`).
- **`RiwayatVerifikasi.php`**: Verification audit trail (`pengajuan`, `pelaku`).
- **`RoKro.php`**: Hierarchical RKAKL/DIPA nodes (RO/Komponen/Subkomponen/Akun) with `parent`, `children`, `pakets`, `detils`, `perubahan`, and pagu/allocation helpers (`paguEfektif`, `totalDialokasikanPaket`, `sisaPaguPaket`, `deteksiLevel`).
- **`RoKroDetil.php`**: Detailed RKAKL line items (`roKro`).
- **`PaketPengadaan.php`**: Procurement packages linked to `roKro`, `penyedia`, and `pengajuan`.
- **`Penyedia.php`**: Vendor/supplier master (`paket`).
- **`RevisiAnggaran.php`** & **`RevisiAnggaranItem.php`**: Budget revision headers (`item`, `pembuat`) and line items (`revisi`, `roKro`).

---

## 4. Services & Support (`app/Services/` & `app/Support/`)
- **`app/Services/AlurPengajuan.php`**: `buat`, `proses` — orchestrates submission creation and multi-role verification transitions.
- **`app/Services/KelolaAnggaran.php`**: `tambah`, `ubah`, `revisi`, `ajukanVoid`, `validasiVoid` — RKAKL node CRUD, budget revisions, and void workflow.
- **`app/Services/KelolaMaster.php`**: `tambahJenis`, `hapusJenis`, `tambahDokumen`, `hapusDokumen` — manages accountability types and checklist templates.
- **`app/Services/KelolaPaket.php`**: `simpan`, `hapus` — procurement package persistence & budget allocation checks.
- **`app/Services/Export/LembarData.php`**: `dari` — prepares structured data for verification sheet exports.
- **`app/Services/Export/LembarDocx.php`** & **`LembarXlsx.php`**: `buat` — builds `.docx` and `.xlsx` verification sheets.
- **`app/Services/Export/MiniXlsx.php`** & **`MiniSheet.php`**: Lightweight custom XLSX writer/sheet builder.
- **`app/Services/Export/Terbilang.php`**: `rupiah`, `angka` — Indonesian number-to-words converter.
- **`app/Support/Peran.php`**: Role constants (`anggaran`, `staf_ppk`, `ppk`, `bendahara`, `ppspm`, `admin`) and permission/stage helpers (`tahapDari`, `peranDari`, `label`, `bolehUnggah`, `penyetuju`, `bolehKelolaMaster`, `bolehLihatPengajuan`, `bolehLihatRkakl`, `bolehKelolaRkakl`, `bolehRevisiAnggaran`, `validatorVoid`).

---

## 5. Console & Routes
- **`app/Console/Commands/BuatUser.php`**: `user:buat {nama} {email} {peran} {--password=}` — CLI command to create an active user with a specified role.
- **`routes/web.php`**:
  - `guest`: `/login` (GET/POST).
  - `auth`: `/logout`, `/` (dashboard), `/pengajuan/*` (CRUD, checklist, proses, bukti, unduh xlsx/docx), `/profil/tanda-tangan/*`, `/rkakl/*`, `/revisi/*`, `/validasi-void/*`, `/paket/*`, `/realisasi`, `/pembayaran`, `/penyedia` (resource minus `show`), `/master/*`, `/penyelesaian/*`, `/administrasi/*`.
- **`routes/console.php`**: Default `inspire` command.

---

## 6. Database (`database/migrations/` & `database/seeders/`)
- **Migrations**:
  - `0001_01_01_000000..000002`: Laravel default `users`, `cache`, `jobs`.
  - `2026_11_23_000001_tambah_peran_ke_users`: Adds `peran` & `aktif` to `users`.
  - `2026_11_23_000002_buat_tabel_master`: Creates `jenis_pertanggungjawaban`, `master_dokumen`, `template_checklist`.
  - `2026_11_23_000003_buat_tabel_pengajuan`: Creates `pengajuan`, `pengajuan_checklist`, `riwayat_verifikasi`.
  - `2026_12_03_000004_perluasan_master_dan_pengajuan`: Expands master & submission fields.
  - `2026_12_08_000005_tambah_tanda_tangan_ke_users`: Adds signature specimen column to `users`.
  - `2026_12_11_000006_modul_anggaran_dan_paket`: Creates RKAKL (`ro_kro`), `revisi_anggaran`, `revisi_anggaran_item`, `paket_pengadaan`.
  - `2026_12_13_000007_tambah_field_procurement_dan_pencairan`: Adds procurement & disbursement fields.
  - `2026_12_14_000008_buat_tabel_penyedia_dan_hps`: Creates `penyedia` table and HPS fields.
  - `2026_12_14_000009_tambah_parent_id_ke_ro_kro`: Adds `parent_id` hierarchy to `ro_kro`.
  - `2026_12_16_000010_standarisasi_struktur_rkakl_dan_paket`: Standardizes RKAKL & package structure.
  - `2026_12_17_000011_tambah_sumber_dana_dan_detil_rkakl`: Adds funding source (`sumber_dana`) and `ro_kro_detil` table.
- **Seeders**:
  - `DatabaseSeeder.php`: Main seeder entry point.
  - `DipaBhpMedanSeeder.php`: Seeds DIPA BHP Medan RKAKL/master data (using `data/postur_kode.json` and `data/seed.json`).
  - `DummyPengajuanSeeder.php`: Seeds sample submissions.

---

## 7. Views (`resources/views/`)
- **`layouts/app.blade.php`**: Main authenticated layout (sidebar, header, CSS/JS).
- **`auth/login.blade.php`**: Login page.
- **`dashboard.blade.php`** & **`dashboard_anggaran.blade.php`**: Role-based dashboards.
- **`pengajuan/{index,create,show,_status}.blade.php`**: Submission list, creation, detail/verification view, and status partial.
- **`rkakl/{index,show}.blade.php`**: RKAKL hierarchy list & detail/edit.
- **`revisi/{index,create,show}.blade.php`**: Budget revision list, creation, and detail.
- **`void/index.blade.php`**: PPK void validation list.
- **`paket/{index,form,pembayaran}.blade.php`**: Procurement packages list, form, and Bendahara payment view.
- **`penyedia/{index,form}.blade.php`**: Vendor list & form.
- **`realisasi/index.blade.php`**: Budget realization report.
- **`master/{index,show}.blade.php`**: Accountability types & document templates management.
- **`penyelesaian/index.blade.php`** & **`administrasi/index.blade.php`**: Phase 5 settlement & document administration.
- **`profil/ttd.blade.php`**: User signature specimen management.
- **`partials/{badge,form-errors}.blade.php`**: Reusable badge & form error partials.
- **`placeholder.blade.php`** & **`welcome.blade.php`**: Placeholder and default welcome views.

---

## 8. Tests (`tests/`)
- **`tests/Feature/ProcurementEndToEndTest.php`**: End-to-end feature test covering all 6 roles, master data setup, dashboards, RKAKL hierarchy, budget revisions, procurement packages, vendors, submissions, checklist verification, and exports.
- **`tests/Feature/ExampleTest.php`**: Basic smoke test checking `/` redirects to `/login` and `/login` returns 200.
- **`tests/Unit/ExampleTest.php`**: Default PHPUnit example test (`assertTrue(true)`).
