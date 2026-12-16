# DESIGN.md — Upgrade UI/UX IFPAS (Modern, Smooth, Motion)

Dokumen ini adalah rancangan upgrade UI/UX untuk IFPAS (Laravel + Blade, CSS di [public/css/app.css](public/css/app.css), layout di [resources/views/layouts/app.blade.php](resources/views/layouts/app.blade.php)). Ini menggantikan arah visual di `DESIGN_UI.md` yang memakai palet slate. **Tema warna yang berlaku adalah tema warna yang sekarang dipakai aplikasi, dan tidak diubah.**

## 1. Prinsip

1. **Warna dikunci.** Semua token warna di §2 diambil apa adanya dari `:root` saat ini. Upgrade hanya menyentuh bentuk, spasi, kedalaman, dan gerak.
2. **Modern tapi tetap institusional.** Bersih, padat informasi, angka mudah dibaca. Gerak harus membantu pengguna memahami perubahan, tidak dipakai sebagai hiasan.
3. **Cepat terasa.** Respons visual maksimal 150 ms untuk hover/press, 200–300 ms untuk transisi elemen, dan tidak lebih dari 500 ms untuk animasi masuk.
4. **Aksesibel.** Hormati `prefers-reduced-motion`, fokus keyboard selalu terlihat, kontras teks minimal WCAG AA.
5. **Ringan.** Hanya CSS dan JS vanila kecil. Tidak ada library animasi. Animasi hanya memakai `transform` dan `opacity`.

## 2. Token Warna (TIDAK DIUBAH)

| Token | Nilai | Peran |
|---|---|---|
| `--bg-canvas` | `#f3f5fb` | latar halaman |
| `--bg-surface` | `#ffffff` | card, tabel, input |
| `--bg-subtle` | `#eef2fb` | header tabel, hover |
| `--border` / `--border-strong` | `#dfe5f2` / `#c8d2e8` | garis |
| `--text-primary` / `-secondary` / `-muted` | `#151a3d` / `#4b5377` / `#647096` | teks |
| `--navy-950/900/800/700` | `#141941` / `#1b2150` / `#232b66` / `#2d3780` | sidebar, tombol navy |
| `--primary` / `--primary-soft` | `#2563eb` / `#e8efff` | link, fokus, aksen aksi |
| `--accent` / `--accent-soft` | `#ffcc00` / `#fff4d6` | penanda aktif, highlight |
| `--ok` / `--warn` / `--err` / `--info` | `#146c43` / `#b45309` / `#b42318` / `#1d4ed8` | status (+ varian `-soft`) |

Warna turunan yang diizinkan hanya berupa **opasitas dari token di atas**, misalnya `rgba(27,33,80,.08)` untuk bayangan dan `rgba(255,255,255,.14)` untuk hover di sidebar. Tidak boleh menambah hue baru.

## 3. Token Baru (non-warna)

Tambahkan ke `:root` di `public/css/app.css`:

```css
:root {
  /* Radius */
  --r-sm: 8px;  --r-md: 12px;  --r-lg: 16px;  --r-pill: 999px;

  /* Elevasi (bertingkat, memakai warna navy yang sudah ada) */
  --shadow-sm: 0 1px 2px rgba(27,33,80,.05);
  --shadow-md: 0 4px 12px rgba(27,33,80,.07), 0 1px 3px rgba(27,33,80,.05);
  --shadow-lg: 0 12px 28px -6px rgba(27,33,80,.14);
  --ring: 0 0 0 3px rgba(37,99,235,.18);          /* fokus, dari --primary */

  /* Gerak */
  --ease-out: cubic-bezier(.22,.61,.36,1);
  --ease-spring: cubic-bezier(.34,1.56,.64,1);
  --dur-fast: 120ms;  --dur-base: 200ms;  --dur-slow: 320ms;
}
```

Aturan: ganti semua `transition: all .15s ease` dan deklarasi `transition` ganda pada `.topbar` (saat ini ada 6 baris yang saling menimpa) dengan satu deklarasi per komponen, yang hanya menyebut properti yang berubah.

## 4. Tipografi

