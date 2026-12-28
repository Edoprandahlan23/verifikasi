<?php

namespace App\Http\Controllers;

use App\Models\RevisiAnggaran;
use App\Models\RevisiAnggaranItem;
use App\Models\RoKro;
use App\Services\KelolaAnggaran;
use App\Support\Peran;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Revisi Anggaran: pencatatan riwayat perubahan nominal (hanya Bagian Anggaran) */
class RevisiAnggaranController extends Controller
{
    public function __construct(private KelolaAnggaran $anggaran)
    {
    }

    public function index(Request $request)
    {
        $this->izin($request);

        $items = RevisiAnggaran::withCount('item')->withSum('item as total_sebelum', 'nominal_sebelum')->withSum('item as total_sesudah', 'nominal_sesudah')->orderByDesc('nomor_revisi')->paginate(15);

        $jumlahRevisi = RevisiAnggaran::count();
        $totalPaguDirevisi = (float) RevisiAnggaranItem::selectRaw('COALESCE(SUM(ABS(nominal_sesudah - nominal_sebelum)), 0) as total')->value('total');

        return view('revisi.index', compact('items', 'jumlahRevisi', 'totalPaguDirevisi'));
    }

    public function create(Request $request)
    {
        $this->izin($request);

        $semua = RoKro::where('status', 'aktif')->orderBy('kode')->get();
        $opsiFilter = [
            'program' => $semua->where('level', 'program')->values(),
            'kegiatan' => $semua->where('level', 'kegiatan')->values(),
            'kro' => $semua->where('level', 'kro')->values(),
            'ro' => $semua->where('level', 'ro')->values(),
            'komponen' => $semua->where('level', 'komponen')->values(),
            'subkomponen' => $semua->where('level', 'subkomponen')->values(),
        ];

        $roList = RoKro::with([
            'parent.parent.parent.parent.parent.parent',
            'pakets.pengajuan',
            'detils',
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
            });

        return view('revisi.create', [
            'roList' => $roList,
            'opsiFilter' => $opsiFilter,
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
            'item.*.ro_kro_detil_id' => ['nullable', 'integer', 'exists:ro_kro_detil,id'],
            'item.*.jenis_perubahan' => ['nullable', 'in:ubah,tambah,hapus'],
            'item.*.nominal_sesudah' => ['required', 'numeric', 'min:0'],
            'item.*.blokir_sesudah' => ['nullable', 'numeric', 'min:0'],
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
        $revisi->load(['item.roKro', 'item.detil', 'pembuat']);

        return view('revisi.show', compact('revisi'));
    }

    /** Pop-up Akun/MAK Baru dari form Revisi Anggaran: langsung aktif di RKAKL & tercatat di revisi. */
    public function storeAkunBaru(Request $request)
    {
        $this->izin($request);

        $d = $request->validate([
            'parent_id' => ['required', 'integer', 'exists:ro_kro,id'],
            'kode' => ['required', 'string', 'max:60'],
            'nama' => ['required', 'string', 'max:255'],
            'detil_uraian' => ['required', 'string', 'max:500'],
            'detil_volume' => ['required', 'numeric', 'min:0'],
            'detil_satuan' => ['nullable', 'string', 'max:40'],
            'detil_harga' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $akun = DB::transaction(function () use ($request, $d) {
                $total = round((float) $d['detil_volume'] * (float) $d['detil_harga'], 2);
                $akun = $this->anggaran->tambah(
                    $request->user(),
                    $d['kode'],
                    $d['nama'],
                    $total,
                    (int) $d['parent_id'],
                    'akun',
                );
                $this->anggaran->simpanDetil($request->user(), $akun, [
                    'tipe' => 'item',
                    'uraian' => $d['detil_uraian'],
                    'volume' => $d['detil_volume'],
                    'satuan' => $d['detil_satuan'] ?? '',
                    'harga_satuan' => $d['detil_harga'],
                ]);

                return $akun;
            });
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('ok', 'Akun/MAK baru '.$akun->kodeLengkap().' beserta detail berhasil ditambahkan ke Manajemen RKAKL.');
    }

    /** Pop-up Hapus Akun/MAK dari form Revisi Anggaran: masukkan ke antrean Menu Void Akun/MAK. */
    public function hapusAkun(Request $request)
    {
        $this->izin($request);

        $d = $request->validate([
            'ro_kro_id' => ['required', 'integer', 'exists:ro_kro,id'],
            'nomor_revisi' => ['nullable', 'integer', 'min:1'],
            'tanggal_pengesahan' => ['nullable', 'date'],
        ]);

        try {
            $ro = RoKro::findOrFail($d['ro_kro_id']);
            if (! $ro->aktif()) {
                throw new DomainException('Akun/MAK ini tidak dalam status aktif.');
            }
            $revisi = $this->anggaran->revisi(
                $request->user(),
                (int) ($d['nomor_revisi'] ?: (((int) RevisiAnggaran::max('nomor_revisi')) + 1)),
                $d['tanggal_pengesahan'] ?: now()->toDateString(),
                'Penghapusan / Void Akun/MAK '.$ro->kodeLengkap(),
                [[
                    'ro_kro_id' => $ro->id,
                    'jenis_perubahan' => 'hapus',
                    'nominal_sesudah' => 0,
                ]],
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('void-akun.index')->with('ok', 'Akun/MAK masuk antrean Menu Void dari Revisi ke-'.$revisi->nomor_revisi.'.');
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
