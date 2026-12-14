# Design System & UI Refactoring Guide (`DESIGN_UI.md`)

Dokumen ini menjadi pedoman standar antarmuka (UI/UX) untuk merapikan dan memodernisasi seluruh tampilan **Sistem Procurement & Realisasi Anggaran Kementerian** agar terasa **bersih, formal, profesional, padat informasi tanpa sesak, dan bebas dari pola tampilan generik (*AI-generated look*)**.

---

## 1. Filosofi Desain: *Quiet Institutional Precision*

Aplikasi keuangan dan pengadaan Kementerian dipakai setiap hari untuk memeriksa angka Rupiah, kode RO/KRO, dokumen kontrak, dan bukti pertanggungjawaban. Referensi kualitas visualnya adalah sistem kerja finansial & pemerintahan modern (*Stripe Dashboard*, *Linear*, *GOV.UK Design System*):
- **Konten & angka adalah fokus utama**, bukan dekorasi latar belakang.
- **Hirarki dibangun lewat tipografi, spasi, dan garis tipis (`1px`)**, bukan lewat warna-warni mencolok atau bayangan tebal.
- **Informasi penting langsung terlihat *above the fold*** tanpa terhalang banner promosi/sapaan berukuran raksasa.

---

## 2. Aturan Anti-AI-Slop (Yang Harus Dihilangkan)

