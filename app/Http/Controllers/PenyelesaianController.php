<?php

namespace App\Http\Controllers;

use App\Models\Pengajuan;
use App\Support\Peran;
use Illuminate\Http\Request;

class PenyelesaianController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Peran::bolehLihatPengajuan($request->user()->peran), 403, 'Bagian Anggaran tidak mengakses modul penyelesaian.');

        $transaksi = Pengajuan::with(['paket.roKro', 'jenis'])
            ->where('status', 'selesai')
            ->latest()
            ->get();

        return view('penyelesaian.index', compact('transaksi'));
    }

    public function simpan(Request $request, Pengajuan $pengajuan)
    {
        abort_unless(
            in_array($request->user()->peran, ['staf_ppk', 'ppk', 'bendahara', 'ppspm'], true),
            403,
            'Anda tidak memiliki akses untuk mengubah data penyelesaian administratif.'
        );

        $data = $request->validate([
            'nomor_kontrak' => ['nullable', 'string', 'max:100'],
            'nomor_bast' => ['nullable', 'string', 'max:100'],
            'nomor_spp' => ['nullable', 'string', 'max:100'],
            'nomor_spm' => ['nullable', 'string', 'max:100'],
            'nomor_sp2d' => ['nullable', 'string', 'max:100'],
        ]);

        if ($pengajuan->paket) {
            $pengajuan->paket->update($data);
        }

        return back()->with('ok', 'Data penyelesaian administratif untuk ' . $pengajuan->nomor . ' berhasil disimpan.');
    }
}
