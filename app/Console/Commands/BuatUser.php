<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BuatUser extends Command
{
    protected $signature = 'user:buat {nama} {email} {peran : anggaran|staf_ppk|ppk|bendahara|ppspm|admin} {--password=}';

    protected $description = 'Buat akun pengguna baru dengan peran tertentu';

    public function handle(): int
    {
        $peran = $this->argument('peran');
        $email = $this->argument('email');

        if (! in_array($peran, \App\Support\Peran::SEMUA, true)) {
            $this->error('Peran harus salah satu: '.implode(', ', \App\Support\Peran::SEMUA));
            return self::FAILURE;
        }
        if (User::where('email', $email)->exists()) {
            $this->error("Email {$email} sudah terdaftar.");
            return self::FAILURE;
        }

        $password = $this->option('password') ?: Str::random(10);

        $u = new User();
        $u->forceFill([
            'name' => $this->argument('nama'),
            'email' => $email,
            'password' => Hash::make($password),
            'peran' => $peran,
            'aktif' => true,
        ])->save();

        $this->info("Akun dibuat: {$email} ({$peran})");
        $this->line("Password: {$password}");

        return self::SUCCESS;
    }
}