Berdasarkan audit [app.blade.php](file:///C:/Users/HP/Downloads/IFPAS/verifikasi-main/resources/views/layouts/app.blade.php), pola berikut **dilarang** dan akan dihapus/diganti:

| Pola Lama / *AI-Generated* | Masalah | Aturan Pengganti (Standar Baru) |
|---|---|---|
| **Pill badge warna-warni (`border-radius: 999px`)** di setiap kolom tabel | Terlihat seperti template generik, berisik secara visual, memecah fokus saat membaca tabel | Gunakan **Status Dot + Teks** (`● Selesai`, `● Proses`) atau **Tag Persegi Tipis** (`border-radius: 4px`, border `1px`, latar netral) untuk kode (`LS`, `UP/GU`, `PKP`). |
| **Welcome Banner gradien gelap + emoji `👋`** (`padding: 32px`, `h2: 34px`) | Memakan ruang vertikal besar tanpa memberi informasi kerja | Ganti dengan **Page Header Ringkas** (judul `20px`, subjudul tanggal/peran 1 baris, tombol aksi utama di kanan). |
| **Stat Card bergradien + border navy + kotak ikon melayang (`.stat .ico`)** | Kesan template admin murah, teks angka Rp sering terpotong/meluber | Ganti dengan **Metric Strip / KPI Grid** latar putih datar, border `1px #E2E8F0`, pemisah bersih, angka `tabular-nums`, tanpa gradien & tanpa kotak ikon dekoratif. |
| **Sidebar lebar `300px` dengan item aktif pil kuning (`999px`)** | Menyempitkan tabel pada layar laptop 1366px/1440px dan terlalu kontras | Rampingkan sidebar menjadi **`244px`**, item navigasi `border-radius: 6px`, state aktif memakai latar transparan lembut + garis aksen kiri `3px` (`#F59E0B` / `#EAB308`). |
| **Font dasar terlalu besar (`17px`) & radius besar (`20px–22px`)** | Membuat form sangat panjang dan tabel sering scroll horizontal | Gunakan skala proporsional **`14px` base** (`line-height: 1.5`), card radius **`10px`**, input & tombol radius **`6px–8px`**. |
| **Drop shadow tebal (`0 6px 24px`)** | Membuat halaman terasa "mengambang" dan penuh | Gunakan **flat border `1px solid #E2E8F0`** dengan shadow sangat tipis hanya saat *elevated* (sticky topbar / dropdown). |
| **Inline `style="..."` acak di Blade** | Tidak konsisten antar halaman | Semua layout grid form, tabel, dan utilitas dipusatkan di stylesheet terstruktur. |

---

## 3. Palet Warna (*Quiet Neutral + Institutional Navy*)

Gunakan rasio **90% Netral (Putih & Abu-abu Slate)**, **8% Navy Instansi**, dan **2% Warna Semantik**:

```css
:root {
    /* Canvas & Surface */
    --bg-canvas: #F8FAFC;      /* Latar utama halaman */
    --bg-surface: #FFFFFF;     /* Latar card, tabel, input */
    --bg-subtle: #F1F5F9;      /* Hover tabel, header tabel */

    /* Border */
    --border: #E2E8F0;         /* Border utama card & tabel */
    --border-strong: #CBD5E1;  /* Border input & tombol outline */

    /* Typography */
    --text-primary: #0F172A;   /* Judul & teks utama */
    --text-secondary: #475569; /* Subjudul, label sekunder */
    --text-muted: #64748B;     /* Hint, metadata, table header */

    /* Brand (Instansi) */
    --navy-900: #0F172A;       /* Sidebar background */
    --navy-800: #1E293B;       /* Primary button & sidebar hover */
    --navy-700: #334155;       /* Hover tombol primary */
    --accent: #D97706;         /* Aksen tipis garis aktif (bukan blok besar) */

    /* Semantic (Hanya untuk titik status, teks, & alert border-left) */
    --ok: #15803D;
    --ok-soft: #F0FDF4;
    --warn: #B45309;
    --warn-soft: #FFFBEB;
    --err: #B91C1C;
    --err-soft: #FEF2F2;
    --info: #1D4ED8;
    --info-soft: #EFF6FF;
}
```

---

## 4. Tipografi & Penulisan Angka

- **Font Utama:** `Plus Jakarta Sans`, fallback `Inter`, `system-ui`, `sans-serif`.
- **Aturan Angka Keuangan (Wajib):** Seluruh kolom nominal Rupiah, pagu, kode RO/KRO, kode RUP, NPWP, dan tanggal **wajib** memakai:
  ```css
  font-variant-numeric: tabular-nums;
  ```
  agar digit lurus vertikal saat dibandingkan di tabel.

| Elemen | Ukuran | Ketebalan | Warna |
|---|---|---|---|
| Judul Halaman (`h1` / `.page-title`) | `20px` | `700` | `--text-primary` |
| Judul Seksi / Card (`.card-title`) | `15px` | `600` | `--text-primary` |
| Body / Isi Tabel / Input | `14px` | `400`–`500` | `--text-primary` |
| Header Tabel (`th`) | `12px` | `600` (uppercase, `letter-spacing: .04em`) | `--text-muted` |
| Label Form (`label`) | `13px` | `600` | `--text-secondary` |
| Hint / Metadata | `12.5px` | `400` | `--text-muted` |
| Angka KPI Utama | `22px`–`26px` | `700` (`tabular-nums`) | `--text-primary` |

---

## 5. Layout & Sistem Spasi (8px Grid)

1. **Sidebar (`244px` fixed desktop, drawer pada `< 960px`):**
   - Latar solid `--navy-900` (`#0F172A`), tanpa gradien.
   - Header brand ringkas (`padding: 16px`), logo `34px`, nama aplikasi 2 baris padat.
   - Grup menu menggunakan label `11px` uppercase (`color: #64748B`).
   - Item menu: `padding: 8px 12px`, `border-radius: 6px`, `font-size: 13.5px`, ikon `16px`.
   - Item aktif: latar `rgba(255,255,255,0.08)`, teks `#FFFFFF`, dan garis indikator kiri `3px solid #F59E0B`.
2. **Topbar (`56px` height, sticky):**
   - Latar `#FFFFFF`, border bawah `1px solid var(--border)` (tanpa shadow tebal).
   - Kiri: Judul halaman aktif / breadcrumb.
   - Kanan: Nama pengguna + peran sebagai teks sekunder ringkas (misal `Budi Santoso · Staff PPK`), **tanpa** kotak `.badge-role` besar.
3. **Area Konten:**
   - `padding: 24px 28px`, `max-width: 1280px`, `margin: 0 auto`.

---

## 6. Spesifikasi Komponen Kunci

### A. Status Indicator (Pengganti Pill Badge)
Tidak lagi menggunakan kapsul bulat penuh warna-warni. Gunakan dua pola tegas:
1. **Status Proses (Dot + Text):**
   - `● Selesai` (titik `7px` hijau `--ok`, teks `13px` medium `#0F172A`)
   - `● Proses PPK` (titik `7px` biru `--info`)
   - `● Dikembalikan` (titik `7px` amber `--warn`)
   - `● Void / Ditolak` (titik `7px` merah `--err`)
2. **Kode Klasifikasi (`LS`, `UP/GU`, `PKP`, `Non-PKP`):**
   - Kotak tipis (`padding: 2px 7px`, `border-radius: 4px`, `font-size: 12px`, `font-weight: 600`, `border: 1px solid var(--border-strong)`, latar `--bg-subtle`, teks `--text-secondary`).

### B. KPI / Metric Strip (Dashboard & Realisasi)
- Satu kontainer putih `border: 1px solid var(--border)`, `border-radius: 10px`, dibagi menjadi 3 atau 4 kolom dengan garis pemisah vertikal `1px solid var(--border)`.
- Isi tiap sel:
  1. Label kecil (`12.5px`, `--text-muted`)
  2. Angka utama (`22px`, `font-weight: 700`, `tabular-nums`)
  3. Keterangan / tautan aksi halus (`12.5px`, `--text-secondary`)
- **Tanpa** latar gradien, **tanpa** border berwarna, dan **tanpa** kotak ikon dekoratif.

### C. Tabel Data Keuangan & Pengadaan
- Dibungkus dalam `.card` tanpa padding berlebih di sisi kiri-kanan tabel (*edge-to-edge table inside card*).
- Header `th`: latar `--bg-canvas`, border bawah `1px solid var(--border)`, teks `12px` uppercase `--text-muted` (tanpa border-radius di sudut `th`).
- Baris `td`: `padding: 11px 16px`, border bawah `1px solid var(--border)`, hover baris `--bg-canvas`.
- Kolom angka & aksi rata kanan (`.r`), aksi berupa link teks tegas atau tombol outline kecil (`height: 30px`, `font-size: 12.5px`).

### D. Form Terstruktur (Paket, Penyedia, Realisasi, Revisi)
- Lebar optimal `max-width: 820px`.
- Kelompokkan field ke dalam **Section** dengan judul seksi `14px` bold + deskripsi 1 baris + garis pembatas `1px solid var(--border)` (bukan menumpuk 15+ input tanpa struktur).
- Input & Select: `height: 38px`, `padding: 0 12px`, `border: 1px solid var(--border-strong)`, `background: #FFFFFF`, `border-radius: 6px`, `font-size: 14px`.
- Focus state: `border-color: var(--navy-800)` + `box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.08)`.
- Action bar di bawah form: tombol utama (**Simpan**) di kiri, tombol sekunder (**Batal**) di sebelah kanan, dipisahkan garis atas tipis.

### E. Alert & Notifikasi (Flash / Note Box)
- Gunakan gaya **left-accent bar** (`border: 1px solid var(--border)`, `border-left: 3px solid var(--warn / --ok / --err)`, `background: #FFFFFF` atau tint sangat tipis, `border-radius: 6px`, `padding: 10px 14px`, `font-size: 13.5px`).

### F. Stepper Verifikasi & Tombol `✓ / ✗` (PPK & PPSPM)
- Stepper dibuat lebih ramping (`dot: 28px`, garis `2px`, teks `12.5px`).
- Tombol `✓` dan `✗` tetap mudah diklik (`36px x 36px`, `border-radius: 6px` kotak membulat alih-alih lingkaran besar `44px`) dengan kontras tinggi saat terpilih.

---

## 7. Rencana Penerapan Refactoring UI

Urutan pengerjaan agar perubahan rapi dan tidak merusak fungsionalitas:
1. **Tahap 1 — Fondasi CSS & Layout Utama:**
   - Memisahkan CSS dari inline `<style>` di `resources/views/layouts/app.blade.php` ke file terstruktur `public/css/app.css`.
   - Merampingkan sidebar (`244px`), topbar (`56px`), tipografi (`14px` base + `tabular-nums`), sistem tombol, form, tabel, status dot, dan tag kotak tipis.
2. **Tahap 2 — Dashboard (`dashboard.blade.php` & `dashboard_anggaran.blade.php`):**
   - Menghapus welcome banner gradien + emoji `👋`.
   - Mengganti stat card gradien menjadi **Metric Strip** datar & rapi.
3. **Tahap 3 — Modul Pengadaan & Master (`paket/*`, `penyedia/*`, `realisasi/*`, `rkakl/*`, `revisi/*`, `master/*`):**
   - Mengubah semua tabel menjadi gaya *edge-to-edge* bersih dengan `tabular-nums`.
   - Mengelompokkan form panjang (`paket/form.blade.php`, `penyedia/form.blade.php`) menjadi seksi-seksi yang jelas.
   - Mengganti seluruh pill badge menjadi **Status Dot** atau **Tag Persegi Tipis**.
4. **Tahap 4 — Halaman Verifikasi & Login (`pengajuan/*`, `auth/login.blade.php`):**
   - Merapikan stepper verifikasi, checklist dokumen, tombol `✓ / ✗`, dan halaman login agar seragam dengan sistem desain baru.
