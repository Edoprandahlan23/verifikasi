<?php

namespace App\Http\Controllers;

use App\Models\JenisPertanggungjawaban;
use App\Models\PaketPengadaan;
use App\Models\Pengajuan;
use App\Models\Penyedia;
use App\Models\RealisasiTransaksi;
use App\Services\AlurPengajuan;
use App\Services\AuditLogger;
use App\Services\Export\Terbilang;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Realisasi Pengadaan (Staf PPK): transaksi realisasi, Nota Pembayaran PDF & integrasi Lembar Verifikasi */
class RealisasiController extends Controller
{
    public function __construct(private AlurPengajuan $alur)
    {
    }

    public function index(Request $request)
    {
        abort_unless($request->user()->peran === 'staf_ppk', 403, 'Hanya Staf PPK.');

        $realisasiRows = RealisasiTransaksi::with(['paket.roKro', 'jenis', 'penyedia', 'pengajuan'])
            ->latest()
            ->get();

        // Fallback tampilan transaksi lama (pengajuan tanpa realisasi_transaksi)
        $linkedPengajuanIds = $realisasiRows->pluck('pengajuan_id')->filter()->all();
        $transaksiLama = Pengajuan::with(['paket.roKro', 'jenis'])
            ->whereNotNull('paket_id')
            ->when($linkedPengajuanIds !== [], fn ($q) => $q->whereNotIn('id', $linkedPengajuanIds))
            ->latest()
            ->get();

        $proses = (float) $transaksiLama->reject(fn ($p) => $p->sudahDibayar())->sum('nominal')
            + (float) $realisasiRows->filter(fn ($r) => ! $r->pengajuan || ! $r->pengajuan->sudahDibayar())->sum('nominal');
        $realisasi = (float) $transaksiLama->filter(fn ($p) => $p->sudahDibayar())->sum('nominal')
            + (float) $realisasiRows->filter(fn ($r) => $r->pengajuan && $r->pengajuan->sudahDibayar())->sum('nominal');
        $totalPaket = (float) PaketPengadaan::with('roKro')->get()->sum(fn ($p) => $p->totalPagu());

        $paketList = PaketPengadaan::with('roKro')
            ->whereHas('roKro', fn ($q) => $q->where('status', '!=', 'void'))
            ->orderBy('nama')
            ->get()
            ->map(function (PaketPengadaan $paket) {
                $terpakai = (float) Pengajuan::where('paket_id', $paket->id)->sum('nominal')
                    + (float) RealisasiTransaksi::where('paket_id', $paket->id)->whereNull('pengajuan_id')->sum('nominal');
                $pagu = $paket->totalPagu();
                $batas = $paket->nilai_kontrak !== null && (float) $paket->nilai_kontrak > 0
                    ? min($pagu, (float) $paket->nilai_kontrak)
                    : $pagu;

                return [
                    'id' => $paket->id,
                    'nama' => $paket->nama,
                    'kode_rup' => $paket->kode_rup,
                    'mak' => $paket->roKro ? $paket->roKro->kodeLengkap() : '-',
                    'kode_akun' => $paket->roKro?->kode ?? '',
                    'dikecualikan' => (bool) $paket->dikecualikan,
                    'pagu' => $batas,
                    'terpakai' => $terpakai,
                    'sisa' => max(0, $batas - $terpakai),
                ];
            });

        $jenisList = JenisPertanggungjawaban::where('aktif', true)->orderBy('nama')->get()
            ->map(function (JenisPertanggungjawaban $j) {
                $j->setAttribute('prefix_auto', $j->prefixOtomatis());
                $j->setAttribute('aturan_filter_auto', $j->aturanFilter());
                $j->setAttribute('nomor_berikut', RealisasiTransaksi::nomorBerikutnya($j));

                return $j;
            });
        $penyediaList = Penyedia::orderBy('nama')->get();

        return view('realisasi.index', [
            'realisasiRows' => $realisasiRows,
            'transaksi' => $transaksiLama,
            'proses' => $proses,
            'realisasi' => $realisasi,
            'totalPaket' => $totalPaket,
            'paketList' => $paketList,
            'jenisList' => $jenisList,
            'penyediaList' => $penyediaList,
        ]);
    }

