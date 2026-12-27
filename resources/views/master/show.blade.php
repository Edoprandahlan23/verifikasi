@extends('layouts.app')

@section('title', 'Kelola Dokumen')

@section('content')
@php
    use App\Support\Peran;

    $keterangan = [
        'ppk' => 'Staf PPK mengunggah bukti → PPK memberi centang / silang',
        'ppspm' => 'Bendahara (BPP) mengunggah bukti → PPSPM memberi centang / silang',
    ];
@endphp

<div class="page-head">
    <div>
        <h2 class="h2">{{ $jenis->nama }}</h2>
        <p class="muted">Atur dokumen yang harus dilengkapi pada jenis ini.</p>
    </div>
    <a class="btn btn-outline" href="{{ route('master.index') }}">← Kembali ke daftar jenis</a>
</div>

@if ($berjalan > 0)
    <div class="note-box">
        Ada {{ $berjalan }} pengajuan jenis ini yang belum selesai. Dokumen yang ditambah akan ikut muncul di pengajuan tersebut,
        dan dokumen yang dihapus akan dilepas dari pengajuan tersebut. Pengajuan yang sudah selesai tidak berubah.
    </div>
@endif

@foreach ($dokumen as $set => $daftar)
    <div class="card" data-reveal>
        <div class="card-title">{{ Peran::LABEL_SET[$set] }} ({{ $daftar->count() }} dokumen)</div>
        <p class="card-sub">{{ $keterangan[$set] }}</p>

        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th style="width:56px">No</th>
                        <th>Dokumen</th>
                        <th>Sifat</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftar as $t)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $t->dokumen->nama ?? '-' }}</td>
                            <td>
                                @if ($t->wajib)
                                    <span class="badge proses">wajib</span>
                                @else
                                    <span class="badge na">opsional</span>
                                @endif
                            </td>
                            <td>
                                <div class="row-actions">
                                    <form method="POST" action="{{ route('master.dokumen.destroy', $t) }}"
                                          data-pesan="Hapus dokumen &quot;{{ $t->dokumen->nama ?? '' }}&quot; dari daftar ini?"
                                          onsubmit="return confirm(this.dataset.pesan);">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Belum ada dokumen. Tambahkan di bawah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('master.dokumen.store', $jenis) }}" class="mt-18">
            @csrf
            <input type="hidden" name="set" value="{{ $set }}">
            <div class="inline-form">
                <input class="in @error('nama') is-invalid @enderror" type="text" name="nama" value="{{ old('nama') }}" maxlength="255" required placeholder="Nama dokumen, contoh: Fotokopi NPWP">
                <label class="chk"><input type="checkbox" name="wajib" value="1" checked> Wajib</label>
                <button class="btn btn-gold" type="submit">+ Tambah Dokumen</button>
            </div>
            @error('nama') <div class="field-error">{{ $message }}</div> @enderror
        </form>
    </div>
@endforeach
@endsection
