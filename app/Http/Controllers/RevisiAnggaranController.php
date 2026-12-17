<?php

namespace App\Http\Controllers;

use App\Models\RevisiAnggaran;
use App\Models\RoKro;
use App\Services\KelolaAnggaran;
use App\Support\Peran;
use DomainException;
use Illuminate\Http\Request;

/** Revisi Anggaran: pencatatan riwayat perubahan nominal (hanya Bagian Anggaran) */
class RevisiAnggaranController extends Controller
{
    public function __construct(private KelolaAnggaran $anggaran)
    {
    }

    public function index(Request $request)
    {
        $this->izin($request);

        $items = RevisiAnggaran::withCount('item')->orderByDesc('nomor_revisi')->paginate(15);

        return view('revisi.index', compact('items'));
    }

    public function create(Request $request)
    {
        $this->izin($request);

        return view('revisi.create', [
            'roList' => RoKro::with('parent.parent.parent.parent.parent.parent')
                ->where('status', 'aktif')
                ->where('level', 'akun')
                ->daun()
                ->orderBy('kode')
                ->get(),
            'nomorBerikut' => ((int) RevisiAnggaran::max('nomor_revisi')) + 1,
        ]);
    }

    public function store(Request $request)
    {
        $this->izin($request);

        $d = $request->validate([
            'nomor_revisi' => ['required', 'integer', 'min:1'],
            'tanggal_pengesahan' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'item' => ['required', 'array', 'min:1'],
            'item.*.ro_kro_id' => ['required', 'integer', 'exists:ro_kro,id'],
            'item.*.nominal_sesudah' => ['required', 'numeric', 'min:0'],
        ], [
            'item.required' => 'Pilih minimal satu Akun / MAK yang berubah.',
        ]);

        try {
            $revisi = $this->anggaran->revisi(
                $request->user(),
                (int) $d['nomor_revisi'],
                $d['tanggal_pengesahan'],
                $d['catatan'] ?? null,
                array_values($d['item']),
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('revisi.show', $revisi)->with('ok', 'Revisi ke-'.$revisi->nomor_revisi.' tersimpan dan nominal Akun / MAK diperbarui.');
    }

    public function show(Request $request, RevisiAnggaran $revisi)
    {
        $this->izin($request);
        $revisi->load(['item.roKro', 'pembuat']);

        return view('revisi.show', compact('revisi'));
    }

    private function izin(Request $request): void
    {
        abort_unless(Peran::bolehRevisiAnggaran($request->user()->peran), 403, 'Hanya Bagian Anggaran yang dapat mengakses Revisi Anggaran.');
    }
}
