<?php

namespace App\Http\Controllers;

use App\Models\Penyedia;
use Illuminate\Http\Request;

class PenyediaController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(in_array($request->user()->peran, ['staf_ppk', 'ppk', 'bendahara', 'ppspm', 'admin'], true), 403);

        $items = Penyedia::latest()->get();

        return view('penyedia.index', [
            'items' => $items,
            'bisaKelola' => $request->user()->peran === 'staf_ppk',
        ]);
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->peran === 'staf_ppk', 403, 'Hanya Staff PPK yang dapat menambah penyedia.');

        return view('penyedia.form', ['penyedia' => null]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->peran === 'staf_ppk', 403, 'Hanya Staff PPK yang dapat menambah penyedia.');

        $data = $this->validasi($request);
        $data['dibuat_oleh'] = $request->user()->id;

        Penyedia::create($data);

        return redirect()->route('penyedia.index')->with('ok', 'Data penyedia berhasil ditambahkan.');
    }

    public function edit(Request $request, Penyedia $penyedia)
    {
        abort_unless($request->user()->peran === 'staf_ppk', 403, 'Hanya Staff PPK yang dapat mengubah penyedia.');

        return view('penyedia.form', ['penyedia' => $penyedia]);
    }

    public function update(Request $request, Penyedia $penyedia)
    {
        abort_unless($request->user()->peran === 'staf_ppk', 403, 'Hanya Staff PPK yang dapat mengubah penyedia.');

        $penyedia->update($this->validasi($request));

        return redirect()->route('penyedia.index')->with('ok', 'Data penyedia berhasil diperbarui.');
    }

    public function destroy(Request $request, Penyedia $penyedia)
    {
        abort_unless($request->user()->peran === 'staf_ppk', 403, 'Hanya Staff PPK yang dapat menghapus penyedia.');

        if ($penyedia->paket()->exists()) {
            return back()->with('error', 'Penyedia sudah dipakai pada paket pengadaan dan tidak dapat dihapus.');
        }

        $penyedia->delete();

        return redirect()->route('penyedia.index')->with('ok', 'Data penyedia dihapus.');
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'npwp' => ['nullable', 'string', 'max:30'],
            'is_pkp' => ['nullable', 'boolean'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'nama_bank' => ['nullable', 'string', 'max:100'],
            'nomor_rekening' => ['nullable', 'string', 'max:100'],
            'atas_nama_rekening' => ['nullable', 'string', 'max:255'],
            'kontak' => ['nullable', 'string', 'max:100'],
        ]);

        $data['is_pkp'] = $request->boolean('is_pkp');

        return $data;
    }
}
