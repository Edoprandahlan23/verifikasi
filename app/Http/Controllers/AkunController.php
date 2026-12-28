<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Peran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Kelola akun pengguna (peran, status aktif, password). Hanya Admin. */
class AkunController extends Controller
{
    public function index(Request $request)
    {
        $this->izin($request);

        $items = User::orderBy('peran')->orderBy('name')->get();

        return view('akun.index', compact('items'));
    }

    public function create(Request $request)
    {
        $this->izin($request);

        return view('akun.form', ['akun' => null]);
    }

    public function store(Request $request)
    {
        $this->izin($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'peran' => ['required', Rule::in(Peran::SEMUA)],
            'password' => ['required', 'string', Password::defaults()],
        ]);

        $dibuat = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'peran' => $data['peran'],
            'password' => Hash::make($data['password']),
            'aktif' => true,
        ]);

        AuditLogger::catat('akun.buat', 'User', $dibuat->id, null, [
            'name' => $dibuat->name,
            'email' => $dibuat->email,
            'peran' => $dibuat->peran,
        ]);

        return redirect()->route('akun.index')->with('ok', 'Akun berhasil ditambahkan.');
    }

    public function edit(Request $request, User $akun)
    {
        $this->izin($request);

        return view('akun.form', ['akun' => $akun]);
    }

    public function update(Request $request, User $akun)
    {
        $this->izin($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($akun->id)],
            'peran' => ['required', Rule::in(Peran::SEMUA)],
            'password' => ['nullable', 'string', Password::defaults()],
        ]);

        if ($akun->id === $request->user()->id && $data['peran'] !== 'admin') {
            return back()->withInput()->with('error', 'Anda tidak dapat menurunkan peran akun Anda sendiri.');
        }

        $sebelum = [
            'name' => $akun->name,
            'email' => $akun->email,
            'peran' => $akun->peran,
        ];

        $akun->name = $data['name'];
        $akun->email = $data['email'];
        $akun->peran = $data['peran'];
        if (! empty($data['password'])) {
            $akun->password = $data['password'];
        }
        $akun->save();

        AuditLogger::catat('akun.ubah', 'User', $akun->id, $sebelum, [
            'name' => $akun->name,
            'email' => $akun->email,
            'peran' => $akun->peran,
            'password_diubah' => ! empty($data['password']),
        ]);

        return redirect()->route('akun.index')->with('ok', 'Data akun berhasil diperbarui.');
    }

    public function toggleAktif(Request $request, User $akun)
    {
        $this->izin($request);

        if ($akun->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $akun->aktif = ! $akun->aktif;
        if (! $akun->aktif) {
            $akun->setRememberToken(null);
        }
        $akun->save();

        if (! $akun->aktif) {
            $tabelSesi = config('session.table', 'sessions');
            if (Schema::hasTable($tabelSesi)) {
                DB::table($tabelSesi)->where('user_id', $akun->id)->delete();
            }
        }

        AuditLogger::catat(
            $akun->aktif ? 'akun.aktif' : 'akun.nonaktif',
            'User',
            $akun->id,
            ['aktif' => ! $akun->aktif],
            ['aktif' => (bool) $akun->aktif]
        );

        return back()->with('ok', $akun->aktif ? 'Akun diaktifkan kembali.' : 'Akun dinonaktifkan.');
    }

    public function simpanTtd(Request $request, User $akun)
    {
        $this->izin($request);

        $request->validate([
            'ttd' => ['required', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
        ]);

        $file = $request->file('ttd');
        if (@getimagesize($file->getRealPath()) === false) {
            return back()->with('error', 'Berkas bukan gambar yang valid.');
        }

        if ($akun->ttd_path && Storage::disk('local')->exists($akun->ttd_path)) {
            Storage::disk('local')->delete($akun->ttd_path);
        }

        $ext = strtolower($file->getClientOriginalExtension()) === 'png' ? 'png' : 'jpg';
        $path = $file->storeAs('ttd', $akun->id.'-'.time().'.'.$ext, 'local');
        $akun->forceFill(['ttd_path' => $path])->save();

        AuditLogger::catat('akun.ttd.simpan', 'User', $akun->id);

        return back()->with('ok', 'Specimen tanda tangan akun berhasil diperbarui.');
    }

    public function hapusTtd(Request $request, User $akun)
    {
        $this->izin($request);

        if ($akun->ttd_path && Storage::disk('local')->exists($akun->ttd_path)) {
            Storage::disk('local')->delete($akun->ttd_path);
        }
        $akun->forceFill(['ttd_path' => null])->save();

        AuditLogger::catat('akun.ttd.hapus', 'User', $akun->id);

        return back()->with('ok', 'Specimen tanda tangan akun dihapus.');
    }

    public function lihatTtd(Request $request, User $akun)
    {
        $this->izin($request);
        abort_unless($akun->ttd_path && Storage::disk('local')->exists($akun->ttd_path), 404);

        return response()->file(Storage::disk('local')->path($akun->ttd_path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function izin(Request $request): void
    {
        abort_unless($request->user()->peran === 'admin', 403, 'Hanya Admin yang dapat mengelola akun.');
    }
}
