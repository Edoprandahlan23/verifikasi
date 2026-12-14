@extends('layouts.app')

@section('title', 'Penyelesaian Pengadaan')

@section('content')
@php $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp
<div class="page-head">
    <div>
        <h2 class="h2">Penyelesaian Pengadaan</h2>
        <p class="muted">Pencatatan nomor administratif (Kontrak, BST, SPP, SPM, SP2D) untuk transaksi yang telah lolos validasi akhir PPSPM.</p>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Nomor</th>
                    <th>Nama Transaksi</th>
                    <th class="r">Nominal</th>
                    <th>Pencatatan Nomor Administratif (Opsional)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transaksi as $p)
                    <tr>
                        <td class="nomor">{{ $p->nomor }}</td>
                        <td>
                            {{ $p->uraian }}
                            @if ($p->paket)
                                <br><span class="muted">{{ $p->paket->kode_rup }} — {{ $p->paket->nama }}</span>
                            @endif
                        </td>
                        <td class="r">{{ $rupiah($p->nominal) }}</td>
                        <td>
                            <form method="POST" action="{{ route('penyelesaian.simpan', $p) }}" style="display:grid; grid-template-columns:repeat(3, minmax(120px, 1fr)); gap:6px; align-items:center;">
                                @csrf
                                <input class="in sm" type="text" name="nomor_kontrak" value="{{ $p->paket->nomor_kontrak ?? '' }}" placeholder="No. Kontrak">
                                <input class="in sm" type="text" name="nomor_bast" value="{{ $p->paket->nomor_bast ?? '' }}" placeholder="No. BST / BAST">
                                <input class="in sm" type="text" name="nomor_spp" value="{{ $p->paket->nomor_spp ?? '' }}" placeholder="No. SPP">
                                <input class="in sm" type="text" name="nomor_spm" value="{{ $p->paket->nomor_spm ?? '' }}" placeholder="No. SPM">
                                <input class="in sm" type="text" name="nomor_sp2d" value="{{ $p->paket->nomor_sp2d ?? '' }}" placeholder="No. SP2D">
                                <button class="btn btn-navy btn-sm" type="submit">Simpan</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Belum ada transaksi yang selesai divalidasi PPSPM.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
