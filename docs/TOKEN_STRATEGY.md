# Strategi Penghematan Token & Pencarian Efisien

Panduan praktik terbaik untuk menjaga penggunaan token tetap hemat, konteks tetap bersih, dan pencarian kode langsung mengarah ke fungsi yang dibutuhkan.

---

## 1. Arsitektur Dokumentasi Agent

Workspace ini menggunakan pemisahan 2 lapis agar *always-loaded context* tetap ringan:

1. **`AGENTS.md` (Ringkas, < 40 baris)**
   Dibaca otomatis di setiap sesi. Berisi aturan eksekusi ketat dan konvensi arsitektur tanpa instruksi boilerplate yang memboroskan context.
2. **`CODEBASE_MAP.md` (Peta Simbol & Route)**
   Indeks statis-kurasi berisi daftar **Fitur → File → Nama Fungsi**. sengaja **tidak** menyimpan nomor baris agar tidak cepat usang (*stale*) saat kode berubah.

---

## 2. Alur Kerja Agent: Search-First, Read-Targeted

Jangan pernah membaca file secara utuh untuk "mencari tahu isi file". Ikuti alur 4 langkah ini:

1. **Cek `CODEBASE_MAP.md`**
   Temukan file dan nama method yang relevan dengan fitur yang diminta.
2. **Cari Nomor Baris Exact (`rg` / `Select-String`)**
   ```powershell
   rg -n "function proses" app/Services/AlurPengajuan.php
   ```
   *(Atau di PowerShell tanpa ripgrep: `Select-String -Path app/Services/AlurPengajuan.php -Pattern "function proses"`)*
3. **Baca Hanya Range Baris yang Dibutuhkan**
   Gunakan `StartLine` dan `EndLine` (maksimal ~100–150 baris di sekitar fungsi target).
4. **Edit & Verifikasi Terarah**
   Jalankan test dengan filter spesifik, bukan seluruh suite jika tidak perlu:
   ```powershell
   php artisan test --filter=NamaTest
   ```

---

## 3. Daftar Larangan (Token Wasters)

- **Jangan baca** `composer.lock`, `package-lock.json`, `vendor/`, `node_modules/`, `storage/logs/`, `public/build/`.
- **Jangan baca ulang** file atau rentang baris yang sudah pernah dibaca di sesi yang sama (kecuali baru saja diubah).
- **Jangan jalankan** `Get-ChildItem -Recurse` ke root proyek; gunakan `CODEBASE_MAP.md` atau batasi ke subfolder spesifik (`app/Services/`).
- **Jangan tempel** isi file panjang di respons chat; cukup sebutkan link file + rentang baris.

---

## 4. Tips untuk Developer Saat Memberi Prompt

- **Sebutkan target spesifik:** Contoh: *"Perbaiki validasi pagu di `KelolaAnggaran::revisi`"* jauh lebih hemat token daripada *"Ada bug di revisi anggaran, tolong cek"*.
- **Gunakan `/compact`** ketika percakapan sudah panjang atau berpindah ke fitur lain.
- **Pecah tugas besar** menjadi per-fitur agar konteks tidak tercampur antara beberapa modul.

---

## 5. Memperbarui `CODEBASE_MAP.md`

Setiap kali Anda menambah Controller, Service, Model, atau method baru yang penting, perbarui `CODEBASE_MAP.md`. Untuk mengekstrak daftar semua fungsi di `app/` beserta nomor baris terkininya dengan cepat, jalankan perintah PowerShell berikut:

```powershell
Get-ChildItem -Path app -Recurse -Filter *.php | ForEach-Object {
    $rel = $_.FullName.Replace((Get-Location).Path + '\', '')
    $funcs = Select-String -Path $_.FullName -Pattern '^\s*(public|protected|private)?\s*(static\s+)?function\s+([a-zA-Z0-9_]+)' |
        ForEach-Object { $_.Matches[0].Groups[3].Value }
    if ($funcs) { "$rel => $($funcs -join ', ')" }
}
```
