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

    /** Halaman Menu Void Akun/MAK untuk Bagian Anggaran (dari Revisi Anggaran berjalan) */
    public function indexAnggaran(Request $request)
    {
        abort_unless(Peran::bolehKelolaRkakl($request->user()->peran), 403, 'Anda tidak memiliki akses ke Menu Void Akun/MAK.');

        $draft = RoKro::with(['parent', 'voidRevisi'])
            ->where('status', 'void_draft')
            ->orderByDesc('updated_at')
            ->get();
        $menungguPpk = RoKro::with(['parent', 'voidRevisi'])
            ->where('status', 'void_diajukan')
            ->orderByDesc('updated_at')
            ->get();
        $selesai = RoKro::with(['parent', 'voidRevisi'])
            ->where('status', 'void')
            ->orderByDesc('void_divalidasi_at')
            ->limit(30)
            ->get();

        $prosesAll = $draft->concat($menungguPpk);

        return view('void.anggaran', [
            'draft' => $draft,
            'menungguPpk' => $menungguPpk,
            'selesai' => $selesai,
            'jumlahVoidProses' => $prosesAll->count(),
            'nilaiVoidProses' => (float) $prosesAll->sum(fn (RoKro $r) => (float) ($r->void_nominal ?? $r->paguEfektif())),
            'jumlahSelesai' => RoKro::where('status', 'void')->count(),
        ]);
    }

    /** Bagian Anggaran klik Proses -> isi alasan -> klik Void (masuk antrean PPK) */
    public function prosesAnggaran(Request $request, RoKro $roKro)
    {
        abort_unless(Peran::bolehKelolaRkakl($request->user()->peran), 403, 'Anda tidak memiliki akses memproses void.');

        $d = $request->validate(['alasan' => ['required', 'string', 'max:500']], [
            'alasan.required' => 'Alasan void wajib diisi.',
        ]);

        try {
            $this->anggaran->ajukanVoid($request->user(), $roKro, $d['alasan']);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('ok', 'Void Akun/MAK diajukan ke PPK untuk validasi.');
    }

    public function index(Request $request)
    {
        $this->izin($request);

        $menunggu = RoKro::with(['parent.parent.parent.parent.parent.parent', 'children', 'voidRevisi'])
            ->where('status', 'void_diajukan')
            ->orderBy('updated_at')
            ->get();
        $riwayat = RoKro::with(['parent.parent.parent.parent.parent.parent', 'children', 'voidRevisi'])
            ->whereNotNull('void_divalidasi_at')
            ->orderByDesc('void_divalidasi_at')
            ->limit(15)
            ->get();

        return view('void.index', [
            'menunggu' => $menunggu,
            'riwayat' => $riwayat,
            'jumlahVoidProses' => $menunggu->count(),
            'nilaiVoidProses' => (float) $menunggu->sum(fn (RoKro $r) => (float) ($r->void_nominal ?? $r->paguEfektif())),
            'jumlahSelesai' => RoKro::where('status', 'void')->count(),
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
