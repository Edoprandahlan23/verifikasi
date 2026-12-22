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
            'roList' => RoKro::with([
                'parent.parent.parent.parent.parent.parent',
                'pakets.pengajuan',
            ])
                ->where('status', 'aktif')
                ->where('level', 'akun')
                ->daun()
                ->orderBy('kode')
                ->get()
                ->map(function (RoKro $ro) {
                    $alokasiPaket = $ro->totalDialokasikanPaket();
                    $realisasi = (float) $ro->pakets->sum(fn ($p) => (float) $p->pengajuan->sum('nominal'));
                    $ro->setAttribute('pagu_minimal', max($alokasiPaket, $realisasi));

                    return $ro;
                }),
            'nomorBerikut' => ((int) RevisiAnggaran::max('nomor_revisi')) + 1,
        ]);
    }

    public function store(Request $request)
    {
        $this->izin($request);

        $d = $request->validate([
            'nomor_revisi' => ['required', 'integer', 'min:1', 'unique:revisi_anggaran,nomor_revisi'],
            'tanggal_pengesahan' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'item' => ['required', 'array', 'min:1'],
            'item.*.ro_kro_id' => ['required', 'integer', 'exists:ro_kro,id', 'distinct'],
            'item.*.nominal_sesudah' => ['required', 'numeric', 'min:0'],
        ], [
            'nomor_revisi.required' => 'Nomor revisi wajib diisi.',
            'nomor_revisi.integer' => 'Nomor revisi harus berupa angka bulat.',
            'nomor_revisi.min' => 'Nomor revisi minimal 1.',
            'nomor_revisi.unique' => 'Revisi ke-:input sudah tercatat. Gunakan nomor lain.',
            'tanggal_pengesahan.required' => 'Tanggal pengesahan wajib diisi.',
            'tanggal_pengesahan.date' => 'Tanggal pengesahan tidak valid.',
            'item.required' => 'Pilih minimal satu Akun / MAK yang berubah.',
            'item.*.ro_kro_id.distinct' => 'Akun / MAK yang sama hanya boleh dipilih sekali dalam satu revisi.',
            'item.*.ro_kro_id.required' => 'Pilih Akun / MAK untuk setiap baris.',
            'item.*.nominal_sesudah.required' => 'Isi nominal sesudah untuk setiap Akun / MAK.',
            'item.*.nominal_sesudah.numeric' => 'Nominal sesudah harus berupa angka.',
            'item.*.nominal_sesudah.min' => 'Nominal sesudah tidak boleh negatif.',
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
            return $this->tolakRevisi($request, $e->getMessage());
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

    /** Tampilkan error aturan bisnis di field terkait, bukan hanya toast. */
    private function tolakRevisi(Request $request, string $pesan)
    {
        $items = $request->input('item', []);
        $items = is_array($items) ? $items : [];
        $field = 'item';

        if (str_starts_with($pesan, 'Revisi ke-') || str_contains($pesan, 'sudah tercatat')) {
            $field = 'nomor_revisi';
        } elseif ($items !== []) {
            $nominal = str_contains($pesan, 'Nominal revisi') || str_contains($pesan, 'Tidak ada nominal');
            $ids = [];
            foreach ($items as $item) {
                if (is_array($item) && ! empty($item['ro_kro_id'])) {
                    $ids[] = (int) $item['ro_kro_id'];
                }
            }
            $ros = $ids !== []
                ? RoKro::with(['parent.parent.parent.parent.parent.parent'])->whereIn('id', array_unique($ids))->get()->keyBy('id')
                : collect();
            $matched = false;
            foreach ($items as $key => $item) {
                $ro = $ros->get((int) ($item['ro_kro_id'] ?? 0));
                if ($ro && str_contains($pesan, $ro->kodeLengkap())) {
                    $field = $nominal ? "item.$key.nominal_sesudah" : "item.$key.ro_kro_id";
                    $matched = true;
                    break;
                }
            }
            if (! $matched && $nominal) {
                $field = 'item.'.array_key_first($items).'.nominal_sesudah';
            } elseif (! $matched && str_contains($pesan, 'Satu pos anggaran')) {
                $seen = [];
                foreach ($items as $key => $item) {
                    $id = (int) ($item['ro_kro_id'] ?? 0);
                    if (isset($seen[$id])) {
                        $field = "item.$key.ro_kro_id";
                        break;
                    }
                    $seen[$id] = true;
                }
            }
        }

        return back()->withInput()->withErrors([$field => $pesan])->with('error', $pesan);
    }
}
