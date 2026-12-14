<?php

namespace App\Http\Controllers;

use App\Models\Pengajuan;
use Illuminate\Http\Request;

class PenyelesaianController extends Controller
{
    public function index()
    {
        $transaksi = Pengajuan::with(['paket.roKro', 'jenis'])
            ->where('status', 'selesai')
            ->latest()
            ->get();

        return view('penyelesaian.index', compact('transaksi'));
    }

    public function simpan(Request $request, Pengajuan $pengajuan)
    {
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