- Font tetap **Plus Jakarta Sans**. Kurangi bobot yang dimuat menjadi 400/500/600/700 (halaman login saat ini memuat Outfit dan 800 tambahan, hapus).
- Tambahkan `font-display: swap` (sudah lewat parameter Google Fonts) dan `preconnect` ke `fonts.gstatic.com` dengan `crossorigin`.
- Skala: h1 halaman `22px/700`, judul card `15px/600`, isi `14px`, label `13px/600`, th `12px/600` uppercase `.04em`, KPI `26px/700`.
- Angka Rupiah, kode RO/KRO, RUP, NPWP, dan tanggal wajib `font-variant-numeric: tabular-nums`.
- Judul memakai `letter-spacing: -.01em` dan `text-wrap: balance`.

## 5. Layout

| Area | Spesifikasi |
|---|---|
| Sidebar | 252px, latar `--navy-900`. Di bawah 960px menjadi drawer dengan overlay. |
| Topbar | 64px, sticky, `backdrop-filter: blur(10px)` pada latar putih 92%. Bayangan muncul hanya setelah halaman di-scroll (lihat §8.5). |
| Konten | `padding: 28px`, `max-width: 1280px`, tengah. |
| Grid | 12 kolom lewat `grid-template-columns: repeat(auto-fit, minmax(240px,1fr))` untuk KPI dan kartu. |
| Spasi | skala 4/8/12/16/24/32. |

## 6. Komponen

### 6.1 Sidebar
- Item: radius 10px, tinggi 38px. Hover `rgba(255,255,255,.12)` dengan ikon bergeser `translateX(2px)`.
- Item aktif: tetap latar putih + teks navy (sesuai tema saat ini), ditambah penanda kiri 3px `--accent` (`#ffcc00`).
- **Indikator aktif bergeser halus** antar menu: satu elemen `.nav-indicator` yang dianimasikan dengan `transform: translateY()` (opsional, lihat §8.4).
- Footer: tombol keluar memakai hover `background rgba(255,255,255,.18)`, tanpa inline style.

### 6.2 Tombol
- Tinggi 38px (`.btn-sm` 32px), radius `--r-sm`, bobot 600.
- Hover: naik 1px (`translateY(-1px)`) dan bayangan `--shadow-md`. Active: `translateY(0) scale(.98)`.
- `.btn-navy` hover berubah ke `--navy-700`. `.btn-outline` hover berubah ke `--bg-subtle` dengan border `--primary`.
- **Loading state**: tombol submit mendapat `.is-loading` (spinner 14px, teks tetap, `pointer-events:none`) saat form dikirim. Ini mencegah klik ganda pada transaksi keuangan.
- Fokus keyboard: `outline: none; box-shadow: var(--ring)`.

### 6.3 Card
- Latar putih, border 1px `--border`, radius `--r-md`, `--shadow-sm`.
- Card yang bisa diklik (KPI, quick-btn): hover `translateY(-2px)` + `--shadow-lg` + border `--border-strong`.
- Hapus kotak ikon `.kpi-ico` yang berbayang. Ganti dengan ikon 18px tanpa kotak, atau kotak `--primary-soft` datar.

### 6.4 Tabel
- Header sticky di dalam `.table-wrap` (`position: sticky; top: 0`), latar `--bg-subtle`.
- Baris: hover `background: var(--bg-subtle)` dengan transisi 120ms. Aksi baris (`.row-actions`) muncul penuh saat hover dan tetap terlihat di layar sentuh.
- Kolom angka rata kanan. Tidak ada zebra.
- Empty state (`.empty`): ilustrasi ikon SVG sederhana + 1 kalimat + tombol aksi.

### 6.5 Form
- Input 40px, radius `--r-sm`, border `--border-strong`.
- Fokus: border `--primary` + `--ring`. Transisi `border-color` dan `box-shadow` 150ms.
- Error: border `--err` + pesan 12.5px dengan animasi *shake* kecil satu kali (4px, 240ms).
- Kelompokkan field panjang ke dalam seksi (judul + deskripsi + garis). Lebar form maksimal 820px.
- Label melayang tidak dipakai. Label tetap di atas agar mudah dipindai.

### 6.6 Status & badge
- Badge `.badge` memakai pola **dot + teks** dengan warna semantik yang ada (`--ok`, `--info`, `--warn`, `--err`). Status "proses" boleh memakai dot berdenyut (`pulse` 2s).
- Tag kode (`LS`, `UP/GU`, `PKP`): kotak radius 6px, latar `--bg-subtle`, border `--border`.
- Ganti partial [badge.blade.php](resources/views/partials/badge.blade.php) yang masih memakai kelas Tailwind (`bg-blue-100` dll.) agar memakai `.badge` yang sama dengan halaman lain.

