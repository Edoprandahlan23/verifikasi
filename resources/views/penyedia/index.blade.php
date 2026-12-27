@extends('layouts.app')

@section('title', 'Master Penyedia')

@section('content')
<div class="page-head">
    <div>
        <h2 class="h2">Master Penyedia (Rekanan)</h2>
        <p class="muted">Daftar penyedia barang/jasa beserta data NPWP, status PKP, dan rekening bank.</p>
    </div>
    @if ($bisaKelola)
        <a class="btn btn-navy" href="{{ route('penyedia.create') }}">+ Tambah Penyedia</a>
    @endif
</div>

<div class="card" data-reveal>
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Nama Penyedia</th>
                    <th>NPWP</th>
                    <th>Status PKP</th>
                    <th>Bank &amp; Rekening</th>
                    <th>Kontak</th>
                    @if ($bisaKelola)<th class="r">Aksi</th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td>
                            <strong>{{ $item->nama }}</strong>
                            @if ($item->alamat)
                                <span class="table-sub">{{ $item->alamat }}</span>
                            @endif
                        </td>
                        <td>{{ $item->npwp ?: '-' }}</td>
                        <td>
                            @if ($item->is_pkp)
                                <span class="badge tag-ok">PKP</span>
                            @else
                                <span class="badge">Non-PKP</span>
                            @endif
                        </td>
                        <td>
                            @if ($item->nama_bank || $item->nomor_rekening)
                                {{ $item->nama_bank }} &middot; {{ $item->nomor_rekening }}
                                @if ($item->atas_nama_rekening)
                                    <span class="table-sub">a.n. {{ $item->atas_nama_rekening }}</span>
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $item->kontak ?: '-' }}</td>
                        @if ($bisaKelola)
                            <td class="r cell-nowrap">
                                <div class="row-actions">
                                    <a class="btn btn-outline btn-sm" href="{{ route('penyedia.edit', $item) }}">Ubah</a>
                                    <form method="POST" action="{{ route('penyedia.destroy', $item) }}" data-confirm="Hapus penyedia ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $bisaKelola ? 6 : 5 }}" class="empty">Belum ada data penyedia.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
