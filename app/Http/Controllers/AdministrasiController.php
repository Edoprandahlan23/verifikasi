<?php

namespace App\Http\Controllers;

use App\Models\DokumenAdministrasi;
use App\Models\JenisPertanggungjawaban;
use App\Models\Pengajuan;
use App\Models\RealisasiTransaksi;
use App\Services\AuditLogger;
use App\Services\Export\DokumenAdministrasiData;
use App\Services\Export\DokumenAdministrasiDocx;
use App\Support\Peran;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Modul Administrasi: cetak BAHP, BAST, dan BAP / Kuitansi Pembayaran (.docx).
 * Seluruh cetak dicatat pada tabel dokumen_administrasi sebagai jejak audit.
 */
class AdministrasiController extends Controller
{
    private const PERAN_CETAK = ['staf_ppk', 'ppk', 'bendahara', 'ppspm'];

    private const TIPE_DOCX = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless(Peran::bolehLihatPengajuan($user->peran), 403, 'Bagian Anggaran tidak mengakses modul administrasi.');

        $scope = $request->query('scope', 'perlu_bast') === 'semua' ? 'semua' : 'perlu_bast';

        $base = Pengajuan::query();
        if ($scope === 'perlu_bast') {
            $base->where(function ($w) {
                $w->whereHas('realisasiTransaksi', fn ($r) => $r->where('perlu_dokumen_bast', true))
                    ->orDoesntHave('realisasiTransaksi');
            });
        }

        $statusCounts = [
            'semua' => (clone $base)->count(),
            'proses' => (clone $base)->where('status', 'proses')->count(),
            'dikembalikan' => (clone $base)->where('status', 'dikembalikan')->count(),
            'selesai' => (clone $base)->where('status', 'selesai')->count(),
        ];

        $q = (clone $base)
            ->with(['paket.penyedia', 'paket.roKro', 'jenis', 'dokumenAdministrasiTerakhir', 'realisasiTransaksi.jenis'])
            ->latest();

        if ($s = $request->query('q')) {
            $q->where(function ($w) use ($s) {
                $w->where('nomor', 'like', "%{$s}%")
                    ->orWhere('uraian', 'like', "%{$s}%")
                    ->orWhereHas('paket', function ($p) use ($s) {
                        $p->where('nama', 'like', "%{$s}%")
                            ->orWhere('kode_rup', 'like', "%{$s}%")
                            ->orWhere('nama_penyedia', 'like', "%{$s}%");
                    })
                    ->orWhereHas('realisasiTransaksi', function ($r) use ($s) {
                        $r->where('nomor_transaksi', 'like', "%{$s}%")
                            ->orWhere('nama_transaksi', 'like', "%{$s}%");
                    });
            });
        }

        if ($st = $request->query('status')) {
            $q->where('status', $st);
        }

        $transaksi = $q->paginate(15)->withQueryString();

        $riwayat = DokumenAdministrasi::with(['pengajuan', 'pencetak'])
            ->latest()
            ->limit(15)
            ->get();

        $bolehCetak = in_array($user->peran, self::PERAN_CETAK, true);
        $bolehBast = Peran::bolehUbahFieldPenyelesaian('nomor_bast', $user->peran);

        $lsJenisIds = JenisPertanggungjawaban::all()
            ->filter(fn (JenisPertanggungjawaban $j) => in_array($j->prefixOtomatis(), ['LSK', 'LSNK'], true))
            ->pluck('id');

        $kandidatLsBast = $bolehCetak && $lsJenisIds->isNotEmpty()
            ? RealisasiTransaksi::with(['jenis', 'paket', 'penyedia', 'pengajuan'])
                ->whereIn('jenis_id', $lsJenisIds)
                ->where('perlu_dokumen_bast', false)
                ->latest('tanggal_transaksi')
                ->latest('id')
                ->get()
            : collect();

