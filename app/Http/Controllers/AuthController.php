<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const MAX_PERCOBAAN_LOGIN = 5;
    private const DETIK_LOCKOUT_LOGIN = 60;

    public function form()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $kunci = $this->kunciThrottle($request, $cred['email']);

        if (RateLimiter::tooManyAttempts($kunci, self::MAX_PERCOBAAN_LOGIN)) {
            $detik = RateLimiter::availableIn($kunci);
            Log::warning('Login diblokir sementara karena terlalu banyak percobaan gagal.', [
                'email' => $cred['email'],
                'ip' => $request->ip(),
                'retry_after' => $detik,
            ]);
            AuditLogger::catat('login.terkunci', 'User', null, null, ['email' => $cred['email'], 'retry_after' => $detik], null, $request);

            return back()
                ->withErrors(['email' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$detik} detik."])
                ->onlyInput('email');
        }

        // 'aktif' => true: akun nonaktif tidak bisa login
        if (Auth::attempt($cred + ['aktif' => true], $request->boolean('ingat'))) {
            RateLimiter::clear($kunci);
            $request->session()->regenerate();
            AuditLogger::catat('login.berhasil', 'User', Auth::id(), null, ['email' => $cred['email']], Auth::user(), $request);

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($kunci, self::DETIK_LOCKOUT_LOGIN);
        Log::warning('Percobaan login gagal.', [
            'email' => $cred['email'],
            'ip' => $request->ip(),
        ]);
        AuditLogger::catat('login.gagal', 'User', null, null, ['email' => $cred['email']], null, $request);

        return back()
            ->withErrors(['email' => 'Email atau password salah, atau akun nonaktif.'])
            ->onlyInput('email');
    }

    private function kunciThrottle(Request $request, string $email): string
    {
        return Str::transliterate(Str::lower(trim($email)).'|'.$request->ip());
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            AuditLogger::catat('logout', 'User', $user->id, null, null, $user, $request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
