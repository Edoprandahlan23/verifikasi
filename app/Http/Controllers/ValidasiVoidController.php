<?php

namespace App\Http\Controllers;

use App\Models\RoKro;
use App\Services\KelolaAnggaran;
use App\Support\Peran;
use DomainException;
use Illuminate\Http\Request;

/** PPK memvalidasi void RO/KRO yang diajukan Bagian Anggaran / Staf PPK */
class ValidasiVoidController extends Controller
{
    public function __construct(private KelolaAnggaran $anggaran)
    {
    }

    public function index(Request $request)
    {
        $this->izin($request);

        return view('void.index', [
            'menunggu' => RoKro::with(['parent.parent.parent.parent.parent.parent', 'children'])
                ->where('status', 'void_diajukan')
                ->orderBy('updated_at')
                ->get(),
            'riwayat' => RoKro::with(['parent.parent.parent.parent.parent.parent', 'children'])
                ->whereNotNull('void_divalidasi_at')
                ->orderByDesc('void_divalidasi_at')
                ->limit(15)
                ->get(),
        ]);
    }

    public function proses(Request $request, RoKro $roKro)
    {
        $this->izin($request);

        $d = $request->validate([
            'keputusan' => ['required', 'in:setuju,tolak'],
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->anggaran->validasiVoid($request->user(), $roKro, $d['keputusan'], $d['alasan'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', $d['keputusan'] === 'setuju'
            ? 'Void disetujui. RO/KRO tidak lagi bisa dipakai untuk transaksi baru.'
            : 'Void ditolak. RO/KRO kembali aktif.');
    }

    private function izin(Request $request): void
    {
        abort_unless(Peran::validatorVoid($request->user()->peran), 403, 'Hanya PPK yang dapat memvalidasi void.');
    }
}
