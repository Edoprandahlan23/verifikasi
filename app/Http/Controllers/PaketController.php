<?php

namespace App\Http\Controllers;

use App\Models\PaketPengadaan;
use App\Models\Pengajuan;
use App\Models\Penyedia;
use App\Models\RoKro;
use App\Models\RoKroDetil;
use App\Services\AuditLogger;
use App\Services\KelolaPaket;
use DomainException;
use Illuminate\Http\Request;

/** Paket Pengadaan (Staf PPK) dan Pembayaran (Bendahara, hanya lihat) */
class PaketController extends Controller
{
    public function __construct(private KelolaPaket $paket)
    {
    }

    public function index(Request $request)
    {
        abort_unless(in_array($request->user()->peran, ['staf_ppk', 'ppk'], true), 403, 'Halaman ini khusus untuk Staf PPK dan PPK.');

        $items = PaketPengadaan::with([
            'roKro.parent.parent.parent.parent.parent.parent',
            'detils.roKro',
            'logs.user',
            'pengajuan',
        ])->latest()->get();

        return view('paket.index', [
            'items' => $items,
            'jumlah' => $items->count(),
            'total' => $items->sum(fn ($p) => $p->totalPagu()),
        ]);
    }

    public function create(Request $request)
    {
        $this->khusus($request, 'staf_ppk');

        return view('paket.form', $this->formData(null));
    }