### 6.7 Flash / notifikasi
- Gaya *toast*: muncul dari kanan atas (`translateX(24px)` ke 0 + fade), hilang otomatis setelah 5 detik, bisa ditutup. Warna tetap `--ok-soft`/`--err-soft` dengan garis kiri 3px.
- Peran ARIA: `role="status"` untuk sukses, `role="alert"` untuk error.

### 6.8 Stepper verifikasi & tombol ✓/✗
- Garis penghubung stepper terisi dengan animasi `width` 350ms saat tahap selesai.
- Tombol ✓/✗ 36×36px. Saat dipilih: `scale(1.06)` dengan `--ease-spring`, warna `--ok` / `--err`.

### 6.9 Progress & grafik
- `.prog-fill` dan donut dianimasikan dari 0 ke nilai saat masuk viewport (§7.3).
- Angka KPI dihitung naik (*count-up*, 700ms) saat pertama tampil.

### 6.10 Login
- Hapus latar gradien biru-ungu dan kaca buram saat ini. Pakai `--bg-canvas` dengan panel kiri `--navy-900` (logo + slogan) dan panel kanan form putih.
- Kartu login masuk dengan fade-up. Tombol Masuk punya loading state. Tombol tampilkan/sembunyikan kata sandi.
- Pindahkan `<style>` inline dari [login.blade.php](resources/views/auth/login.blade.php) ke `app.css` (atau `login.css`).

## 7. Motion System

### 7.1 Aturan umum
| Jenis | Durasi | Easing |
|---|---|---|
| Hover, press, fokus | 120–150ms | `--ease-out` |
| Dropdown, toast, drawer | 200–260ms | `--ease-out` |
| Masuk halaman, kartu | 320–450ms | `--ease-out` |
| Penekanan (centang, pilihan) | 250ms | `--ease-spring` |

Jangan menganimasikan `width/height/top/left` pada elemen besar. Gunakan `transform` dan `opacity`.

### 7.2 Page load yang halus
1. **Fade-up konten**: `.content > .container > *` masuk dengan `opacity 0→1` dan `translateY(8px)→0`, *stagger* 40ms per elemen (maksimal 8 elemen).
2. **Progress bar navigasi** tipis (2px, warna `--accent`) di atas layar saat berpindah halaman (di-trigger saat klik tautan internal / submit form, selesai saat `pageshow`).
3. **Skeleton loading** untuk blok yang berat (grafik, tabel besar): kotak abu `--bg-subtle` dengan *shimmer* (`linear-gradient` bergeser 1.4s).
4. **Fonts**: `display=swap` agar teks tidak tertahan.
5. Tambahkan `<link rel="preload" as="style">` untuk `app.css` dan `defer` pada skrip. Dengan Vite sudah tersedia di proyek (`resources/css/app.css`), pertimbangkan memindahkan CSS ke pipeline Vite untuk minify dan hash cache.

### 7.3 Reveal saat scroll
Elemen dengan atribut `data-reveal` mendapat kelas `.in-view` lewat `IntersectionObserver` (threshold 0.15, sekali jalan). Dipakai untuk KPI, card grafik, dan daftar panjang.

### 7.4 Transisi antar halaman
Gunakan **View Transitions API** untuk navigasi satu dokumen yang sama-asal:

```css
@view-transition { navigation: auto; }
::view-transition-old(root) { animation: fade-out .15s var(--ease-out); }
::view-transition-new(root) { animation: fade-up .25s var(--ease-out); }
```
Browser yang tidak mendukung akan jatuh ke fade-up biasa (§7.2). Sidebar dan topbar diberi `view-transition-name` agar tidak ikut berkedip.

### 7.5 Reduced motion (wajib)
```css
@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after {
    animation-duration: .01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: .01ms !important;
    scroll-behavior: auto !important;
  }
}
```

## 8. Implementasi

