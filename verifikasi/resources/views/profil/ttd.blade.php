@extends('layouts.app')

@section('title', 'Tanda Tangan Saya')

@section('content')
<div class="page-head">
    <div>
        <h2 class="h2">Specimen Tanda Tangan</h2>
        <p class="muted">Digunakan otomatis pada kolom tanda tangan Lembar Verifikasi (Word &amp; Excel) setelah Anda menyetujui pengajuan.</p>
    </div>
</div>

<div class="ttd-wrap">
    <div class="card" data-reveal>
    @if (! $ada)
        <div class="note-box">Anda belum mengunggah specimen tanda tangan. Selama belum diunggah, kolom tanda tangan pada dokumen dibiarkan kosong.</div>
    @endif

    <form method="POST" action="{{ route('profil.ttd.simpan') }}" enctype="multipart/form-data" id="ttdForm">
        @csrf
        @error('ttd') <div class="field-error">{{ $message }}</div> @enderror
        <div class="ttd-grid">
            <div class="ttd-preview" id="ttdPreviewBox">
                @if ($ada)
                    <img id="ttdPreviewImg" src="{{ route('profil.ttd.gambar') }}?v={{ time() }}" alt="Specimen tanda tangan">
                    <span class="dropzone-sub" id="ttdPreviewCap">Specimen aktif saat ini</span>
                @else
                    <svg id="ttdEmptyIco" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" style="color: var(--text-muted); opacity: .7;"><path d="M3 17c3-6 5-9 6-9s0 6 2 6 3-4 4-4 1 3 3 3"/><path d="M3 21h18"/></svg>
                    <img id="ttdPreviewImg" src="" alt="Pratinjau specimen" style="display:none;">
                    <span class="ttd-preview-empty" id="ttdPreviewCap">Pratinjau tanda tangan akan tampil di sini</span>
                @endif
            </div>

            <div class="dropzone" id="ttdDropzone">
                <input type="file" id="ttd" name="ttd" accept="image/png,image/jpeg" required>
                <div class="dropzone-ico">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                </div>
                <div class="dropzone-title">{{ $ada ? 'Ganti gambar tanda tangan' : 'Pilih atau seret gambar tanda tangan' }}</div>
                <div class="dropzone-sub">Format PNG atau JPG, maks. 2 MB. Disarankan PNG transparan atau foto di kertas putih yang terang.</div>
                <span class="dropzone-file" id="ttdFileName" style="display:none;"></span>
            </div>
        </div>

        <div class="ttd-actions">
            <button class="btn btn-navy" type="submit">Simpan Specimen</button>
            @if ($ada)
                <button class="btn btn-danger btn-sm" type="button" onclick="window.ifpasConfirm('Hapus specimen tanda tangan Anda?', function(){ document.getElementById('hapusTtdForm').submit(); })">Hapus Specimen</button>
            @endif
        </div>
    </form>

    @if ($ada)
        <form id="hapusTtdForm" method="POST" action="{{ route('profil.ttd.hapus') }}" style="display:none;">
            @csrf
            @method('DELETE')
        </form>
    @endif
</div>
</div>

@push('scripts')
<script>
(function () {
    const input = document.getElementById('ttd');
    const dz = document.getElementById('ttdDropzone');
    const fileLabel = document.getElementById('ttdFileName');
    const img = document.getElementById('ttdPreviewImg');
    const emptyIco = document.getElementById('ttdEmptyIco');
    const cap = document.getElementById('ttdPreviewCap');

    function handleFile(file) {
        if (!file) return;
        fileLabel.textContent = file.name;
        fileLabel.style.display = 'inline-block';
        const reader = new FileReader();
        reader.onload = function (e) {
            img.src = e.target.result;
            img.style.display = 'block';
            if (emptyIco) emptyIco.style.display = 'none';
            if (cap) cap.textContent = 'Pratinjau file baru (belum disimpan)';
        };
        reader.readAsDataURL(file);
    }

    input.addEventListener('change', () => handleFile(input.files[0]));
    ['dragenter', 'dragover'].forEach(ev => dz.addEventListener(ev, e => {
        e.preventDefault();
        dz.classList.add('is-drag');
    }));
    ['dragleave', 'drop'].forEach(ev => dz.addEventListener(ev, () => dz.classList.remove('is-drag')));
    dz.addEventListener('drop', e => {
        e.preventDefault();
        if (e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files;
            handleFile(e.dataTransfer.files[0]);
        }
    });
})();
</script>
@endpush
@endsection
