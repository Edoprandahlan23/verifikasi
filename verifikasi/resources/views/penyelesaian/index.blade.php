@extends('layouts.app')

@section('title', 'Penyelesaian Pengadaan')

@section('content')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $bolehUbah = in_array(auth()->user()->peran, ['staf_ppk', 'ppk', 'bendahara', 'ppspm'], true);
@endphp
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
                                <span class="table-sub">{{ $p->paket->kode_rup }} — {{ $p->paket->nama }}</span>
                            @endif
                        </td>
                        <td class="r">{{ $rupiah($p->nominal) }}</td>
                        <td class="cell-stack">
                            <form method="POST" action="{{ route('penyelesaian.simpan', $p) }}" class="penyelesaian-form-grid">
                                @csrf
                                <div>
                                    <label class="lbl-sm mob-only-lbl">No. Kontrak</label>
                                    <input class="in sm @error('nomor_kontrak') is-invalid @enderror" type="text" name="nomor_kontrak" value="{{ $p->paket->nomor_kontrak ?? '' }}" maxlength="100" placeholder="No. Kontrak" @disabled(! $bolehUbah)>
                                </div>
                                <div>
                                    <label class="lbl-sm mob-only-lbl">No. BST / BAST</label>
                                    <input class="in sm @error('nomor_bast') is-invalid @enderror" type="text" name="nomor_bast" value="{{ $p->paket->nomor_bast ?? '' }}" maxlength="100" placeholder="No. BST / BAST" @disabled(! $bolehUbah)>
                                </div>
                                <div>
                                    <label class="lbl-sm mob-only-lbl">No. SPP</label>
                                    <input class="in sm @error('nomor_spp') is-invalid @enderror" type="text" name="nomor_spp" value="{{ $p->paket->nomor_spp ?? '' }}" maxlength="100" placeholder="No. SPP" @disabled(! $bolehUbah)>
                                </div>
                                <div>
                                    <label class="lbl-sm mob-only-lbl">No. SPM</label>
                                    <input class="in sm @error('nomor_spm') is-invalid @enderror" type="text" name="nomor_spm" value="{{ $p->paket->nomor_spm ?? '' }}" maxlength="100" placeholder="No. SPM" @disabled(! $bolehUbah)>
                                </div>
                                <div>
                                    <label class="lbl-sm mob-only-lbl">No. SP2D</label>
                                    <input class="in sm @error('nomor_sp2d') is-invalid @enderror" type="text" name="nomor_sp2d" value="{{ $p->paket->nomor_sp2d ?? '' }}" maxlength="100" placeholder="No. SP2D" @disabled(! $bolehUbah)>
                                </div>
                                @if ($errors->hasAny(['nomor_kontrak', 'nomor_bast', 'nomor_spp', 'nomor_spm', 'nomor_sp2d']))
                                    <div class="field-error penyelesaian-error">{{ $errors->first() }}</div>
                                @endif
                                @if ($bolehUbah)
                                    <button class="btn btn-navy btn-sm" type="submit">Simpan</button>
                                @endif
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