### 8.1 CSS inti (tambahkan di `public/css/app.css`)
```css
/* Entrance */
@keyframes fade-up { from { opacity:0; transform: translateY(8px); } to { opacity:1; transform:none; } }
.container > * { animation: fade-up var(--dur-slow) var(--ease-out) both; }
.container > *:nth-child(2) { animation-delay: 40ms; }
.container > *:nth-child(3) { animation-delay: 80ms; }
.container > *:nth-child(4) { animation-delay: 120ms; }
.container > *:nth-child(n+5) { animation-delay: 160ms; }

/* Reveal on scroll */
[data-reveal] { opacity:0; transform: translateY(12px);
  transition: opacity var(--dur-slow) var(--ease-out), transform var(--dur-slow) var(--ease-out); }
[data-reveal].in-view { opacity:1; transform:none; }

/* Buttons */
.btn { transition: transform var(--dur-fast) var(--ease-out),
                   box-shadow var(--dur-fast) var(--ease-out),
                   background-color var(--dur-fast), border-color var(--dur-fast); }
.btn:hover  { transform: translateY(-1px); box-shadow: var(--shadow-md); }
.btn:active { transform: scale(.98); box-shadow: none; }
.btn:focus-visible, .in:focus-visible, .nav a:focus-visible { outline:none; box-shadow: var(--ring); }
.btn.is-loading { pointer-events:none; opacity:.85; position:relative; }
.btn.is-loading::after { content:""; width:14px; height:14px; margin-left:8px; border-radius:50%;
  border:2px solid currentColor; border-right-color:transparent; animation: spin .7s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

/* Cards */
.card, .kpi-card, .quick-btn { transition: transform var(--dur-base) var(--ease-out),
  box-shadow var(--dur-base) var(--ease-out), border-color var(--dur-base); }
.kpi-card:hover, .quick-btn:hover { transform: translateY(-2px); box-shadow: var(--shadow-lg); }

/* Table rows */
table.tbl tbody tr { transition: background-color var(--dur-fast); }
table.tbl tbody tr:hover { background: var(--bg-subtle); }

/* Skeleton */
.skeleton { background: linear-gradient(90deg, var(--bg-subtle) 25%, #fff 50%, var(--bg-subtle) 75%);
  background-size: 200% 100%; animation: shimmer 1.4s infinite; border-radius: var(--r-sm); }
@keyframes shimmer { to { background-position: -200% 0; } }

/* Pulse dot untuk status proses */
.badge.proses::before { animation: pulse 2s ease-in-out infinite; }
@keyframes pulse { 50% { opacity:.35; } }

/* Top progress bar */
#nprogress { position:fixed; top:0; left:0; height:2px; width:0; background: var(--accent);
  z-index:100; transition: width .3s var(--ease-out), opacity .3s; }
```

### 8.2 JS ringan (tambahkan di `layouts/app.blade.php`, satu blok `<script defer>`)
```js
// 1. Reveal saat scroll
const io = new IntersectionObserver(es => es.forEach(e => {
  if (e.isIntersecting) { e.target.classList.add('in-view'); io.unobserve(e.target); }
}), { threshold: .15 });
document.querySelectorAll('[data-reveal]').forEach(el => io.observe(el));

// 2. Loading state pada submit (cegah klik ganda) + progress bar
document.addEventListener('submit', e => {
  const b = e.target.querySelector('button[type=submit]:not([data-no-loading])');
  if (b) setTimeout(() => b.classList.add('is-loading'), 0);   // setelah form terkirim
  bar(70);
});
document.addEventListener('click', e => {
  const a = e.target.closest('a[href]');
  if (a && a.origin === location.origin && !a.target && !e.metaKey && !e.ctrlKey && !a.hash) bar(60);
});
window.addEventListener('pageshow', () => document.querySelectorAll('.is-loading')
  .forEach(b => b.classList.remove('is-loading')));
function bar(w){ let n=document.getElementById('nprogress');
  if(!n){ n=document.createElement('div'); n.id='nprogress'; document.body.appendChild(n); }
  n.style.opacity=1; n.style.width=w+'%'; }

// 3. Count-up untuk angka KPI: <b class="kpi-val" data-count="1250000">
document.querySelectorAll('[data-count]').forEach(el => {
  const to = +el.dataset.count, t0 = performance.now(), d = 700;
  const f = new Intl.NumberFormat('id-ID');
  (function tick(t){ const p = Math.min((t-t0)/d,1);
    el.textContent = f.format(Math.round(to*(1-Math.pow(1-p,3))));
    if (p<1) requestAnimationFrame(tick); })(t0);
});

// 4. Bayangan topbar setelah scroll
const tb = document.querySelector('.topbar');
addEventListener('scroll', () => tb.classList.toggle('scrolled', scrollY > 4), { passive:true });

// 5. Toast flash tertutup otomatis
document.querySelectorAll('.flash').forEach(f => setTimeout(() => f.classList.add('hide'), 5000));
```
Respek `prefers-reduced-motion` pada count-up dengan `if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;` sebelum animasi dan tampilkan nilai akhir langsung.

