<?php

namespace App\Http\Controllers;

use App\Models\RoKro;
use App\Services\KelolaAnggaran;
use App\Support\Peran;
use DomainException;
use Illuminate\Http\Request;

/** Manajemen RKAKL: struktur anggaran RO/KRO (Bagian Anggaran dan Staf PPK) */
class RkaklController extends Controller
{
    public function __construct(private KelolaAnggaran $anggaran)
    {
    }

    public function index(Request $request)
    {
        $this->izin($request);

        $q = RoKro::with('paket')->orderBy('kode');
        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('kode', 'like', "%{$s}%")->orWhere('nama', 'like', "%{$s}%"));
        }
        if ($st = $request->query('status')) {
            $q->where('status', $st);
        }

        $posturPath = database_path('seeders/data/postur_kode.json');
        $posturList = file_exists($posturPath) ? json_decode(file_get_contents($posturPath), true) : [];

        return view('rkakl.index', [
            'items' => $q->paginate(20)->withQueryString(),
            'posturList' => $posturList,
            'parentList' => RoKro::whereNull('parent_id')->orderBy('kode')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->izin($request);

        $d = $request->validate([
            'kode' => ['required', 'string', 'max:60'],
            'nama' => ['required', 'string', 'max:255'],
            'pagu' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $ro = $this->anggaran->tambah($request->user(), $d['kode'], $d['nama'], (float) $d['pagu']);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('rkakl.show', $ro)->with('ok', 'RO/KRO ditambahkan.');
    }

    public function show(Request $request, RoKro $roKro)
    {
        $this->izin($request);
        $roKro->load(['paket', 'perubahan.revisi']);

        return view('rkakl.show', ['ro' => $roKro]);
    }

    public function update(Request $request, RoKro $roKro)
    {
        $this->izin($request);

        $d = $request->validate([
            'kode' => ['required', 'string', 'max:60'],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        try {
            $this->anggaran->ubah($request->user(), $roKro, $d['kode'], $d['nama']);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('ok', 'RO/KRO diperbarui.');
    }

    public function void(Request $request, RoKro $roKro)
    {
        $this->izin($request);

        $d = $request->validate(['alasan' => ['required', 'string', 'max:500']], [
            'alasan.required' => 'Alasan void wajib diisi.',
        ]);

        try {
            $this->anggaran->ajukanVoid($request->user(), $roKro, $d['alasan']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', 'Void diajukan dan menunggu validasi PPK.');
    }

    private function izin(Request $request): void
    {
        abort_unless(Peran::bolehKelolaRkakl($request->user()->peran), 403, 'Anda tidak memiliki akses ke Manajemen RKAKL.');
    }
}
