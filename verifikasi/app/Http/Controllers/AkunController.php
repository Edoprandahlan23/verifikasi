<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Peran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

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
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'peran' => $data['peran'],
            'password' => Hash::make($data['password']),
            'aktif' => true,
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
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        if ($akun->id === $request->user()->id && $data['peran'] !== 'admin') {
            return back()->withInput()->with('error', 'Anda tidak dapat menurunkan peran akun Anda sendiri.');
        }

        $akun->name = $data['name'];
        $akun->email = $data['email'];
        $akun->peran = $data['peran'];
        if (! empty($data['password'])) {
            $akun->password = $data['password'];
        }
        $akun->save();

        return redirect()->route('akun.index')->with('ok', 'Data akun berhasil diperbarui.');
    }

    public function toggleAktif(Request $request, User $akun)
    {
        $this->izin($request);

        if ($akun->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $akun->aktif = ! $akun->aktif;
        $akun->save();

        return back()->with('ok', $akun->aktif ? 'Akun diaktifkan kembali.' : 'Akun dinonaktifkan.');
    }

    private function izin(Request $request): void
    {
        abort_unless($request->user()->peran === 'admin', 403, 'Hanya Admin yang dapat mengelola akun.');
    }
}
