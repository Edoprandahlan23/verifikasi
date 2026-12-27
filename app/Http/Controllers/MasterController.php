<?php

namespace App\Http\Controllers;

use App\Models\JenisPertanggungjawaban;
use App\Models\TemplateChecklist;
use App\Services\AuditLogger;
use App\Services\KelolaMaster;
use App\Support\Peran;
use DomainException;
use Illuminate\Http\Request;

/**
 * Kelola jenis pertanggungjawaban (yang 11 itu, dan bisa ditambah) beserta
 * daftar dokumennya. Hanya Staf PPK dan Bendahara.
 */
class MasterController extends Controller
{
    public function __construct(private KelolaMaster $master)
    {
    }

    public function index(Request $request)
    {
        $this->izin($request);

        $jenisList = JenisPertanggungjawaban::where('aktif', true)
            ->withCount([
                'templates as dok_ppk_count' => fn ($q) => $q->where('aktif', true)->where('set_checklist', 'ppk'),
                'templates as dok_ppspm_count' => fn ($q) => $q->where('aktif', true)->where('set_checklist', 'ppspm'),
                'pengajuan as pengajuan_count',
            ])
            ->orderBy('urutan')
            ->get();

        return view('master.index', compact('jenisList'));
    }

    public function show(Request $request, JenisPertanggungjawaban $jenis)
    {
        $this->izin($request);
        abort_unless($jenis->aktif, 404);

        $dokumen = [];
        foreach (array_keys(Peran::PASANGAN) as $set) {
            $dokumen[$set] = TemplateChecklist::with('dokumen')
                ->where('jenis_id', $jenis->id)
                ->where('set_checklist', $set)
                ->where('aktif', true)
                ->orderBy('urutan')
                ->get();
        }

        $berjalan = $jenis->pengajuan()->where('status', '!=', 'selesai')->count();

        return view('master.show', compact('jenis', 'dokumen', 'berjalan'));
    }

    public function storeJenis(Request $request)
    {
        $this->izin($request);

        $data = $request->validate(['nama' => ['required', 'string', 'max:150']]);

        try {
            $jenis = $this->master->tambahJenis($data['nama']);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        AuditLogger::catat('master.jenis.buat', 'JenisPertanggungjawaban', $jenis->id, null, ['nama' => $jenis->nama]);

        return redirect()->route('master.show', $jenis)
            ->with('ok', "Jenis \"{$jenis->nama}\" ditambahkan. Sekarang isi daftar dokumennya.");
    }

    public function destroyJenis(Request $request, JenisPertanggungjawaban $jenis)
    {
        $this->izin($request);

        $pesan = $this->master->hapusJenis($jenis);
        AuditLogger::catat('master.jenis.hapus', 'JenisPertanggungjawaban', $jenis->id, ['nama' => $jenis->nama]);

        return redirect()->route('master.index')->with('ok', $pesan);
    }

    public function storeDokumen(Request $request, JenisPertanggungjawaban $jenis)
    {
        $this->izin($request);

        $data = $request->validate([
            'set' => ['required', 'in:ppk,ppspm'],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        try {
            $tpl = $this->master->tambahDokumen($jenis, $data['set'], $data['nama'], $request->boolean('wajib', true));
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        AuditLogger::catat('master.dokumen.buat', 'TemplateChecklist', $tpl->id ?? null, null, [
            'jenis_id' => $jenis->id,
            'set' => $data['set'],
            'nama' => $data['nama'],
        ]);

        return back()->with('ok', 'Dokumen ditambahkan.');
    }

    public function destroyDokumen(Request $request, TemplateChecklist $template)
    {
        $this->izin($request);

        $pesan = $this->master->hapusDokumen($template);
        AuditLogger::catat('master.dokumen.hapus', 'TemplateChecklist', $template->id, [
            'jenis_id' => $template->jenis_id,
            'set' => $template->set_checklist,
        ]);

        return redirect()->route('master.show', $template->jenis_id)->with('ok', $pesan);
    }

    private function izin(Request $request): void
    {
        abort_unless(
            Peran::bolehKelolaMaster($request->user()->peran),
            403,
            'Hanya Staf PPK dan Bendahara yang dapat mengelola jenis dan dokumen.'
        );
    }
}
