# Rencana Peningkatan Standar Pemerintahan (Keamanan, SPBE & Akuntabilitas)

> **Status:** Rencana sementara (*working plan*).
> **Aturan pasca-selesai:** Setelah implementasi selesai dan terverifikasi, **hapus file ini** lalu catat ringkasan mekanisme keamanan, audit trail, dan operasional yang telah diterapkan ke `docs/SYSTEM_DEVELOPMENT.md` (serta perbarui `CODEBASE_MAP.md` jika ada class/middleware/model baru).

---

## Ringkasan Tujuan

Meningkatkan kepatuhan aplikasi **Web Verifikasi Pertanggungjawaban (IFPAS)** terhadap standar aplikasi web pemerintahan Indonesia:
- **BSSN / VAPT OWASP ASVS** (Keamanan aplikasi web, autentikasi, sesi, header HTTP, supply chain).
- **SPBE (Perpres No. 95/2018)** (Audit trail, ketersediaan, pemeliharaan & logging production).
- **UU PDP No. 27/2022 & Akuntabilitas BPK/Inspektorat** (Perlindungan data, non-repudiation, integritas & retensi data).

---

## Fase A — Quick Wins Keamanan (Wajib VAPT BSSN)

Prioritas tertinggi dengan risiko regresi rendah.

- [x] **A1. Rate Limiting & Lockout Login**
  - Target: `app/Http/Controllers/AuthController.php`, `routes/web.php`
  - Implementasi `RateLimiter` (mis. maks 5 percobaan gagal per menit per `email + IP`) dengan pesan error yang ramah dan pencatatan upaya gagal.
- [x] **A2. Middleware HTTP Security Headers**
  - Target: `app/Http/Middleware/SecurityHeaders.php` (baru), `bootstrap/app.php`
  - Tambahkan `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `Strict-Transport-Security` (saat HTTPS/production), dan `Content-Security-Policy` (CSP).
- [x] **A3. Perketat `trustProxies`**
  - Target: `bootstrap/app.php`, `.env.example`
  - Ganti `$middleware->trustProxies(at: '*')` agar membaca daftar IP proxy terpercaya dari `TRUSTED_PROXIES` di `.env` (mencegah IP spoofing lewat `X-Forwarded-For`).
- [x] **A4. Paksa Logout Akun Nonaktif**
  - Target: `app/Http/Middleware/PastikanAkunAktif.php` (baru), `bootstrap/app.php`, `app/Http/Controllers/AkunController.php`
  - Cek `$request->user()->aktif` pada setiap request terautentikasi; saat Admin menonaktifkan akun di `AkunController::toggleAktif`, hapus sesi aktif user tersebut dari tabel `sessions` dan reset `remember_token`.
- [x] **A5. Self-Host Aset Eksternal (Anti Supply-Chain Risk)**
  - Target: `resources/views/dashboard_anggaran.blade.php` (baris 209), `resources/views/layouts/app.blade.php` (baris 17)
  - Hapus CDN unpinned `https://cdn.jsdelivr.net/npm/apexcharts` (bundle lokal via npm/Vite atau file lokal di `public/js/`) dan pertimbangkan self-host font `Plus Jakarta Sans`.
- [x] **A6. Kebijakan Password & Ubah Password Mandiri**
  - Target: `app/Providers/AppServiceProvider.php`, `app/Http/Controllers/AkunController.php`, `app/Http/Controllers/ProfilController.php`, `routes/web.php`
  - Terapkan `Password::defaults()` (min 10–12 karakter, huruf besar/kecil, angka, simbol) dan tambahkan halaman/rute **Ubah Password Mandiri** untuk pengguna login (wajib konfirmasi password lama).
- [x] **A7. Hardening Sesi & Upload Berkas**
  - Target: `config/session.php`, `.env.example`, `app/Http/Controllers/PengajuanController.php`, `app/Http/Controllers/ProfilController.php`
  - Rekomendasi production: `SESSION_LIFETIME=30`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `LOG_STACK=daily`, `LOG_LEVEL=warning`.
  - Validasi magic bytes PDF (`%PDF-`), re-encode gambar TTD untuk membersihkan metadata EXIF, dan pastikan header `X-Content-Type-Options: nosniff` saat menyajikan berkas bukti.
- [x] **A8. Hapus Aset Tidak Terpakai**
  - Target: `resources/views/welcome.blade.php` (70.6 KB, tidak terpakai).

---

## Fase B — Audit Trail Menyeluruh & Integritas Data (SPBE / BPK)

- [x] **B1. Tabel & Service `audit_logs` (Immutable)**
  - Target: migrasi `create_audit_logs_table`, `app/Models/AuditLog.php`, `app/Services/AuditLogger.php`
  - Catat: `user_id`, `peran`, `aksi`, `entitas`, `entitas_id`, `ip_address`, `user_agent`, `payload_sebelum`, `payload_sesudah`, `created_at`.
  - Cakupan wajib: login berhasil/gagal, logout, CRUD/toggle akun, ubah password, CRUD master/penyedia/paket, unduh bukti & cetak dokumen.
- [x] **B2. Halaman Log Audit (Read-Only untuk Admin)**
  - Target: `app/Http/Controllers/AuditLogController.php`, `resources/views/audit/index.blade.php`
  - Filter berdasarkan tanggal, pengguna, aksi, dan pencarian teks, tanpa tombol edit/hapus.
- [x] **B3. `SoftDeletes` pada Data Penting**
  - Target: Model & migrasi untuk `PaketPengadaan`, `Penyedia`, `JenisPertanggungjawaban`, `MasterDokumen`, `TemplateChecklist`.
  - Mencegah penghapusan permanen data historis keuangan/pengadaan.

---

## Fase C — Keamanan Lanjutan (Gov-Grade / Enterprise)

- [ ] **C1. 2FA / MFA Berbasis TOTP** *(Ditunda/dilewati sesuai permintaan pengguna)*
  - Wajib/opsional terkonfigurasi untuk peran penyetuju & administrator (`admin`, `ppk`, `ppspm`, `bendahara`).
- [x] **C2. Verifikasi Keaslian Dokumen Cetak (QR Code + Hash SHA-256)**
  - Simpan hash SHA-256 saat dokumen `.docx` dicetak pada `dokumen_administrasi` / lembar verifikasi, sertakan QR Code menuju halaman verifikasi keaslian dokumen, dan siapkan integrasi TTE BSrE (BSSN) jika diperlukan.
- [x] **C3. Otomasi Backup & Pemulihan (DRP)**
  - Jadwalkan backup terenkripsi untuk database + `storage/app/private` dengan retensi berkala serta dokumentasi prosedur restore.

---

## Verifikasi Sebelum Penutupan Rencana

1. Seluruh test suite lolos: `php artisan test` (termasuk feature test baru untuk rate limiting, security headers, akun nonaktif, ubah password, dan audit log).
2. Verifikasi header keamanan di response HTTP.
3. Hapus `docs/GOV_SECURITY_PLAN.md`, lalu perbarui:
   - `docs/SYSTEM_DEVELOPMENT.md` (bagian Keamanan, Audit Trail, & Operasional Production).
   - `CODEBASE_MAP.md` (middleware, controller, model, dan service baru).
