<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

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
        abort_unless($request->user()->peran === 'admin', 403, 'Pengelolaan specimen tanda tangan dipusatkan pada Admin.');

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
        $path = 'ttd/'.$user->id.'-'.time().'.'.$ext;
        $kontenBersih = $this->bersihkanGambar($file->getRealPath(), $ext);

        if ($kontenBersih !== null) {
            Storage::disk('local')->put($path, $kontenBersih);
        } else {
            $path = $file->storeAs('ttd', $user->id.'-'.time().'.'.$ext, 'local');
        }

        $user->forceFill(['ttd_path' => $path])->save();
        AuditLogger::catat('profil.ttd.simpan', 'User', $user->id);

        return redirect()->route('profil.ttd')->with('ok', 'Specimen tanda tangan tersimpan.');
    }

    public function hapusTtd(Request $request)
    {
        abort_unless($request->user()->peran === 'admin', 403, 'Pengelolaan specimen tanda tangan dipusatkan pada Admin.');

        $user = $request->user();
        $this->hapusBerkas($user->ttd_path);
        $user->forceFill(['ttd_path' => null])->save();
        AuditLogger::catat('profil.ttd.hapus', 'User', $user->id);

        return redirect()->route('profil.ttd')->with('ok', 'Specimen tanda tangan dihapus.');
    }

    public function lihatTtd()
    {
        $path = auth()->user()->ttd_path;
        abort_unless($this->berkasAda($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function password()
    {
        return view('profil.password');
    }

    public function ubahPassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults(), 'different:current_password'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ]);

        $user = $request->user();
        $user->password = $data['password'];
        $user->save();

        AuditLogger::catat('profil.ubah_password', 'User', $user->id);

        $request->session()->regenerate();

        return redirect()->route('profil.password')->with('ok', 'Password berhasil diperbarui.');
    }

    private function bersihkanGambar(string $realPath, string $ext): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $info = @getimagesize($realPath);
        if ($info === false) {
            return null;
        }

        $src = match ($info[2] ?? null) {
            IMAGETYPE_PNG => @imagecreatefrompng($realPath),
            IMAGETYPE_JPEG => @imagecreatefromjpeg($realPath),
            default => null,
        };

        if (! $src) {
            return null;
        }

        ob_start();
        if ($ext === 'png') {
            imagesavealpha($src, true);
            imagepng($src, null, 6);
        } else {
            imagejpeg($src, null, 90);
        }
        $data = ob_get_clean();
        imagedestroy($src);

        return is_string($data) && $data !== '' ? $data : null;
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
