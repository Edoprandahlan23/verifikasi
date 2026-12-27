<?php

namespace App\Http\Controllers;

use App\Models\DokumenAdministrasi;
use Illuminate\Http\Request;

/** Halaman publik untuk memverifikasi keaslian dokumen administrasi cetak via QR Code & Hash SHA-256. */
class DokumenVerifikasiController extends Controller
{
    public function show(string $kode)
    {
        $dokumen = DokumenAdministrasi::with(['pengajuan.paket', 'pencetak'])
            ->where('kode_verifikasi', $kode)
            ->first();

        return view('verifikasi.dokumen', [
            'dokumen' => $dokumen,
            'kode' => $kode,
            'hasilCek' => session('hasil_cek'),
        ]);
    }

    public function cekHash(Request $request, string $kode)
    {
        $dokumen = DokumenAdministrasi::where('kode_verifikasi', $kode)->firstOrFail();

        $request->validate([
            'berkas' => ['required', 'file', 'mimes:docx', 'max:10240'],
        ], [
            'berkas.required' => 'Pilih berkas .docx yang ingin diperiksa.',
            'berkas.mimes' => 'Berkas harus berformat .docx.',
        ]);

        $hashUnggah = hash_file('sha256', $request->file('berkas')->getRealPath()) ?: '';
        $cocok = ! empty($dokumen->hash_sha256) && hash_equals($dokumen->hash_sha256, $hashUnggah);

        return redirect()
            ->route('dokumen.verifikasi', $kode)
            ->with('hasil_cek', [
                'cocok' => $cocok,
                'hash_unggah' => $hashUnggah,
            ]);
    }
}
