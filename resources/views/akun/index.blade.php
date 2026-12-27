@extends('layouts.app')

@section('title', 'Kelola Akun')

@section('content')
<div class="page-head">
    <div>
        <h2 class="h2">Kelola Akun</h2>
        <p class="muted">Tambah pengguna, ubah peran, reset password, dan nonaktifkan akun yang tidak lagi dipakai.</p>
    </div>
    <a class="btn btn-navy" href="{{ route('akun.create') }}">+ Tambah Akun</a>
</div>

<div class="card" data-reveal>
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Status</th>
                    <th class="r">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td><strong>{{ $item->name }}</strong></td>
                        <td>{{ $item->email }}</td>
                        <td>{{ \App\Support\Peran::label($item->peran) }}</td>
                        <td>
                            @if ($item->aktif)
                                <span class="badge tag-ok">Aktif</span>
                            @else
                                <span class="badge">Nonaktif</span>
                            @endif
                        </td>
                        <td class="r cell-nowrap">
                            <div class="row-actions">
                                <button
                                    type="button"
                                    class="btn btn-outline btn-sm akun-ubah"
                                    data-id="{{ $item->id }}"
                                    data-action="{{ route('akun.update', $item) }}"
                                    data-name="{{ $item->name }}"
                                    data-email="{{ $item->email }}"
                                    data-peran="{{ $item->peran }}"
                                >Ubah</button>
                                @if ($item->id !== auth()->id())
                                    <form method="POST" action="{{ route('akun.aktif', $item) }}" data-confirm="{{ $item->aktif ? 'Nonaktifkan akun ini?' : 'Aktifkan kembali akun ini?' }}">
                                        @csrf
                                        <button class="btn btn-danger btn-sm" type="submit">{{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada akun.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="akunModal" class="modal-backdrop" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="akunModalTitle">
    <div class="card modal-dialog admin-modal" tabindex="-1">
        <div class="modal-handle" aria-hidden="true"></div>
        <div class="modal-head">
            <div class="admin-modal-heading">
                <div class="card-title" id="akunModalTitle" style="margin:0;">Ubah Data Akun</div>
                <div class="muted">Kosongkan password bila tidak ingin mengubahnya.</div>
            </div>
            <button type="button" class="modal-close" id="akunModalClose" aria-label="Tutup">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="akunForm" action="">
                @csrf
                @method('PUT')
                <input type="hidden" name="_akun_id" id="akunId" value="">

                <div class="field">
                    <label class="lbl" for="akun_name">Nama Lengkap</label>
                    <input class="in @error('name') is-invalid @enderror" id="akun_name" name="name" value="{{ old('name') }}" maxlength="255" required>
                    @error('name') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label class="lbl" for="akun_email">Email</label>
                    <input class="in @error('email') is-invalid @enderror" id="akun_email" type="email" name="email" value="{{ old('email') }}" maxlength="255" required>
                    @error('email') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label class="lbl" for="akun_peran">Peran</label>
                    <select class="in @error('peran') is-invalid @enderror" id="akun_peran" name="peran" required>
                        @foreach (\App\Support\Peran::SEMUA as $p)
                            <option value="{{ $p }}" @selected(old('peran') === $p)>{{ \App\Support\Peran::label($p) }}</option>
                        @endforeach
                    </select>
                    @error('peran') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label class="lbl" for="akun_password">Password Baru (opsional)</label>
                    <input class="in @error('password') is-invalid @enderror" id="akun_password" type="password" name="password" minlength="8" autocomplete="new-password">
                    @error('password') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                @error('akun')
                    <div class="field-error">{{ $message }}</div>
                @enderror

                <div class="modal-foot">
                    <button type="button" class="btn btn-outline" id="akunCancel">Batal</button>
                    <button type="submit" class="btn btn-navy" id="akunSubmit">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('akunModal');
    if (!modal) return;

    const dialog = modal.querySelector('.admin-modal');
    const form = document.getElementById('akunForm');
    let activeBtn = null;

    function setValue(id, value) {
        document.getElementById(id).value = value || '';
    }

    function openModal(btn, old) {
        activeBtn = btn;
        form.setAttribute('action', btn.dataset.action);
        document.getElementById('akunId').value = btn.dataset.id || '';
        if (old) {
            setValue('akun_name', old.name);
            setValue('akun_email', old.email);
            setValue('akun_peran', old.peran);
        } else {
            setValue('akun_name', btn.dataset.name);
            setValue('akun_email', btn.dataset.email);
            setValue('akun_peran', btn.dataset.peran);
        }
        setValue('akun_password', '');
        modal.style.display = 'flex';
        document.body.classList.add('modal-open');
        if (dialog) dialog.focus();
    }

    function closeModal() {
        const trigger = activeBtn;
        modal.style.display = 'none';
        document.body.classList.remove('modal-open');
        activeBtn = null;
        if (trigger && typeof trigger.focus === 'function') trigger.focus();
    }

    document.querySelectorAll('.akun-ubah').forEach(function (btn) {
        btn.addEventListener('click', function () { openModal(btn); });
    });

    document.getElementById('akunCancel').addEventListener('click', closeModal);
    document.getElementById('akunModalClose').addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', function (e) {
        if (modal.style.display === 'flex' && e.key === 'Escape') closeModal();
    });

    form.addEventListener('submit', function () {
        const submit = document.getElementById('akunSubmit');
        if (submit) {
            submit.disabled = true;
            submit.textContent = 'Menyimpan…';
        }
    });

    @if ($errors->any() && old('_akun_id'))
        (function () {
            const id = @json((string) old('_akun_id'));
            const btn = document.querySelector('.akun-ubah[data-action$="/akun/' + id + '"]');
            if (btn) {
                openModal(btn, { name: @json(old('name')), email: @json(old('email')), peran: @json(old('peran')) });
            }
        })();
    @endif
})();
</script>
@endsection
