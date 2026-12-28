<?php

namespace App\Http\Controllers;

use App\Models\JenisPertanggungjawaban;
use App\Models\PaketPengadaan;
use App\Models\Pengajuan;
use App\Models\PengajuanChecklist;
use App\Models\RealisasiTransaksi;
use App\Services\AlurPengajuan;
use App\Services\AuditLogger;
use App\Support\Peran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PengajuanController extends Controller
{
    public function __construct(private AlurPengajuan $alur)
    {
    }

    public function index(Request $request)
    {
        abort_unless(Peran::bolehLihatPengajuan($request->user()->peran), 403, 'Bagian Anggaran tidak mengakses lembar verifikasi.');

        $base = Pengajuan::query();
        if ($request->user()->peran !== 'staf_ppk') {
            $base->where(fn ($w) => $w->where('tahap', '>', 1)->orWhere('status', '!=', 'proses'));
        }

        $statusCounts = [
            'semua' => (clone $base)->count(),
            'proses' => (clone $base)->where('status', 'proses')->count(),
            'dikembalikan' => (clone $base)->where('status', 'dikembalikan')->count(),
            'selesai' => (clone $base)->where('status', 'selesai')->count(),
        ];

        $q = (clone $base)->with(['jenis', 'paket.roKro', 'realisasiTransaksi'])->latest();

        if ($s = $request->query('q')) {
            $q->where(fn ($w) => $w->where('nomor', 'like', "%{$s}%")->orWhere('uraian', 'like', "%{$s}%"));
        }
        if ($j = $request->query('jenis')) {
            $q->where('jenis_id', $j);
        }
        if ($st = $request->query('status')) {
            $q->where('status', $st);
        }

        $items = $q->paginate(15)->withQueryString();
        $jenisList = JenisPertanggungjawaban::orderBy('urutan')->get();

        return view('pengajuan.index', compact('items', 'jenisList', 'statusCounts'));
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->peran === 'staf_ppk', 403, 'Hanya Staf PPK yang dapat membuat pengajuan.');

        $jenisList = JenisPertanggungjawaban::where('aktif', true)->orderBy('urutan')->get();

        // Realisasi hanya dari paket yang RO/KRO-nya masih aktif
        $paketList = PaketPengadaan::with('roKro')
            ->withSum('pengajuan as terpakai', 'nominal')
            ->whereHas('roKro', fn ($q) => $q->where('status', 'aktif'))
            ->latest()
            ->get();

        // Transaksi realisasi yang dijawab "TIDAK" perlu lembar verifikasi & belum digabung
        $transaksiTersedia = RealisasiTransaksi::with(['jenis', 'paket.roKro', 'penyedia'])
            ->where('perlu_lembar_verifikasi', false)
            ->whereNull('pengajuan_id')
            ->orderByDesc('tanggal_transaksi')
            ->get();

        return view('pengajuan.create', compact('jenisList', 'paketList', 'transaksiTersedia'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->peran === 'staf_ppk', 403, 'Hanya Staf PPK yang dapat membuat pengajuan.');

        $realisasiIds = array_values(array_unique(array_filter(array_map('intval', $request->input('realisasi_ids', [])))));

        if ($realisasiIds !== []) {
            $data = $request->validate([
                'jenis_id' => ['required', 'exists:jenis_pertanggungjawaban,id'],
                'nomor' => ['required', 'string', 'max:100', 'unique:pengajuan,nomor'],
                'uraian' => ['required', 'string', 'max:2000'],
                'realisasi_ids' => ['required', 'array', 'min:1'],
                'realisasi_ids.*' => ['integer', 'exists:realisasi_transaksi,id'],
            ]);

            $trxList = RealisasiTransaksi::with(['paket.roKro', 'penyedia'])
                ->whereIn('id', $realisasiIds)
                ->whereNull('pengajuan_id')
                ->get();

            if ($trxList->isEmpty()) {
                return back()->withInput()->with('error', 'Transaksi yang dipilih sudah digunakan atau tidak valid.');
            }

            $totalNominal = (float) $trxList->sum('nominal');
            $makGabungan = $trxList->map(fn ($t) => $t->paket?->roKro?->kode)->filter()->unique()->implode(', ');
            $pelaksanaGabungan = $trxList->map(fn ($t) => $t->penyedia?->nama)->filter()->unique()->implode(', ');
            $firstPaketId = (int) $trxList->first()->paket_id;

            try {
                $p = $this->alur->buat(
                    $request->user(),
                    (int) $data['jenis_id'],
                    $data['nomor'],
                    $data['uraian'],
                    $totalNominal,
                    $makGabungan ?: null,
                    $pelaksanaGabungan ?: null,
                    $firstPaketId,
                );
                RealisasiTransaksi::whereIn('id', $trxList->pluck('id'))->update(['pengajuan_id' => $p->id]);
            } catch (\DomainException $e) {
                return back()->withInput()->with('error', $e->getMessage());
            }

            return redirect()->route('pengajuan.show', $p)->with('ok', 'Lembar Verifikasi dibuat dari '.$trxList->count().' transaksi.');
        }

        $data = $request->validate([
            'paket_id' => ['required', 'exists:paket_pengadaan,id'],
            'jenis_id' => ['required', 'exists:jenis_pertanggungjawaban,id'],
            'nomor' => ['required', 'string', 'max:100', 'unique:pengajuan,nomor'],
            'uraian' => ['required', 'string', 'max:2000'],
            'nominal' => ['required', 'numeric', 'min:0'],
            'mak' => ['nullable', 'string', 'max:100'],
            'pelaksana' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $p = $this->alur->buat(
                $request->user(),
                (int) $data['jenis_id'],
                $data['nomor'],
                $data['uraian'],
                (float) $data['nominal'],
                $data['mak'] ?? null,
                $data['pelaksana'] ?? null,
                (int) $data['paket_id'],
            );
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('pengajuan.show', $p)->with('ok', 'Pengajuan dibuat. Isi checklist dan unggah bukti, lalu kirim ke PPK.');
    }

    public function show(Request $request, Pengajuan $pengajuan)
    {
        abort_unless(Peran::bolehLihatPengajuan($request->user()->peran), 403, 'Bagian Anggaran tidak mengakses lembar verifikasi.');

        $pengajuan->load(['jenis', 'pembuat', 'riwayat.pelaku']);

        $baris = $pengajuan->checklist()->with('template.dokumen')->get();

        // $lembar['ppk'|'ppspm'] = daftar dokumen; tiap dokumen membawa baris pengunggah dan penyetuju
        $lembar = [];
        foreach (array_keys(Peran::PASANGAN) as $set) {
            $perSet = $baris->filter(fn ($b) => $b->template->set_checklist === $set);
            if ($perSet->isEmpty()) {
                continue;
            }

            $lembar[$set] = $perSet
                ->groupBy('template_id')
                ->map(fn ($grup) => [
                    'template' => $grup->first()->template,
                    'rows' => $grup->keyBy('peran'),
                ])
                ->sortBy(fn ($d) => $d['template']->urutan)
                ->values();
        }

        return view('pengajuan.show', compact('pengajuan', 'lembar'));
    }

    /** Simpan checklist saja (tanpa keputusan) */
    public function simpanChecklist(Request $request, Pengajuan $pengajuan)
    {
        $this->simpanItems($request, $pengajuan);

        return back()->with('ok', 'Checklist disimpan.');
    }

    /** Simpan checklist yang sedang terbuka, lalu ambil keputusan */
    public function proses(Request $request, Pengajuan $pengajuan)
    {
        $data = $request->validate([
            'keputusan' => ['required', 'in:setuju,tolak'],
            'alasan' => ['nullable', 'string', 'max:1000'],
        ]);

        // Centang/silang dan catatan ikut tersimpan bersama keputusan,
        // jadi tidak perlu menekan "Simpan checklist" lebih dulu.
        if ($pengajuan->giliran($request->user())) {
            $this->simpanItems($request, $pengajuan);
        }

        try {
            $this->alur->proses($request->user(), $pengajuan->id, $data['keputusan'], $data['alasan'] ?? null);
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $pesan = $data['keputusan'] === 'setuju'
            ? 'Pengajuan disetujui dan diteruskan.'
            : 'Pengajuan dikembalikan ke tahap sebelumnya.';

        return redirect()->route('pengajuan.show', $pengajuan)->with('ok', $pesan);
    }

    /**
     * Simpan baris checklist milik peran yang sedang memegang pengajuan.
     *  - Staf PPK dan Bendahara : hasil (ada/tidak ada/tidak berlaku), catatan, unggah bukti.
     *  - PPK dan PPSPM          : hanya centang (ada) atau silang (tidak_ada) dan catatan. Tanpa unggah.
     */
    private function simpanItems(Request $request, Pengajuan $pengajuan): void
    {
        $user = $request->user();
        abort_unless($pengajuan->giliran($user), 403, 'Bukan giliran Anda.');

        $bolehUnggah = Peran::bolehUnggah($user->peran);
        $hasilBoleh = $bolehUnggah ? ['belum', 'ada', 'tidak_ada', 'na'] : ['belum', 'ada', 'tidak_ada'];

        $request->validate([
            'hasil.*' => ['nullable', Rule::in($hasilBoleh)],
            'catatan.*' => ['nullable', 'string', 'max:500'],
            'file.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        // Baris milik peran saya pada pengajuan ini (plus baris kosong milik staf_ppk jika saya bendahara)
        $items = $pengajuan->checklist()
            ->with('template')
            ->where(function ($q) use ($user) {
                $q->where('peran', $user->peran);
                if ($user->peran === 'bendahara') {
                    $q->orWhere(fn ($sub) => $sub->where('peran', 'staf_ppk')->whereNull('file_path'));
                }
            })
            ->get()
            ->keyBy('id');

        foreach ($items as $id => $item) {
            $berubah = false;

            if ($request->has("hasil.{$id}")) {
                $item->hasil = $request->input("hasil.{$id}");
                $berubah = true;
            }
            if ($request->has("catatan.{$id}")) {
                $item->catatan = $request->input("catatan.{$id}") ?: null;
                $berubah = true;
            }
            if ($bolehUnggah && ($file = $request->file("file.{$id}"))) {
                $this->validasiIsiBerkasBukti($file, "file.{$id}");
                $path = $file->store("pengajuan/{$pengajuan->id}", 'local');
                $item->file_path = $path;
                $item->hasil = 'ada';
                $berubah = true;

                // Sinkronkan ke lembar peran pengunggah lain jika dokumen_id sama
                $dokumenId = $item->template?->dokumen_id;
                $peranLain = $user->peran === 'staf_ppk' ? 'bendahara' : 'staf_ppk';
                if ($dokumenId) {
                    $pengajuan->checklist()
                        ->where('peran', $peranLain)
                        ->whereHas('template', fn ($q) => $q->where('dokumen_id', $dokumenId))
                        ->update([
                            'file_path' => $path,
                            'hasil' => 'ada',
                            'diperiksa_oleh' => $user->id,
                            'diperiksa_at' => now(),
                        ]);
                }
            }

            if (! $berubah) {
                continue;
            }

            if ($item->hasil !== 'belum') {
                $item->diperiksa_oleh = $user->id;
                $item->diperiksa_at = now();
            }
            $item->save();
        }
    }

    /** Sajikan berkas bukti unggahan dari penyimpanan privat (hanya pengguna berwenang). */
    public function lihatBukti(Request $request, Pengajuan $pengajuan, PengajuanChecklist $checklist)
    {
        abort_unless(Peran::bolehLihatPengajuan($request->user()->peran), 403, 'Bagian Anggaran tidak mengakses berkas verifikasi.');
        abort_unless((int) $checklist->pengajuan_id === (int) $pengajuan->id && ! empty($checklist->file_path), 404);

        if (Storage::disk('local')->exists($checklist->file_path)) {
            AuditLogger::catat('pengajuan.unduh_bukti', 'PengajuanChecklist', $checklist->id, null, [
                'pengajuan_id' => $pengajuan->id,
                'file_path' => $checklist->file_path,
            ]);

            return response()->file(Storage::disk('local')->path($checklist->file_path), [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        if (Storage::disk('public')->exists($checklist->file_path)) {
            AuditLogger::catat('pengajuan.unduh_bukti', 'PengajuanChecklist', $checklist->id, null, [
                'pengajuan_id' => $pengajuan->id,
                'file_path' => $checklist->file_path,
            ]);

            return response()->file(Storage::disk('public')->path($checklist->file_path), [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        abort(404, 'Berkas bukti tidak ditemukan.');
    }

    private function validasiIsiBerkasBukti(\Illuminate\Http\UploadedFile $file, string $field): void
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $realPath = $file->getRealPath();

        if ($ext === 'pdf') {
            $fh = @fopen($realPath, 'rb');
            $header = $fh ? fread($fh, 5) : '';
            if ($fh) {
                fclose($fh);
            }
            if ($header !== '%PDF-') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    $field => 'Berkas PDF tidak valid atau rusak (header %PDF- tidak ditemukan).',
                ]);
            }

            return;
        }

        if (in_array($ext, ['jpg', 'jpeg', 'png'], true) && @getimagesize($realPath) === false) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => 'Berkas gambar bukti tidak valid atau rusak.',
            ]);
        }
    }
}
