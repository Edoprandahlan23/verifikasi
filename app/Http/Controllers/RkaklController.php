<?php

namespace App\Http\Controllers;

use App\Models\RoKro;
use App\Services\KelolaAnggaran;
use App\Support\Peran;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Manajemen RKAKL: struktur hierarki anggaran Program -> Kegiatan -> KRO -> RO -> Komponen -> Subkomponen -> Akun/MAK */
class RkaklController extends Controller
{
    public function __construct(private KelolaAnggaran $anggaran)
    {
    }

    public function index(Request $request)
    {
        $this->izinLihat($request);

        $semua = RoKro::with(['parent', 'children', 'pakets'])->orderBy('kode')->get();
        $terurut = RoKro::urutkanPohon($semua);

        $q = trim((string) $request->query('q'));
        $st = $request->query('status');
        $lvl = $request->query('level');

        $filtered = $terurut->filter(function (RoKro $ro) use ($q, $st, $lvl) {
            if ($st && $ro->status !== $st) {
                return false;
            }
            if ($lvl && ($ro->level ?? 'akun') !== $lvl) {
                return false;
            }
            if ($q !== '') {
                $needle = mb_strtolower($q);
                $cocok = str_contains(mb_strtolower($ro->kode), $needle)
                    || str_contains(mb_strtolower($ro->kodeLengkap()), $needle)
                    || str_contains(mb_strtolower($ro->nama), $needle);
                if (! $cocok) {
                    return false;
                }
            }

            return true;
        })->values();

        $posturPath = database_path('seeders/data/postur_kode.json');
        $posturList = file_exists($posturPath) ? json_decode(file_get_contents($posturPath), true) : [];

        $parentList = $terurut
            ->filter(fn (RoKro $r) => $r->aktif() && ! $r->adalahAkun())
            ->values();

        return view('rkakl.index', [
            'items' => $filtered,
            'posturList' => $posturList,
            'parentList' => $parentList,
            'levelList' => RoKro::LEVEL_LABEL,
            'totalPaguDipa' => (float) $semua->filter(fn (RoKro $r) => $r->aktif() && $r->children->isEmpty())->sum('pagu'),
        ]);
    }

    public function store(Request $request)
    {
        $this->izin($request);

        $d = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:ro_kro,id'],
            'level' => ['nullable', 'string', Rule::in(array_keys(RoKro::LEVEL_LABEL))],
            'kode' => ['required', 'string', 'max:60'],
            'nama' => ['required', 'string', 'max:255'],
            'pagu' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $ro = $this->anggaran->tambah(
                $request->user(),
                $d['kode'],
                $d['nama'],
                (float) ($d['pagu'] ?? 0),
                ! empty($d['parent_id']) ? (int) $d['parent_id'] : null,
                $d['level'] ?? null,
            );
        } catch (DomainException $e) {
            return $this->tolakRkakl($e->getMessage());
        }

        return redirect()->route('rkakl.index')->with('ok', $ro->levelLabel().' '.$ro->kodeLengkap().' ditambahkan.');
    }

    public function show(Request $request, RoKro $roKro)
    {
        $this->izinLihat($request);
        $roKro->load(['parent', 'children', 'pakets', 'detils', 'perubahan.revisi']);

        $semua = RoKro::with('parent')->orderBy('kode')->get();
        $parentList = RoKro::urutkanPohon($semua)
            ->filter(fn (RoKro $r) => $r->aktif() && ! $r->adalahAkun() && $r->id !== $roKro->id)
            ->values();

        return view('rkakl.show', [
            'ro' => $roKro,
            'parentList' => $parentList,
            'levelList' => RoKro::LEVEL_LABEL,
        ]);
    }

    public function update(Request $request, RoKro $roKro)
    {
        $this->izin($request);

        $d = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:ro_kro,id'],
            'level' => ['nullable', 'string', Rule::in(array_keys(RoKro::LEVEL_LABEL))],
            'kode' => ['required', 'string', 'max:60'],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        try {
            $this->anggaran->ubah(
                $request->user(),
                $roKro,
                $d['kode'],
                $d['nama'],
                ! empty($d['parent_id']) ? (int) $d['parent_id'] : null,
                $d['level'] ?? null,
            );
        } catch (DomainException $e) {
            return $this->tolakRkakl($e->getMessage());
        }

        return back()->with('ok', 'Pos anggaran diperbarui.');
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
            return back()->withInput()->withErrors(['alasan' => $e->getMessage()])->with('error', $e->getMessage());
        }

        return back()->with('ok', 'Void diajukan dan menunggu validasi PPK.');
    }

    private function izinLihat(Request $request): void
    {
        abort_unless(Peran::bolehLihatRkakl($request->user()->peran), 403, 'Anda tidak memiliki akses melihat Manajemen RKAKL.');
    }

    /** Tampilkan error aturan bisnis di field terkait, bukan hanya toast. */
    private function tolakRkakl(string $pesan)
    {
        if (str_contains($pesan, 'Kode "')) {
            $field = 'kode';
        } elseif (str_contains($pesan, 'Level ') || str_contains($pesan, 'menjadi level Akun')) {
            $field = 'level';
        } elseif (stripos($pesan, 'induk') !== false || str_contains($pesan, 'sub-pos')) {
            $field = 'parent_id';
        } else {
            $field = 'kode';
        }

        return back()->withInput()->withErrors([$field => $pesan])->with('error', $pesan);
    }

    private function izin(Request $request): void
    {
        abort_unless(Peran::bolehKelolaRkakl($request->user()->peran), 403, 'Hanya Bagian Anggaran yang dapat mengubah Manajemen RKAKL.');
    }
}