### 8.3 Perubahan Blade
- `layouts/app.blade.php`: pindahkan semua `style="..."` inline (footer sidebar, tombol keluar, header topbar) ke kelas (`.side-foot`, `.btn-logout`, `.topbar-left`). Tambahkan `<meta name="theme-color" content="#1b2150">`.
- `dashboard*.blade.php`: tambahkan `data-reveal` pada card, `data-count` pada angka KPI.
- `partials/badge.blade.php`: ganti kelas Tailwind menjadi `<span class="badge {{ $status }}">`.
- Form panjang: bungkus dengan `<fieldset class="form-section">`.

### 8.4 Indikator menu aktif bergeser (opsional, tahap akhir)
Satu `div.nav-indicator` absolut di dalam `.nav`. JS membaca `offsetTop` dan `offsetHeight` item `.active` lalu menyetel `transform: translateY()` dan `height`, dengan `transition: transform .25s var(--ease-out)`. Karena halaman dimuat ulang tiap navigasi, efek ini terlihat nyata hanya jika View Transitions (§7.4) aktif. Jika tidak, lewati bagian ini.

### 8.5 Topbar saat scroll
```css
.topbar { transition: box-shadow var(--dur-base); box-shadow: none; }
.topbar.scrolled { box-shadow: var(--shadow-md); }
```

## 9. Responsif & Aksesibilitas

- Breakpoint: 1200 / 960 / 640. Di bawah 960px sidebar menjadi drawer (transisi `transform` 220ms + overlay fade). Kunci scroll body saat drawer terbuka.
- Tabel lebar tetap bisa digulir horizontal dalam `.table-wrap` dengan bayangan tepi.
- Target sentuh minimal 40×40px.
- Seluruh gerak mati di bawah `prefers-reduced-motion`.
- `:focus-visible` terlihat di semua elemen interaktif. Ikon-only button wajib `aria-label`.
- Hindari informasi hanya lewat warna: status selalu disertai teks.

## 10. Rencana Pengerjaan

| Tahap | Cakupan | Berkas utama |
|---|---|---|
| 1. Fondasi | Token (§3), bersihkan transisi ganda, reduced-motion, fokus ring | `public/css/app.css` |
| 2. Layout | Hapus inline style, sidebar/topbar baru, progress bar, scroll shadow | `layouts/app.blade.php` |
| 3. Komponen | Tombol (loading), card, tabel, form, badge, toast | `app.css`, `partials/badge.blade.php` |
| 4. Dashboard | KPI count-up, reveal, skeleton grafik | `dashboard*.blade.php` |
| 5. Modul | Form seksi + tabel di paket, penyedia, realisasi, rkakl, revisi, master, pengajuan | `resources/views/**` |
| 6. Login | Layout dua panel, loading, toggle sandi | `auth/login.blade.php` |
| 7. Polish | View Transitions, indikator nav, audit kinerja & aksesibilitas | semua |

Setiap tahap bisa dirilis sendiri dan tidak mengubah logika backend.

## 11. Kriteria Selesai

- Tidak ada nilai warna baru di luar §2 (periksa dengan `grep` heksadesimal pada `app.css`).
- Tidak ada `transition: all` dan tidak ada deklarasi `transition` ganda pada satu selektor.
- Tidak ada `style="..."` inline pada layout dan halaman login.
- Lighthouse: Performance ≥ 90, Accessibility ≥ 95 pada halaman dashboard dan login.
- CLS < 0.05 (tidak ada lompatan layout saat animasi masuk atau saat font dimuat).
- Semua tombol submit menampilkan loading state, dan semua halaman lolos uji dengan `prefers-reduced-motion: reduce`.
- Test yang ada (`tests/Feature/ProcurementEndToEndTest.php`) tetap lulus.