    public function nomorOtomatis(Request $request)
    {
        abort_unless($request->user()->peran === 'staf_ppk', 403);
        $jenis = JenisPertanggungjawaban::findOrFail((int) $request->query('jenis_id'));

        return response()->json([
            'nomor' => RealisasiTransaksi::nomorBerikutnya($jenis),
            'prefix' => $jenis->prefixOtomatis(),
            'aturan_filter' => $jenis->aturanFilter(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->peran === 'staf_ppk', 403, 'Hanya Staf PPK.');

        $d = $request->validate([
            'jenis_id' => ['required', 'integer', 'exists:jenis_pertanggungjawaban,id'],
            'paket_id' => ['required', 'integer', 'exists:paket_pengadaan,id'],
            'penyedia_id' => ['nullable', 'integer', 'exists:penyedia,id'],
            'nama_transaksi' => ['required', 'string', 'max:255'],
            'uraian' => ['nullable', 'string', 'max:2000'],
            'tanggal_transaksi' => ['nullable', 'date'],
            'nominal' => ['required', 'numeric', 'min:0'],
            'nomor_bukti' => ['nullable', 'string', 'max:120'],
            'tanggal_bukti' => ['nullable', 'date'],
            'pakai_hps' => ['nullable', 'boolean'],
            'mode_ppn' => ['nullable', 'in:none,tambah_11,include'],
            'rincian' => ['nullable', 'array'],
            'rincian.*.keterangan' => ['nullable', 'string', 'max:255'],
            'rincian.*.jumlah' => ['nullable', 'numeric', 'min:0'],
            'rincian.*.satuan' => ['nullable', 'string', 'max:40'],
            'rincian.*.total' => ['nullable', 'numeric', 'min:0'],
            'rincian.*.catatan' => ['nullable', 'string', 'max:255'],
            'perlu_lembar_verifikasi' => ['required', 'in:0,1'],
            'perlu_dokumen_bast' => ['required', 'in:0,1'],
        ]);

        try {
            $trx = DB::transaction(function () use ($request, $d) {
                $jenis = JenisPertanggungjawaban::findOrFail((int) $d['jenis_id']);
                $paket = PaketPengadaan::with('roKro')->findOrFail((int) $d['paket_id']);
                $penyedia = ! empty($d['penyedia_id']) ? Penyedia::find((int) $d['penyedia_id']) : null;
                $nomor = RealisasiTransaksi::nomorBerikutnya($jenis);

                $rincian = collect($d['rincian'] ?? [])
                    ->filter(fn ($row) => is_array($row) && trim((string) ($row['keterangan'] ?? '')) !== '')
                    ->values()
                    ->all();

                $perluVerif = $d['perlu_lembar_verifikasi'] === '1';
                $pengajuan = null;

                if ($perluVerif) {
                    $pengajuan = $this->alur->buat(
                        $request->user(),
                        $jenis->id,
                        $nomor,
                        trim((string) ($d['uraian'] ?: $d['nama_transaksi'])),
                        (float) $d['nominal'],
                        $paket->roKro?->kodeLengkap(),
                        $penyedia?->nama,
                        $paket->id,
                    );
                }

                $trx = RealisasiTransaksi::create([
                    'nomor_transaksi' => $nomor,
                    'tanggal_transaksi' => $d['tanggal_transaksi'] ?? now()->toDateString(),
                    'jenis_id' => $jenis->id,
                    'paket_id' => $paket->id,
                    'penyedia_id' => $penyedia?->id,
                    'nama_transaksi' => trim($d['nama_transaksi']),
                    'uraian' => isset($d['uraian']) ? trim((string) $d['uraian']) ?: null : null,
                    'nominal' => (float) $d['nominal'],
                    'nomor_bukti' => isset($d['nomor_bukti']) ? trim((string) $d['nomor_bukti']) ?: null : null,
                    'tanggal_bukti' => $d['tanggal_bukti'] ?? null,
                    'pakai_hps' => (bool) ($d['pakai_hps'] ?? false),
                    'mode_ppn' => $d['mode_ppn'] ?? 'include',
                    'rincian_json' => $rincian !== [] ? $rincian : null,
                    'perlu_lembar_verifikasi' => $perluVerif,
                    'perlu_dokumen_bast' => $d['perlu_dokumen_bast'] === '1',
                    'pengajuan_id' => $pengajuan?->id,
                    'dibuat_oleh' => $request->user()->id,
                ]);

                AuditLogger::catat('realisasi.buat', 'RealisasiTransaksi', $trx->id, null, [
                    'nomor_transaksi' => $trx->nomor_transaksi,
                    'nominal' => (float) $trx->nominal,
                    'perlu_lembar_verifikasi' => $perluVerif,
                    'perlu_dokumen_bast' => $trx->perlu_dokumen_bast,
                ]);

                return $trx;
            });
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('realisasi.index')
            ->with('ok', 'Realisasi '.$trx->nomor_transaksi.' tersimpan.')
            ->with('nota_url', route('realisasi.nota', $trx));
    }

    public function update(Request $request, RealisasiTransaksi $realisasi)
    {
        abort_unless($request->user()->peran === 'staf_ppk', 403, 'Hanya Staf PPK.');

        $d = $request->validate([
            'nama_transaksi' => ['required', 'string', 'max:255'],
            'uraian' => ['nullable', 'string', 'max:2000'],
            'nominal' => ['required', 'numeric', 'min:0'],
            'nomor_bukti' => ['nullable', 'string', 'max:120'],
            'tanggal_bukti' => ['nullable', 'date'],
        ]);

        $realisasi->update($d);
        AuditLogger::catat('realisasi.ubah', 'RealisasiTransaksi', $realisasi->id, null, $d);

        return redirect()->route('realisasi.index')->with('ok', 'Data realisasi '.$realisasi->nomor_transaksi.' diperbarui.');
    }

    public function destroy(Request $request, RealisasiTransaksi $realisasi)
    {
        abort_unless($request->user()->peran === 'staf_ppk', 403, 'Hanya Staf PPK.');

        if (! $realisasi->bolehDihapus()) {
            return back()->with('error', 'Realisasi yang sudah diproses verifikasi/selesai tidak dapat dihapus.');
        }

        $nomor = $realisasi->nomor_transaksi;
        $id = $realisasi->id;
        DB::transaction(function () use ($realisasi) {
            if ($realisasi->pengajuan && (int) $realisasi->pengajuan->tahap <= 1 && $realisasi->pengajuan->status !== 'selesai') {
                $realisasi->pengajuan->delete();
            }
            $realisasi->delete();
        });

        AuditLogger::catat('realisasi.hapus', 'RealisasiTransaksi', $id, ['nomor_transaksi' => $nomor]);

        return redirect()->route('realisasi.index')->with('ok', 'Realisasi '.$nomor.' dihapus. Nomor urut tersebut dapat digunakan kembali.');
    }

    /** Cetak Nota Pembayaran (.pdf) sesuai Lampiran B.4 (hal. 29–30). */
    public function notaPdf(Request $request, RealisasiTransaksi $realisasi)
    {
        abort_unless(in_array($request->user()->peran, ['staf_ppk', 'ppk', 'bendahara', 'ppspm', 'admin'], true), 403);
        $realisasi->load(['jenis', 'paket.roKro', 'penyedia']);

        return $this->renderNotaPdf($realisasi);
    }

    /** Cetak Nota Pembayaran (.pdf) untuk data pengajuan lama tanpa baris realisasi_transaksi. */
    public function notaPdfPengajuan(Request $request, Pengajuan $pengajuan)
    {
        abort_unless(in_array($request->user()->peran, ['staf_ppk', 'ppk', 'bendahara', 'ppspm', 'admin'], true), 403);
        $pengajuan->load(['jenis', 'paket.roKro', 'paket.penyedia']);

        $trx = (object) [
            'nomor_transaksi' => $pengajuan->nomor,
            'tanggal_transaksi' => $pengajuan->created_at,
            'jenis' => $pengajuan->jenis,
            'paket' => $pengajuan->paket,
            'penyedia' => $pengajuan->paket?->penyedia,
            'nama_transaksi' => $pengajuan->uraian,
            'uraian' => $pengajuan->uraian,
            'nominal' => (float) $pengajuan->nominal,
            'pakai_hps' => false,
            'mode_ppn' => 'include',
            'rincian_json' => null,
            'nomor_bukti' => $pengajuan->nomor_kontrak ?? $pengajuan->nomor_bast ?? null,
            'tanggal_bukti' => $pengajuan->tanggal_kontrak ?? $pengajuan->tanggal_bast ?? null,
        ];

        return $this->renderNotaPdf($trx);
    }

    private function renderNotaPdf(object $trx)
    {
        $total = (float) $trx->nominal;
        $terbilang = Terbilang::rupiah($total);

        $html = view('realisasi.nota_pdf', [
            'trx' => $trx,
            'terbilang' => $terbilang,
        ])->render();

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a4', 'portrait');
            $namaFile = 'Nota-'.preg_replace('/[^A-Za-z0-9\-]/', '-', $trx->nomor_transaksi).'.pdf';

            return $pdf->stream($namaFile);
        }

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
    }
}
