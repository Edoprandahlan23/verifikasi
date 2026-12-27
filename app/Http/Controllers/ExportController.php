<?php

namespace App\Http\Controllers;

use App\Models\Pengajuan;
use App\Services\AuditLogger;
use App\Services\Export\LembarData;
use App\Services\Export\LembarDocx;
use App\Services\Export\LembarXlsx;
use App\Support\Peran;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Unduh Lembar Verifikasi dalam format Word (.docx) dan Excel (.xlsx).
 */
class ExportController extends Controller
{
    private const TIPE_DOCX = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
    private const TIPE_XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    /** Excel: satu berkas, satu sheet per lembar (PPK dan PPSPM) */
    public function xlsx(Request $request, Pengajuan $pengajuan)
    {
        abort_unless(Peran::bolehLihatPengajuan($request->user()->peran), 403);

        $path = LembarXlsx::buat(LembarData::dari($pengajuan));
        AuditLogger::catat('pengajuan.unduh_lembar_xlsx', 'Pengajuan', $pengajuan->id, null, ['nomor' => $pengajuan->nomor]);

        return response()->download($path, $this->namaFile($pengajuan, 'xlsx'), ['Content-Type' => self::TIPE_XLSX])
            ->deleteFileAfterSend(true);
    }

    /** Word: satu lembar per berkas ($set = ppk atau ppspm) */
    public function docx(Request $request, Pengajuan $pengajuan, string $set)
    {
        abort_unless(Peran::bolehLihatPengajuan($request->user()->peran), 403);
        abort_unless(in_array($set, ['ppk', 'ppspm'], true), 404);

        $data = LembarData::dari($pengajuan);
        abort_unless(isset($data['lembar'][$set]), 404, 'Lembar ini belum ada pada pengajuan.');

        $path = LembarDocx::buat($data, $set);
        AuditLogger::catat('pengajuan.unduh_lembar_docx', 'Pengajuan', $pengajuan->id, null, ['nomor' => $pengajuan->nomor, 'set' => $set]);

        return response()->download($path, $this->namaFile($pengajuan, 'docx', $set), ['Content-Type' => self::TIPE_DOCX])
            ->deleteFileAfterSend(true);
    }

    private function namaFile(Pengajuan $p, string $ekstensi, ?string $set = null): string
    {
        $nomor = Str::slug($p->nomor) ?: 'pengajuan-'.$p->id;
        $lembar = $set ? '-'.$set : '';

        return "lembar-verifikasi{$lembar}-{$nomor}.{$ekstensi}";
    }
}
