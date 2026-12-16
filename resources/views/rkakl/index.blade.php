@extends('layouts.app')

@section('title', 'Manajemen RKAKL')

@section('content')
@php $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp

<div class="page-head">
    <div>
        <h2 class="h2">Manajemen RKAKL</h2>
        <p class="muted">Struktur anggaran (RO/KRO) tahun berjalan. Perubahan nominal dicatat lewat Revisi Anggaran.</p>
    </div>
</div>

<div class="card" data-reveal>
    <h3 class="card-title">Tambah RO/KRO</h3>
    <form method="POST" action="{{ route('rkakl.store') }}" class="rkakl-add-grid">
        @csrf
        <select class="in" name="parent_id" title="Induk RO/KRO (opsional)">
            <option value="">-- Tanpa Induk --</option>
            @foreach ($parentList ?? [] as $par)
                <option value="{{ $par->id }}" @selected((string) old('parent_id') === (string) $par->id)>{{ $par->kode }} — {{ \Illuminate\Support\Str::limit($par->nama, 28) }}</option>
            @endforeach
        </select>
        <div style="position:relative;">
            <input class="in" id="rkakl-kode" name="kode" value="{{ old('kode') }}" placeholder="Cari Kode RO/KRO/MAK…" maxlength="60" autocomplete="off" required>
            <div id="rkakl-dropdown" class="rkakl-dropdown" style="display:none;">
                @foreach ($posturList ?? [] as $pk)
                    <div class="rkakl-opt" data-kode="{{ $pk['kode'] }}" data-uraian="{{ $pk['uraian'] }}" style="padding:8px 12px; cursor:pointer; border-bottom:1px solid #f1f5f9; display:flex; gap:10px; align-items:baseline; font-size:.88rem;">
                        <span style="font-weight:700; color:#1e3a8a; min-width:95px; flex-shrink:0;">{{ $pk['kode'] }}</span>
                        <span style="color:#334155;">{{ $pk['uraian'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        <input class="in" id="rkakl-nama" name="nama" value="{{ old('nama') }}" placeholder="Nama (mis. Perlengkapan Komputer)" maxlength="255" required>
        <input class="in rupiah-input" type="text" inputmode="numeric" name="pagu" value="{{ old('pagu') ? number_format((float) old('pagu'), 0, ',', '.') : '' }}" placeholder="Nominal (Rp)" required>
        <button class="btn btn-navy" type="submit">Tambah</button>
    </form>
    <script>
    (function () {
        const kodeIn = document.getElementById('rkakl-kode');
        const namaIn = document.getElementById('rkakl-nama');
        const dd = document.getElementById('rkakl-dropdown');
        const opts = Array.from(dd.querySelectorAll('.rkakl-opt'));

        let ddAnim = null;
        let ddOpen = false;

        function showDd() {
            if (ddOpen) return;
            ddOpen = true;
            if (ddAnim) ddAnim.cancel();
            dd.style.display = 'block';
            ddAnim = dd.animate([
                { opacity: 0, transform: 'translateY(-6px) scale(.98)' },
                { opacity: 1, transform: 'translateY(0) scale(1)' }
            ], { duration: 180, easing: 'cubic-bezier(0.22, 0.61, 0.36, 1)' });
            ddAnim.onfinish = () => { ddAnim = null; };
        }

        function hideDd() {
            if (!ddOpen) return;
            ddOpen = false;
            if (ddAnim) ddAnim.cancel();
            ddAnim = dd.animate([
                { opacity: 1, transform: 'translateY(0) scale(1)' },
                { opacity: 0, transform: 'translateY(-4px) scale(.98)' }
            ], { duration: 140, easing: 'cubic-bezier(0.22, 0.61, 0.36, 1)' });
            ddAnim.onfinish = () => {
                ddAnim = null;
                if (!ddOpen) dd.style.display = 'none';
            };
        }

        function filterOpts() {
            const q = kodeIn.value.trim().toLowerCase();
            let visible = 0;
            opts.forEach(o => {
                const match = !q || o.dataset.kode.toLowerCase().includes(q) || o.dataset.uraian.toLowerCase().includes(q);
                o.style.display = match ? 'flex' : 'none';
                if (match) visible++;
            });
            if (visible > 0) showDd();
            else hideDd();
        }

        kodeIn.addEventListener('focus', filterOpts);
        kodeIn.addEventListener('input', filterOpts);

        opts.forEach(o => {
            o.addEventListener('mouseenter', () => o.style.background = '#f8fafc');
            o.addEventListener('mouseleave', () => o.style.background = '#fff');
            o.addEventListener('mousedown', function (e) {
                e.preventDefault();
                kodeIn.value = o.dataset.kode;
                namaIn.value = o.dataset.uraian;
                hideDd();
            });
        });

        document.addEventListener('click', function (e) {
            if (!kodeIn.contains(e.target) && !dd.contains(e.target)) {
                hideDd();
            }
        });
    })();
    </script>
</div>

<form class="card filters filters-2" method="GET" action="{{ route('rkakl.index') }}">
    <input class="in" name="q" value="{{ request('q') }}" placeholder="Cari kode / nama RO/KRO">
    <select class="in" name="status">
        <option value="">Semua status</option>
        @foreach (\App\Models\RoKro::STATUS_LABEL as $k => $v)
            <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
        @endforeach
    </select>
    <button class="btn btn-navy" type="submit">Terapkan</button>
</form>

<div class="card" data-reveal>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Kode</th><th>Nama RO/KRO</th><th class="r">Nominal Terbaru</th><th>Paket</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($items as $ro)
                    <tr>
                        <td class="nomor">{{ $ro->kode }}</td>
                        <td>{{ $ro->nama }}</td>
                        <td class="r">{{ $rupiah($ro->pagu) }}</td>
                        <td>{{ $ro->paket->nama ?? '-' }}</td>
                        <td>
                            <span class="badge {{ $ro->status === 'aktif' ? 'selesai' : ($ro->status === 'void' ? 'tolak' : 'dikembalikan') }}">{{ $ro->statusLabel() }}</span>
                        </td>
                        <td class="r"><a class="btn btn-outline btn-sm" href="{{ route('rkakl.show', $ro) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada RO/KRO.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($items->hasPages())
        <div class="pager">
            @if ($items->previousPageUrl()) <a href="{{ $items->previousPageUrl() }}">‹ Sebelumnya</a> @else <span class="off">‹ Sebelumnya</span> @endif
            <span>Halaman {{ $items->currentPage() }} dari {{ $items->lastPage() }}</span>
            @if ($items->nextPageUrl()) <a href="{{ $items->nextPageUrl() }}">Berikutnya ›</a> @else <span class="off">Berikutnya ›</span> @endif
        </div>
    @endif
</div>
@endsection
