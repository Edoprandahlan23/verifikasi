<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Specimen tanda tangan milik akun yang sedang login.
 * Berkas disimpan di storage/app (tidak publik) dan hanya ditampilkan lewat rute ini.
 */
class ProfilController extends Controller
{
    public function ttd()
    {
        return view('profil.ttd', ['ada' => $this->berkasAda(auth()->user()->ttd_path)]);
    }

    public function simpanTtd(Request $request)
    {
        $request->validate([
            'ttd' => ['required', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
        ], [
            'ttd.required' => 'Pilih berkas gambar tanda tangan terlebih dahulu.',
            'ttd.mimes' => 'Berkas harus berupa gambar PNG atau JPG.',
            'ttd.max' => 'Ukuran gambar maksimal 2 MB.',
            'ttd.uploaded' => 'Gambar gagal diunggah. Pastikan ukurannya tidak lebih dari 2 MB.',
        ]);

        $file = $request->file('ttd');
        if (@getimagesize($file->getRealPath()) === false) {
            return back()->with('error', 'Berkas bukan gambar yang valid.');
        }

        $user = $request->user();
        $this->hapusBerkas($user->ttd_path);

        $ext = strtolower($file->getClientOriginalExtension()) === 'png' ? 'png' : 'jpg';
        $path = $file->storeAs('ttd', $user->id.'-'.time().'.'.$ext, 'local');

        User::whereKey($user->id)->update(['ttd_path' => $path]);

        return redirect()->route('profil.ttd')->with('ok', 'Specimen tanda tangan tersimpan.');
    }

    public function hapusTtd(Request $request)
    {
        $user = $request->user();
        $this->hapusBerkas($user->ttd_path);
        User::whereKey($user->id)->update(['ttd_path' => null]);

        return redirect()->route('profil.ttd')->with('ok', 'Specimen tanda tangan dihapus.');
    }

    public function lihatTtd()
    {
        $path = auth()->user()->ttd_path;
        abort_unless($this->berkasAda($path), 404);

        return response()->file(Storage::disk('local')->path($path));
    }

    private function berkasAda(?string $path): bool
    {
        return $path && Storage::disk('local')->exists($path);
    }

    private function hapusBerkas(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }
}
