@extends('layouts.app')

@section('title', 'Jenis & Dokumen')

@section('content')
<div class="page-head">
    <div>
        <h2 class="h2">Jenis Pertanggungjawaban</h2>
        <p class="muted">Tambah atau hapus jenis, lalu atur daftar dokumen pada masing-masing jenis.</p>
    </div>
</div>

<form class="card" method="POST" action="{{ route('master.jenis.store') }}">
    @csrf
    <div class="card-title">Tambah Jenis Baru</div>
    <p class="card-sub">Setelah dibuat, Anda akan diarahkan untuk mengisi daftar dokumennya.</p>
    <div class="inline-form">
        <input class="in @error('nama') is-invalid @enderror" type="text" name="nama" value="{{ old('nama') }}" maxlength="150" required placeholder="Contoh: Belanja Modal">
        <button class="btn btn-gold" type="submit">+ Tambah Jenis</button>
    </div>
    @error('nama') <div class="field-error">{{ $message }}</div> @enderror
</form>

<div class="card" data-reveal>
    <div class="card-title">Daftar Jenis ({{ $jenisList->count() }})</div>
    <p class="card-sub">Jenis yang sudah dipakai pengajuan akan disembunyikan (bukan dihapus) agar pengajuan lama tetap utuh.</p>

    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:56px">No</th>
                    <th>Jenis</th>
                    <th class="c">Dokumen Lembar PPK</th>
                    <th class="c">Dokumen Lembar PPSPM</th>
                    <th class="c">Dipakai</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($jenisList as $j)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            <b>{{ $j->nama }}</b>
                            @if ($j->dok_ppk_count + $j->dok_ppspm_count === 0)
                                <span class="badge dikembalikan">belum ada dokumen</span>
                            @endif
                        </td>
                        <td class="c">{{ $j->dok_ppk_count }}</td>
                        <td class="c">{{ $j->dok_ppspm_count }}</td>
                        <td class="c">{{ $j->pengajuan_count }} pengajuan</td>
                        <td>
                            <div class="row-actions">
                                <a class="btn btn-navy btn-sm" href="{{ route('master.show', $j) }}">Kelola dokumen</a>
                                <form method="POST" action="{{ route('master.jenis.destroy', $j) }}"
                                      data-pesan="Hapus jenis &quot;{{ $j->nama }}&quot;?{{ $j->pengajuan_count > 0 ? ' Jenis ini sudah dipakai '.$j->pengajuan_count.' pengajuan, jadi hanya disembunyikan.' : '' }}"
                                      onsubmit="return confirm(this.dataset.pesan);">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada jenis.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
