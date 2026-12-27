<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RuntimeException;
use ZipArchive;

/**
 * Memulihkan arsip backup terenkripsi (.enc) yang dibuat oleh drp:backup.
 */
class RestoreDrp extends Command
{
    protected $signature = 'drp:restore
        {file : Path berkas backup .enc}
        {--kunci= : Kunci enkripsi (default: DRP_BACKUP_KEY atau APP_KEY)}
        {--target-private= : Override direktori tujuan storage/app/private}
        {--target-sqlite= : Override path file SQLite tujuan}
        {--force : Lewati konfirmasi interaktif}';

    protected $description = 'Mendekripsi dan memulihkan backup DRP (database & berkas privat).';

    public function handle(): int
    {
        $file = (string) $this->argument('file');
        if (! is_file($file)) {
            $this->error("Berkas backup tidak ditemukan: {$file}");

            return self::FAILURE;
        }

        $kunciMentah = (string) ($this->option('kunci') ?: env('DRP_BACKUP_KEY') ?: config('app.key'));
        if ($kunciMentah === '') {
            $this->error('Kunci dekripsi kosong.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Pemulihan akan menimpa data saat ini. Lanjutkan?')) {
            return self::INVALID;
        }

        $zipTemp = tempnam(sys_get_temp_dir(), 'rst').'.zip';

        try {
            $this->dekripsiBerkas($file, $zipTemp, $kunciMentah);
            $this->pulihkanArsip($zipTemp);
        } catch (\Throwable $e) {
            @unlink($zipTemp);
            $this->error('Restore DRP gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        @unlink($zipTemp);
        $this->info('Pemulihan DRP selesai.');

        return self::SUCCESS;
    }

    private function dekripsiBerkas(string $sumber, string $tujuanZip, string $kunciMentah): void
    {
        $raw = file_get_contents($sumber);
        if ($raw === false || strlen($raw) <= 48) {
            throw new RuntimeException('Berkas backup rusak atau terlalu pendek.');
        }

        $hmac = substr($raw, 0, 32);
        $iv = substr($raw, 32, 16);
        $cipher = substr($raw, 48);

        $encKey = hash('sha256', 'enc:'.$kunciMentah, true);
        $macKey = hash('sha256', 'mac:'.$kunciMentah, true);

        $expectedHmac = hash_hmac('sha256', $iv.$cipher, $macKey, true);
        if (! hash_equals($expectedHmac, $hmac)) {
            throw new RuntimeException('Verifikasi integritas HMAC gagal (kunci salah atau berkas dimodifikasi).');
        }

        $plain = openssl_decrypt($cipher, 'aes-256-cbc', $encKey, OPENSSL_RAW_DATA, $iv);
        if ($plain === false) {
            throw new RuntimeException('Dekripsi AES-256-CBC gagal.');
        }

        if (file_put_contents($tujuanZip, $plain) === false) {
            throw new RuntimeException('Gagal menulis arsip ZIP sementara.');
        }
    }

    private function pulihkanArsip(string $zipPath): void
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Arsip ZIP hasil dekripsi tidak valid.');
        }

        $privateDest = $this->option('target-private') ?: storage_path('app/private');
        File::ensureDirectoryExists($privateDest);

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false || str_contains($name, '..')) {
                continue;
            }

            if ($name === 'database/database.sqlite') {
                $sqliteTarget = $this->option('target-sqlite') ?: (string) config('database.connections.sqlite.database');
                if ($sqliteTarget !== '' && $sqliteTarget !== ':memory:') {
                    File::ensureDirectoryExists(dirname($sqliteTarget));
                    file_put_contents($sqliteTarget, $zip->getFromIndex($i));
                }
            } elseif (str_starts_with($name, 'storage_private/') && ! str_ends_with($name, '/')) {
                $rel = substr($name, strlen('storage_private/'));
                $dest = rtrim($privateDest, '\\/').DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);
                File::ensureDirectoryExists(dirname($dest));
                file_put_contents($dest, $zip->getFromIndex($i));
            }
        }

        $zip->close();
    }
}
