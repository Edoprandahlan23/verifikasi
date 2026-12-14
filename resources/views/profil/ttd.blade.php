@extends('layouts.app')

@section('title', 'Tanda Tangan Saya')

@section('content')
    <div class="card" style="max-width:760px">
        <h3 class="card-title">Specimen Tanda Tangan</h3>
        <p class="card-sub">
            Gambar ini dicetak pada kolom tanda tangan di Lembar Verifikasi (Word dan Excel)
            setelah Anda menyetujui pengajuan. Selama belum disetujui, kolomnya dibiarkan kosong.
        </p>

        @if ($ada)
            <div style="border:2px dashed #cfd5ea;border-radius:14px;padding:18px;background:#fff;text-align:center;margin-bottom:18px">
                <img src="{{ route('profil.ttd.gambar') }}?v={{ time() }}" alt="Specimen tanda tangan" style="max-width:100%;max-height:180px">
            </div>
        @else
            <div class="note-box">Anda belum mengunggah specimen tanda tangan.</div>
        @endif

        <form method="POST" action="{{ route('profil.ttd.simpan') }}" enctype="multipart/form-data">
            @csrf
            <div class="field">
                <label class="lbl" for="ttd">{{ $ada ? 'Ganti gambar tanda tangan' : 'Pilih gambar tanda tangan' }}</label>
                <input class="in" style="padding-top:10px;height:auto" type="file" id="ttd" name="ttd" accept="image/png,image/jpeg" required>
                <div class="hint">
                    Format PNG atau JPG, maksimal 2 MB. Paling bagus PNG berlatar transparan.
                    Foto tanda tangan di atas kertas putih juga bisa, pastikan dipotong rapat dan terang.
                </div>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <button class="btn btn-navy" type="submit">Simpan Specimen</button>
            </div>
        </form>

        @if ($ada)
            <form method="POST" action="{{ route('profil.ttd.hapus') }}" style="margin-top:14px"
                  data-pesan="Hapus specimen tanda tangan Anda?" onsubmit="return confirm(this.dataset.pesan);">
                @csrf
                @method('DELETE')
                <button class="btn btn-danger btn-sm" type="submit">Hapus Specimen</button>
            </form>
        @endif
    </div>
@endsection