    public function store(Request $request)
    {
        $this->khusus($request, 'staf_ppk');

        try {
            $dibuat = $this->paket->simpan($request->user(), $this->validasi($request));
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        AuditLogger::catat('paket.buat', 'PaketPengadaan', $dibuat->id ?? null, null, [
            'nama' => $dibuat->nama ?? $request->input('nama'),
            'ro_kro_id' => $request->input('ro_kro_id'),
        ]);

        return redirect()->route('paket.index')->with('ok', 'Paket pengadaan dicatat dan tampil pada modul Pembayaran Bendahara.');
    }

    public function edit(Request $request, PaketPengadaan $paket)
    {
        $this->khusus($request, 'staf_ppk');

        return view('paket.form', $this->formData($paket->load(['roKro', 'detils'])));
    }

    public function update(Request $request, PaketPengadaan $paket)
    {
        $this->khusus($request, 'staf_ppk');

        $sebelum = $paket->only(['nama', 'ro_kro_id', 'penyedia_id', 'nilai_kontrak', 'jalur_pembayaran']);

        try {
            $diubah = $this->paket->simpan($request->user(), $this->validasi($request), $paket);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        AuditLogger::catat(
            'paket.ubah',
            'PaketPengadaan',
            $paket->id,
            $sebelum,
            $diubah->only(['nama', 'ro_kro_id', 'penyedia_id', 'nilai_kontrak', 'jalur_pembayaran'])
        );

        return redirect()->route('paket.index')->with('ok', 'Paket pengadaan diperbarui.');
    }

    public function destroy(Request $request, PaketPengadaan $paket)
    {
        $this->khusus($request, 'staf_ppk');

        $sebelum = ['nama' => $paket->nama, 'ro_kro_id' => $paket->ro_kro_id];
        $id = $paket->id;

        try {
            $this->paket->hapus($request->user(), $paket);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        AuditLogger::catat('paket.hapus', 'PaketPengadaan', $id, $sebelum);

        return redirect()->route('paket.index')->with('ok', 'Paket pengadaan dihapus.');
    }

    /** Modul Pembayaran Bendahara: MAK, jalur (LS/UP-GU), penyedia, pagu/kontrak, realisasi, sisa. */
    public function pembayaran(Request $request)
    {
        $this->khusus($request, 'bendahara');

        $q = PaketPengadaan::with(['roKro.parent.parent.parent.parent.parent.parent', 'penyedia'])
            ->whereHas('roKro', fn ($w) => $w->where('status', '!=', 'void'))
            ->latest();

        if (in_array($request->query('jalur'), ['LS', 'UP/GU'], true)) {
            $q->where('jalur_pembayaran', $request->query('jalur'));
        }

        $items = $q->get();

        $realisasi = Pengajuan::whereIn('paket_id', $items->pluck('id'))
            ->get()
            ->groupBy('paket_id')
            ->map(fn ($g) => (float) $g->filter(fn ($p) => $p->sudahDibayar())->sum('nominal'));

        return view('paket.pembayaran', compact('items', 'realisasi'));
    }

    /** Cetak Detail RUP ke PDF (Lampiran B.3) */
    public function pdf(Request $request, PaketPengadaan $paket)
    {
        abort_unless(in_array($request->user()->peran, ['staf_ppk', 'ppk', 'bendahara', 'ppspm', 'admin'], true), 403);
        $paket->load(['roKro.parent.parent.parent.parent.parent.parent', 'detils.roKro', 'logs.user', 'pengajuan']);

        $html = view('paket.pdf', [
            'paket' => $paket,
            'satker' => strtoupper((string) config('verifikasi.divisi', 'Balai Harta Peninggalan Medan')),
        ])->render();

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a4', 'portrait');

            return $pdf->stream('RUP-'.$paket->kode_rup.'.pdf');
        }

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'ro_kro_id' => ['nullable', 'integer', 'exists:ro_kro,id'],
            'detil_ids' => ['nullable', 'array'],
            'detil_ids.*' => ['integer', 'exists:ro_kro_detil,id'],
            'pagu_paket' => ['nullable', 'numeric', 'min:0'],
            'kode_rup' => ['required', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:255'],
            'dikecualikan' => ['nullable', 'boolean'],
            'metode_pemilihan' => ['nullable', 'string', 'max:100'],
            'jenis_pengadaan' => ['required', 'string', 'max:100'],
            'jenis_kontrak' => ['nullable', 'string', 'max:50'],
            'nilai_hps' => ['nullable', 'numeric', 'min:0'],
            'nilai_kontrak' => ['nullable', 'numeric', 'min:0'],
            'waktu_pelaksanaan' => ['required', 'string', 'max:100'],
            'bulan_mulai' => ['nullable', 'string', 'max:20'],
            'bulan_selesai' => ['nullable', 'string', 'max:20'],
            'jalur_pembayaran' => ['nullable', 'in:LS,UP/GU'],
            'penyedia_id' => ['nullable', 'integer', 'exists:penyedia,id'],
            'nama_penyedia' => ['nullable', 'string', 'max:255'],
        ]);
    }

    /**
     * Akun/MAK belanja pengadaan aktif (52xxxx & 53xxxx) yang masih punya sisa pagu
     * (ditambah akun milik paket yang sedang diedit).
     */
    private function roTersedia(?PaketPengadaan $paket)
    {
        return RoKro::with(['parent.parent.parent.parent.parent.parent', 'pakets'])
            ->akunPengadaan()
            ->where(function ($q) use ($paket) {
                $q->where('status', 'aktif');
                if ($paket) {
                    $q->orWhere('id', $paket->ro_kro_id);
                }
            })
            ->orderBy('kode')
            ->get()
            ->filter(fn (RoKro $ro) => ($paket && $ro->id === $paket->ro_kro_id) || $ro->sisaPaguPaket() > 0)
            ->values();
    }

    private function formData(?PaketPengadaan $paket): array
    {
        $semua = RoKro::where('status', 'aktif')->orderBy('kode')->get();
        $opsiFilter = [
            'program' => $semua->where('level', 'program')->values(),
            'kegiatan' => $semua->where('level', 'kegiatan')->values(),
            'kro' => $semua->where('level', 'kro')->values(),
            'ro' => $semua->where('level', 'ro')->values(),
            'komponen' => $semua->where('level', 'komponen')->values(),
        ];

        $detilList = RoKroDetil::with('roKro.parent.parent.parent.parent.parent.parent')
            ->where('tipe', 'item')
            ->whereHas('roKro', fn ($q) => $q->where('status', 'aktif')->where('level', 'akun'))
            ->orderBy('ro_kro_id')
            ->orderBy('urutan')
            ->get();

        return [
            'paket' => $paket,
            'roList' => $this->roTersedia($paket),
            'detilList' => $detilList,
            'opsiFilter' => $opsiFilter,
            'penyediaList' => Penyedia::orderBy('nama')->get(),
        ];
    }

    private function khusus(Request $request, string $peran): void
    {
        abort_unless($request->user()->peran === $peran, 403, 'Halaman ini khusus untuk peran lain.');
    }
}
