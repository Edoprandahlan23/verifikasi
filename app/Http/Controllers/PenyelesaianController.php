<?php

namespace App\Http\Controllers;

use App\Models\Pengajuan;
use App\Models\PenyelesaianLog;
use App\Support\Peran;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenyelesaianController extends Controller
{
    private const FIELD = [
        'nomor_kontrak', 'tanggal_kontrak',
        'nomor_bast', 'tanggal_bast',
        'nomor_spp', 'tanggal_spp',
        'nomor_spm', 'tanggal_spm',
        'nomor_sp2d', 'tanggal_sp2d',
    ];

    private const PASANGAN = [
        'kontrak' => ['nomor_kontrak', 'tanggal_kontrak'],
        'bast' => ['nomor_bast', 'tanggal_bast'],
        'spp' => ['nomor_spp', 'tanggal_spp'],
        'spm' => ['nomor_spm', 'tanggal_spm'],
        'sp2d' => ['nomor_sp2d', 'tanggal_sp2d'],
    ];

    public function index(Request $request)
    {
        $peran = $request->user()->peran;
        abort_unless(Peran::bolehLihatPengajuan($peran), 403, 'Bagian Anggaran tidak mengakses modul penyelesaian.');

        $q = Pengajuan::with(['paket.penyedia', 'penyelesaianOleh'])
            ->where('status', 'selesai')
            ->latest('updated_at');

        if ($s = $request->query('q')) {
            $q->where(function ($w) use ($s) {
                $w->where('nomor', 'like', "%{$s}%")
                    ->orWhere('uraian', 'like', "%{$s}%")
                    ->orWhere('nomor_kontrak', 'like', "%{$s}%")
                    ->orWhere('nomor_bast', 'like', "%{$s}%")
                    ->orWhere('nomor_spp', 'like', "%{$s}%")
                    ->orWhere('nomor_spm', 'like', "%{$s}%")
                    ->orWhere('nomor_sp2d', 'like', "%{$s}%")
                    ->orWhereHas('paket', function ($p) use ($s) {
                        $p->where('nama', 'like', "%{$s}%")
                            ->orWhere('kode_rup', 'like', "%{$s}%")
                            ->orWhere('nama_penyedia', 'like', "%{$s}%");
                    });
            });
        }

        $transaksi = $q->paginate(15)->withQueryString();
        $bolehUbah = Peran::bolehCatatPenyelesaian($peran);
        $fieldBoleh = [];
        foreach (self::FIELD as $field) {
            $fieldBoleh[$field] = Peran::bolehUbahFieldPenyelesaian($field, $peran);
        }
        $labelAkses = Peran::labelAksesPenyelesaian($peran);

        return view('penyelesaian.index', compact('transaksi', 'bolehUbah', 'fieldBoleh', 'labelAkses'));
    }

    public function simpan(Request $request, Pengajuan $pengajuan)
    {
        $user = $request->user();

        abort_unless(
            Peran::bolehCatatPenyelesaian($user->peran),
            403,
            'Anda tidak memiliki akses untuk mengubah data penyelesaian administratif.'
        );

        abort_unless(
            $pengajuan->status === 'selesai',
            403,
            'Pencatatan administratif hanya untuk transaksi yang telah selesai divalidasi PPSPM.'
        );

        $boleh = Peran::fieldPenyelesaianUntuk($user->peran);

        // Tolak field di luar kewenangan peran yang dikirim dengan nilai.
        foreach (self::FIELD as $field) {
            if (! in_array($field, $boleh, true) && $request->filled($field)) {
                abort(403, 'Anda tidak berwenang mengubah '.self::labelField($field).'.');
            }
        }

        $rules = [];
        $messages = [];
        foreach (self::FIELD as $field) {
            if (str_starts_with($field, 'nomor_')) {
                $rules[$field] = ['nullable', 'string', 'max:100'];
            } else {
                $rules[$field] = ['nullable', 'date'];
                $messages[$field.'.date'] = 'Tanggal '.self::labelKelompok(Peran::kelompokFieldPenyelesaian($field)).' tidak valid.';
            }
        }

        $data = $request->validate($rules, $messages);

        $input = [];
        $semuaInput = $request->all();
        foreach ($boleh as $field) {
            // Field yang tidak dikirim tidak diubah (mis. field disabled/partial update).
            if (! array_key_exists($field, $semuaInput)) {
                continue;
            }
            $nilai = $data[$field] ?? null;
            if (str_starts_with($field, 'nomor_') && is_string($nilai)) {
                $nilai = trim($nilai);
                $nilai = $nilai === '' ? null : $nilai;
            }
            $input[$field] = $nilai;
        }

        // Nomor dan tanggal harus diisi berdua atau dikosongkan berdua.
        $errors = [];
        $nilaiEfektif = [];
        foreach (self::PASANGAN as $kelompok => [$fNomor, $fTanggal]) {
            $nomor = array_key_exists($fNomor, $input) ? $input[$fNomor] : $pengajuan->{$fNomor};
            $tanggal = array_key_exists($fTanggal, $input) ? $input[$fTanggal] : $pengajuan->{$fTanggal};
            $nilaiEfektif[$fNomor] = $nomor;
            $nilaiEfektif[$fTanggal] = $tanggal;

            if (! in_array($fNomor, $boleh, true)) {
                continue;
            }
            if (! array_key_exists($fNomor, $input) && ! array_key_exists($fTanggal, $input)) {
                continue;
            }

            $nomorKosong = $nomor === null || trim((string) $nomor) === '';
            $tanggalKosong = $tanggal === null || $tanggal === '';
            if ($nomorKosong !== $tanggalKosong) {
                $errors[$nomorKosong ? $fNomor : $fTanggal] = 'Nomor dan tanggal '.Peran::LABEL_KELOMPOK_PENYELESAIAN[$kelompok].' harus diisi berdua atau dikosongkan.';
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        // Gabungkan nilai baru dengan nilai lama untuk memeriksa urutan tanggal.
        $tanggalEfektif = [];
        foreach (self::PASANGAN as $kelompok => [$fNomor, $fTanggal]) {
            $nilai = $nilaiEfektif[$fTanggal];
            $tanggalEfektif[$kelompok] = $nilai
                ? Carbon::parse($nilai)->startOfDay()
                : null;
        }

        $today = Carbon::today();
        foreach ($boleh as $field) {
            if (! str_starts_with($field, 'tanggal_')) {
                continue;
            }
            $kelompok = Peran::kelompokFieldPenyelesaian($field);
            $tanggal = $tanggalEfektif[$kelompok] ?? null;
            if ($tanggal && $tanggal->gt($today)) {
                $errors[$field] = 'Tanggal '.Peran::LABEL_KELOMPOK_PENYELESAIAN[$kelompok].' tidak boleh di masa depan.';
            }
        }

        $cekUrutan = function (string $kiri, string $kanan, string $pesan) use (&$errors, $tanggalEfektif, $boleh) {
            $a = $tanggalEfektif[$kiri] ?? null;
            $b = $tanggalEfektif[$kanan] ?? null;
            if (! $a || ! $b || $a->lte($b)) {
                return;
            }
            $target = in_array('tanggal_'.$kiri, $boleh, true)
                ? 'tanggal_'.$kiri
                : (in_array('tanggal_'.$kanan, $boleh, true) ? 'tanggal_'.$kanan : null);
            if ($target !== null && ! isset($errors[$target])) {
                $errors[$target] = $pesan;
            }
        };
        $cekUrutan('kontrak', 'bast', 'Tanggal kontrak tidak boleh setelah tanggal BAST.');
        $cekUrutan('kontrak', 'spp', 'Tanggal kontrak tidak boleh setelah tanggal SPP.');
        $cekUrutan('kontrak', 'spm', 'Tanggal kontrak tidak boleh setelah tanggal SPM.');
        $cekUrutan('kontrak', 'sp2d', 'Tanggal kontrak tidak boleh setelah tanggal SP2D.');
        $cekUrutan('spp', 'spm', 'Tanggal SPP tidak boleh setelah tanggal SPM.');
        $cekUrutan('spm', 'sp2d', 'Tanggal SPM tidak boleh setelah tanggal SP2D.');

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($pengajuan, $input, $user) {
            $p = Pengajuan::lockForUpdate()->findOrFail($pengajuan->id);
            abort_unless(
                $p->status === 'selesai',
                403,
                'Pencatatan administratif hanya untuk transaksi yang telah selesai divalidasi PPSPM.'
            );
            abort_unless(
                $p->penyelesaian_final_pada === null,
                403,
                'Data penyelesaian sudah difinalisasi dan tidak dapat diubah.'
            );

            $sekarang = now();
            foreach ($input as $field => $nilaiBaru) {
                $nilaiLama = self::nilaiTeks($p->{$field});
                $nilaiBaru = self::nilaiTeks($nilaiBaru);
                if ($nilaiLama === $nilaiBaru) {
                    continue;
                }
                PenyelesaianLog::create([
                    'pengajuan_id' => $p->id,
                    'field' => $field,
                    'nilai_lama' => $nilaiLama,
                    'nilai_baru' => $nilaiBaru,
                    'diubah_oleh' => $user->id,
                    'diubah_pada' => $sekarang,
                ]);
            }

            $p->update($input + [
                'penyelesaian_diperbarui_oleh' => $user->id,
                'penyelesaian_diperbarui_pada' => $sekarang,
            ]);
        });

        return back()->with('ok', 'Data penyelesaian administratif untuk '.$pengajuan->nomor.' berhasil disimpan.');
    }

    public function finalisasi(Request $request, Pengajuan $pengajuan)
    {
        $user = $request->user();

        abort_unless($user->peran === 'ppspm', 403, 'Hanya PPSPM yang dapat memfinalisasi data penyelesaian.');
        abort_unless($pengajuan->status === 'selesai', 403, 'Hanya transaksi yang telah selesai yang dapat difinalisasi.');
        abort_unless($pengajuan->penyelesaian_final_pada === null, 403, 'Data penyelesaian sudah difinalisasi.');

        $pengajuan->update([
            'penyelesaian_final_pada' => now(),
            'penyelesaian_final_oleh' => $user->id,
        ]);

        return back()->with('ok', 'Data penyelesaian '.$pengajuan->nomor.' telah difinalisasi dan dikunci.');
    }

    public function riwayat(Request $request, Pengajuan $pengajuan)
    {
        abort_unless(Peran::bolehLihatPengajuan($request->user()->peran), 403, 'Bagian Anggaran tidak mengakses modul penyelesaian.');

        $logs = PenyelesaianLog::with('pengubah')
            ->where('pengajuan_id', $pengajuan->id)
            ->latest('diubah_pada')
            ->latest('id')
            ->get();

        return view('penyelesaian.riwayat', compact('pengajuan', 'logs'));
    }

    private static function nilaiTeks(mixed $nilai): ?string
    {
        if ($nilai instanceof \DateTimeInterface) {
            return $nilai->format('Y-m-d');
        }

        return $nilai === null || $nilai === '' ? null : (string) $nilai;
    }

    private static function labelField(string $field): string
    {
        $kelompok = Peran::kelompokFieldPenyelesaian($field);
        $label = Peran::LABEL_KELOMPOK_PENYELESAIAN[$kelompok] ?? $field;

        return str_starts_with($field, 'tanggal_') ? 'tanggal '.$label : 'nomor '.$label;
    }

    private static function labelKelompok(?string $kelompok): string
    {
        return Peran::LABEL_KELOMPOK_PENYELESAIAN[$kelompok ?? ''] ?? '';
    }
}