        return view('administrasi.index', compact(
            'transaksi',
            'riwayat',
            'statusCounts',
            'bolehCetak',
            'bolehBast',
            'scope',
            'kandidatLsBast'
        ));
    }

    /**
     * Aktifkan kebutuhan dokumen BAST/BAHP/BAP secara manual khusus untuk
     * transaksi LS Kontraktual (LSK) dan LS Non Kontraktual (LSNK) yang sebelumnya dijawab TIDAK.
     */
    public function tambahBast(Request $request)
    {
        $user = $request->user();
        abort_unless(
            in_array($user->peran, self::PERAN_CETAK, true),
            403,
            'Anda tidak memiliki akses untuk menambah transaksi BAST/BAHP/BAP.'
        );

        $data = $request->validate([
            'realisasi_id' => ['required', 'integer', 'exists:realisasi_transaksi,id'],
        ], [
            'realisasi_id.required' => 'Pilih transaksi LS Kontraktual / LS Non Kontraktual terlebih dahulu.',
            'realisasi_id.exists' => 'Transaksi realisasi tidak ditemukan.',
        ]);

        $realisasi = RealisasiTransaksi::with('jenis')->findOrFail($data['realisasi_id']);
        $prefix = $realisasi->jenis?->prefixOtomatis();

        if (! in_array($prefix, ['LSK', 'LSNK'], true)) {
            throw ValidationException::withMessages([
                'realisasi_id' => 'Penambahan manual BAST/BAHP/BAP hanya berlaku untuk transaksi LS Kontraktual dan LS Non Kontraktual.',
            ]);
        }

        $realisasi->update(['perlu_dokumen_bast' => true]);

        AuditLogger::catat('administrasi.aktifkan_bast', 'RealisasiTransaksi', $realisasi->id, ['perlu_dokumen_bast' => false], [
            'perlu_dokumen_bast' => true,
            'nomor_transaksi' => $realisasi->nomor_transaksi,
            'jenis' => $realisasi->jenis?->nama,
        ]);

        return redirect()->route('administrasi.index')
            ->with('ok', 'Transaksi '.$realisasi->nomor_transaksi.' berhasil ditambahkan ke daftar Cetak BAST, BAHP, BAP.');
    }

    public function cetak(Request $request, Pengajuan $pengajuan)
    {
        $user = $request->user();
        abort_unless(
            in_array($user->peran, self::PERAN_CETAK, true),
            403,
            'Anda tidak memiliki akses untuk mencetak dokumen administrasi.'
        );

        $jenisInput = $request->input('jenis_dokumen');
        $jenisUntukCek = is_string($jenisInput) ? $jenisInput : '';

        $data = $request->validate([
            'jenis_dokumen' => ['required', Rule::in(['BAHP', 'BAST', 'BAP'])],
            'nomor_dokumen' => [
                'required',
                'string',
                'max:100',
                Rule::unique('dokumen_administrasi', 'nomor_dokumen')
                    ->where(fn ($q) => $q->where('jenis_dokumen', $jenisUntukCek)
                        ->where('pengajuan_id', '!=', $pengajuan->id)),
            ],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'nomor_sps' => ['required', 'string', 'max:100'],
        ], [
            'jenis_dokumen.required' => 'Jenis dokumen wajib dipilih.',
            'jenis_dokumen.in' => 'Jenis dokumen tidak dikenali.',
            'nomor_dokumen.required' => 'Nomor dokumen wajib diisi.',
            'nomor_dokumen.unique' => 'Nomor dokumen jenis ini sudah dipakai transaksi lain.',
            'tanggal.required' => 'Tanggal dokumen wajib diisi.',
            'tanggal.date' => 'Tanggal dokumen tidak valid.',
            'tanggal.before_or_equal' => 'Tanggal dokumen tidak boleh di masa depan.',
            'nomor_sps.required' => 'Nomor SPS wajib diisi.',
        ]);

        $pengajuan->loadMissing('paket');
        $jenis = $data['jenis_dokumen'];
        $tanggal = Carbon::parse($data['tanggal'])->startOfDay();

        $tanggalKontrak = $pengajuan->tanggal_kontrak ?: $pengajuan->paket?->tanggal_kontrak;
        $tanggalBast = $pengajuan->tanggal_bast ?: $pengajuan->paket?->tanggal_bast;
        $tanggalSp2d = $pengajuan->tanggal_sp2d ?: $pengajuan->paket?->tanggal_sp2d;

        // BAP / Kuitansi hanya untuk transaksi yang benar-benar sudah dibayar/dinyatakan selesai.
        if ($jenis === 'BAP') {
            if ($pengajuan->status !== 'selesai') {
                throw ValidationException::withMessages([
                    'jenis_dokumen' => 'BAP / Kuitansi hanya dapat dicetak setelah transaksi selesai divalidasi PPSPM.',
                ]);
            }

            $kurang = [];
            if (trim((string) ($pengajuan->nomor_spp ?: ($pengajuan->paket?->nomor_spp ?? ''))) === '') {
                $kurang[] = 'Nomor SPP';
            }
            if (trim((string) ($pengajuan->nomor_spm ?: ($pengajuan->paket?->nomor_spm ?? ''))) === '') {
                $kurang[] = 'Nomor SPM';
            }
            if (trim((string) ($pengajuan->nomor_sp2d ?: ($pengajuan->paket?->nomor_sp2d ?? ''))) === '') {
                $kurang[] = 'Nomor SP2D';
            }
            if ($kurang !== []) {
                throw ValidationException::withMessages([
                    'jenis_dokumen' => 'BAP / Kuitansi belum dapat dicetak. Lengkapi di menu Penyelesaian: '.implode(', ', $kurang).'.',
                ]);
            }
        }

        if ($jenis === 'BAST') {
            $bolehBast = Peran::bolehUbahFieldPenyelesaian('nomor_bast', $user->peran);

            if ($bolehBast) {
                if ($tanggalKontrak && $tanggal->lt(Carbon::parse($tanggalKontrak)->startOfDay())) {
                    throw ValidationException::withMessages([
                        'tanggal' => 'Tanggal BAST tidak boleh sebelum tanggal kontrak.',
                    ]);
                }
            } else {
                $existingNomor = trim((string) ($pengajuan->nomor_bast ?: ($pengajuan->paket?->nomor_bast ?? '')));
                $existingTanggalMentah = $pengajuan->tanggal_bast ?: $pengajuan->paket?->tanggal_bast;
                $existingTanggal = $existingTanggalMentah
                    ? Carbon::parse($existingTanggalMentah)->format('Y-m-d')
                    : '';

                if ($existingNomor === '' || $existingTanggal === '') {
                    throw ValidationException::withMessages([
                        'nomor_dokumen' => 'Nomor dan tanggal BAST belum dicatat. Minta Staf PPK/PPK mencatat BAST terlebih dahulu.',
                    ]);
                }
                if ($data['nomor_dokumen'] !== $existingNomor || $data['tanggal'] !== $existingTanggal) {
                    throw ValidationException::withMessages([
                        'nomor_dokumen' => 'Hanya Staf PPK/PPK yang dapat mengubah nomor dan tanggal BAST.',
                    ]);
                }
            }
        }

        if ($jenis === 'BAHP' && $tanggalKontrak && $tanggal->lt(Carbon::parse($tanggalKontrak)->startOfDay())) {
            throw ValidationException::withMessages([
                'tanggal' => 'Tanggal BAHP tidak boleh sebelum tanggal kontrak.',
            ]);
        }

        if ($jenis === 'BAP') {
            if ($tanggalBast && $tanggal->lt(Carbon::parse($tanggalBast)->startOfDay())) {
                throw ValidationException::withMessages([
                    'tanggal' => 'Tanggal BAP / Kuitansi tidak boleh sebelum tanggal BAST.',
                ]);
            }
            if ($tanggalSp2d && $tanggal->lt(Carbon::parse($tanggalSp2d)->startOfDay())) {
                throw ValidationException::withMessages([
                    'tanggal' => 'Tanggal BAP / Kuitansi tidak boleh sebelum tanggal SP2D.',
                ]);
            }
        }

        // BAHP/BAST boleh dicetak lebih awal, tetapi diberi penanda belum final bila transaksi belum selesai.
        $data['draft'] = $pengajuan->status !== 'selesai';
        $kodeVerifikasi = (string) Str::uuid();
        $data['kode_verifikasi'] = $kodeVerifikasi;
        $data['url_verifikasi'] = route('dokumen.verifikasi', $kodeVerifikasi);

        $dokumen = DokumenAdministrasiData::dari($pengajuan, $data);
        $dokumen['kode_verifikasi'] = $kodeVerifikasi;
        $dokumen['url_verifikasi'] = $data['url_verifikasi'];
        $path = DokumenAdministrasiDocx::buat($dokumen);
        $hashSha256 = hash_file('sha256', $path) ?: null;

        DB::transaction(function () use ($pengajuan, $data, $jenis, $user, $kodeVerifikasi, $hashSha256) {
            if ($jenis === 'BAST' && Peran::bolehUbahFieldPenyelesaian('nomor_bast', $user->peran)) {
                $pengajuan->update([
                    'nomor_bast' => $data['nomor_dokumen'],
                    'tanggal_bast' => $data['tanggal'],
                    'penyelesaian_diperbarui_oleh' => $user->id,
                    'penyelesaian_diperbarui_pada' => now(),
                ]);
            }

            $pengajuan->dokumenAdministrasi()->create([
                'jenis_dokumen' => $jenis,
                'nomor_dokumen' => $data['nomor_dokumen'],
                'tanggal' => $data['tanggal'],
                'nomor_sps' => $data['nomor_sps'],
                'dicetak_oleh' => $user->id,
                'kode_verifikasi' => $kodeVerifikasi,
                'hash_sha256' => $hashSha256,
                'status_tte' => 'belum_tte',
            ]);
        });

        AuditLogger::catat('administrasi.cetak', 'Pengajuan', $pengajuan->id, null, [
            'jenis_dokumen' => $jenis,
            'nomor_dokumen' => $data['nomor_dokumen'],
            'tanggal' => $data['tanggal'],
            'draft' => $data['draft'],
            'kode_verifikasi' => $kodeVerifikasi,
            'hash_sha256' => $hashSha256,
        ]);

        $slug = Str::slug($pengajuan->nomor) ?: 'pengajuan-'.$pengajuan->id;
        $filename = $jenis.'-'.$slug.'.docx';

        return response()->download($path, $filename, ['Content-Type' => self::TIPE_DOCX])
            ->deleteFileAfterSend(true);
    }
}
