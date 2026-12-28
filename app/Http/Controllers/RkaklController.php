<?php

namespace App\Http\Controllers;

use App\Models\RoKro;
use App\Models\RoKroDetil;
use App\Models\User;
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

        $semua = RoKro::with(['parent', 'children', 'pakets', 'detils'])->orderBy('kode')->get();
        $terurut = RoKro::urutkanPohon($semua);

        $q = trim((string) $request->query('q'));
        $st = $request->query('status');
        $lvl = $request->query('level');

        $filterAncestors = [
            'program_id' => $request->integer('program_id') ?: null,
            'kegiatan_id' => $request->integer('kegiatan_id') ?: null,
            'kro_id' => $request->integer('kro_id') ?: null,
            'ro_id' => $request->integer('ro_id') ?: null,
            'komponen_id' => $request->integer('komponen_id') ?: null,
        ];
        // Ambil filter terdalam sebagai root subtree yang ditampilkan
        $filterRootId = $filterAncestors['komponen_id']
            ?? $filterAncestors['ro_id']
            ?? $filterAncestors['kro_id']
            ?? $filterAncestors['kegiatan_id']
            ?? $filterAncestors['program_id'];

        $allowedIds = null;
        if ($filterRootId) {
            $byParent = $semua->groupBy('parent_id');
            $allowedIds = [$filterRootId => true];
            $stack = [$filterRootId];
            while ($stack !== []) {
                $pid = array_pop($stack);
                foreach ($byParent->get($pid, collect()) as $child) {
                    if (! isset($allowedIds[$child->id])) {
                        $allowedIds[$child->id] = true;
                        $stack[] = $child->id;
                    }
                }
            }
        }

        $filtered = $terurut->filter(function (RoKro $ro) use ($q, $st, $lvl, $allowedIds) {
            if ($allowedIds !== null && ! isset($allowedIds[$ro->id])) {
                return false;
            }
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

        $opsiFilter = [
            'program' => $semua->where('level', 'program')->values(),
            'kegiatan' => $semua->where('level', 'kegiatan')->values(),
            'kro' => $semua->where('level', 'kro')->values(),
            'ro' => $semua->where('level', 'ro')->values(),
            'komponen' => $semua->where('level', 'komponen')->values(),
        ];

        $ppkList = User::where('peran', 'ppk')->where('aktif', true)->orderBy('name')->get();
        $modeFilter = $filterRootId !== null || $q !== '' || ($st !== null && $st !== '') || ($lvl !== null && $lvl !== '');
        $programs = $semua->where('level', 'program')->values();

        return view('rkakl.index', [
            'items' => $filtered,
            'programs' => $programs,
            'modeFilter' => $modeFilter,
            'satker' => strtoupper((string) config('verifikasi.divisi', 'Balai Harta Peninggalan Medan')),
            'posturList' => $posturList,
            'parentList' => $parentList,
            'levelList' => RoKro::LEVEL_LABEL,
            'opsiFilter' => $opsiFilter,
            'filterAncestors' => $filterAncestors,
            'ppkList' => $ppkList,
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
            'tahun_anggaran' => ['nullable', 'integer', 'min:2020', 'max:2040'],
            'pagu' => ['nullable', 'numeric', 'min:0'],
            'pagu_target' => ['nullable', 'numeric', 'min:0'],
            'ppk_id' => ['nullable', 'integer', 'exists:users,id'],
            'sumber_dana' => ['nullable', 'string', 'max:10'],
        ]);

        try {
            $ro = $this->anggaran->tambah(
                $request->user(),
                $d['kode'],
                $d['nama'],
                (float) ($d['pagu'] ?? 0),
                ! empty($d['parent_id']) ? (int) $d['parent_id'] : null,
                $d['level'] ?? null,
                array_key_exists('pagu_target', $d) && $d['pagu_target'] !== null ? (float) $d['pagu_target'] : null,
                ! empty($d['tahun_anggaran']) ? (int) $d['tahun_anggaran'] : null,
                ! empty($d['ppk_id']) ? (int) $d['ppk_id'] : null,
                $d['sumber_dana'] ?? null,
            );
        } catch (DomainException $e) {
            return $this->tolakRkakl($e->getMessage());
        }

        if ($request->boolean('kembali_induk') && ! empty($d['parent_id'])) {
            return redirect()->route('rkakl.show', $d['parent_id'])->with('ok', $ro->levelLabel().' '.$ro->kodeLengkap().' ditambahkan.');
        }

        return redirect()->route('rkakl.index')->with('ok', $ro->levelLabel().' '.$ro->kodeLengkap().' ditambahkan.');
    }

    public function show(Request $request, RoKro $roKro)
    {
        $this->izinLihat($request);
        $roKro->load(['parent', 'ppk', 'children.children', 'children.ppk', 'children.detils', 'pakets', 'detils', 'perubahan.revisi']);

        $semua = RoKro::with('parent')->orderBy('kode')->get();
        $parentList = RoKro::urutkanPohon($semua)
            ->filter(fn (RoKro $r) => $r->aktif() && ! $r->adalahAkun() && $r->id !== $roKro->id)
            ->values();

        $ppkList = User::where('peran', 'ppk')->where('aktif', true)->orderBy('name')->get();
        $rantai = $roKro->rantaiInduk(false);
        $totalAnak = $roKro->totalPaguAnakAktif();
        $selisih = $roKro->selisihBalance();
        $levelAnak = $roKro->levelBerikutnya();

        return view('rkakl.show', [
            'ro' => $roKro,
            'rantai' => $rantai,
            'parentList' => $parentList,
            'ppkList' => $ppkList,
            'levelList' => RoKro::LEVEL_LABEL,
            'levelAnak' => $levelAnak,
            'totalAnak' => $totalAnak,
            'selisihBalance' => $selisih,
            'satker' => strtoupper((string) config('verifikasi.divisi', 'Balai Harta Peninggalan Medan')),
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
            'tahun_anggaran' => ['nullable', 'integer', 'min:2020', 'max:2040'],
            'pagu_target' => ['nullable', 'numeric', 'min:0'],
            'ppk_id' => ['nullable', 'integer', 'exists:users,id'],
            'sumber_dana' => ['nullable', 'string', 'max:10'],
        ]);

        try {
            $this->anggaran->ubah(
                $request->user(),
                $roKro,
                $d['kode'],
                $d['nama'],
                ! empty($d['parent_id']) ? (int) $d['parent_id'] : null,
                $d['level'] ?? null,
                array_key_exists('pagu_target', $d) && $d['pagu_target'] !== null ? (float) $d['pagu_target'] : null,
                ! empty($d['tahun_anggaran']) ? (int) $d['tahun_anggaran'] : null,
                ! empty($d['ppk_id']) ? (int) $d['ppk_id'] : null,
                $d['sumber_dana'] ?? null,
            );
        } catch (DomainException $e) {
            return $this->tolakRkakl($e->getMessage());
        }

        return back()->with('ok', 'Pos anggaran diperbarui.');
    }

    public function destroy(Request $request, RoKro $roKro)
    {
        $this->izin($request);
        $parentId = $roKro->parent_id;

        try {
            $this->anggaran->hapusPos($request->user(), $roKro);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($parentId) {
            return redirect()->route('rkakl.show', $parentId)->with('ok', 'Pos anggaran dihapus.');
        }

        return redirect()->route('rkakl.index')->with('ok', 'Pos anggaran dihapus.');
    }

    public function storeDetil(Request $request, RoKro $roKro)
    {
        $this->izin($request);

        $d = $request->validate([
            'tipe' => ['required', Rule::in(['grup', 'subgrup', 'item'])],
            'uraian' => ['required', 'string', 'max:500'],
            'volume' => ['nullable', 'numeric', 'min:0'],
            'satuan' => ['nullable', 'string', 'max:40'],
            'harga_satuan' => ['nullable', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:100'],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $this->anggaran->simpanDetil($request->user(), $roKro, $d);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('ok', 'Rincian akun belanja ditambahkan dan pagu dihitung ulang otomatis.');
    }

    public function updateDetil(Request $request, RoKro $roKro, RoKroDetil $detil)
    {
        $this->izin($request);
        abort_unless((int) $detil->ro_kro_id === (int) $roKro->id, 404);

        $d = $request->validate([
            'tipe' => ['required', Rule::in(['grup', 'subgrup', 'item'])],
            'uraian' => ['required', 'string', 'max:500'],
            'volume' => ['nullable', 'numeric', 'min:0'],
            'satuan' => ['nullable', 'string', 'max:40'],
            'harga_satuan' => ['nullable', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:100'],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $this->anggaran->simpanDetil($request->user(), $roKro, $d, $detil);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('ok', 'Rincian akun belanja diperbarui.');
    }

    public function destroyDetil(Request $request, RoKro $roKro, RoKroDetil $detil)
    {
        $this->izin($request);
        abort_unless((int) $detil->ro_kro_id === (int) $roKro->id, 404);

        try {
            $this->anggaran->hapusDetil($request->user(), $detil);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', 'Rincian akun belanja dihapus.');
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
        } elseif (str_contains($pesan, 'Nilai pagu')) {
            $field = 'pagu_target';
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
