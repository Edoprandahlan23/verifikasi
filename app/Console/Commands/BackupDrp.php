<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

/**
 * Backup terenkripsi (AES-256-CBC + HMAC-SHA256) untuk database dan storage/app/private.
 */
class BackupDrp extends Command
{
    protected $signature = 'drp:backup
        {--retensi=14 : Jumlah hari retensi arsip backup}
        {--tujuan= : Direktori tujuan backup (default: storage/app/backups)}
        {--kunci= : Kunci enkripsi opsional (default: DRP_BACKUP_KEY atau APP_KEY)}';

    protected $description = 'Membuat backup terenkripsi database & berkas privat dengan retensi berkala (DRP).';

    public function handle(): int
    {
        $tujuan = $this->option('tujuan') ?: storage_path('app/backups');
        $retensi = max(1, (int) $this->option('retensi'));
        $kunciMentah = (string) ($this->option('kunci') ?: env('DRP_BACKUP_KEY') ?: config('app.key'));

        if ($kunciMentah === '') {
            $this->error('Kunci enkripsi backup kosong. Pastikan APP_KEY atau DRP_BACKUP_KEY terisi.');

            return self::FAILURE;
        }

        File::ensureDirectoryExists($tujuan);

        $timestamp = now()->format('Ymd-His');
        $zipTemp = tempnam(sys_get_temp_dir(), 'drp').'.zip';
        $targetFile = rtrim($tujuan, '\\/').DIRECTORY_SEPARATOR."ifpas-backup-{$timestamp}.enc";

        try {
            $this->buatArsip($zipTemp);
            $this->enkripsiBerkas($zipTemp, $targetFile, $kunciMentah);
        } catch (\Throwable $e) {
            @unlink($zipTemp);
            @unlink($targetFile);
            Log::error('Backup DRP gagal.', ['error' => $e->getMessage()]);
            $this->error('Backup DRP gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        @unlink($zipTemp);

        $dihapus = $this->bersihkanRetensi($tujuan, $retensi);
        Log::info('Backup DRP selesai.', ['file' => $targetFile, 'dihapus_retensi' => $dihapus]);
        $this->info("Backup terenkripsi tersimpan: {$targetFile} (arsip kedaluwarsa dihapus: {$dihapus}).");

        return self::SUCCESS;
    }

    private function buatArsip(string $zipPath): void
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Tidak dapat membuat arsip ZIP sementara.');
        }

        $koneksi = config('database.default');
        $dbInfo = ['connection' => $koneksi, 'type' => config("database.connections.{$koneksi}.driver")];

        if ($dbInfo['type'] === 'sqlite') {
            $dbPath = (string) config("database.connections.{$koneksi}.database");
            if ($dbPath !== ':memory:' && is_file($dbPath)) {
                $zip->addFile($dbPath, 'database/database.sqlite');
                $dbInfo['sha256'] = hash_file('sha256', $dbPath);
            }
        } elseif (in_array($dbInfo['type'], ['mysql', 'mariadb'], true)) {
            $dumpTemp = $this->dumpMysql($koneksi);
            if ($dumpTemp !== null) {
                $zip->addFile($dumpTemp, 'database/database.sql');
                $dbInfo['sha256'] = hash_file('sha256', $dumpTemp);
            }
        }

        $privateDir = storage_path('app/private');
        if (is_dir($privateDir)) {
            $it = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($privateDir, RecursiveDirectoryIterator::SKIP_DOTS)
            );
            foreach ($it as $file) {
                if (! $file->isFile()) {
                    continue;
                }
                $rel = ltrim(str_replace($privateDir, '', $file->getPathname()), '\\/');
                $rel = str_replace('\\', '/', $rel);
                if (str_starts_with($rel, 'backups/')) {
                    continue;
                }
                $zip->addFile($file->getPathname(), 'storage_private/'.$rel);
            }
        }

        $manifest = [
            'app' => config('app.name'),
            'env' => config('app.env'),
            'created_at' => now()->toIso8601String(),
            'php_version' => PHP_VERSION,
            'database' => $dbInfo,
        ];
        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        if ($zip->close() !== true) {
            throw new RuntimeException('Gagal menutup arsip ZIP backup.');
        }

        if (isset($dumpTemp) && is_file($dumpTemp)) {
            @unlink($dumpTemp);
        }
    }

    private function dumpMysql(string $koneksi): ?string
    {
        $cfg = config("database.connections.{$koneksi}");
        $host = escapeshellarg((string) ($cfg['host'] ?? '127.0.0.1'));
        $port = escapeshellarg((string) ($cfg['port'] ?? '3306'));
        $user = escapeshellarg((string) ($cfg['username'] ?? 'root'));
        $db = escapeshellarg((string) ($cfg['database'] ?? ''));
        $pass = (string) ($cfg['password'] ?? '');

        $out = tempnam(sys_get_temp_dir(), 'sql').'.sql';
        $passArg = $pass !== '' ? ' -p'.escapeshellarg($pass) : '';
        $cmd = "mysqldump -h {$host} -P {$port} -u {$user}{$passArg} --single-transaction {$db} > ".escapeshellarg($out).' 2>&1';

        exec($cmd, $lines, $code);
        if ($code !== 0 || ! is_file($out) || filesize($out) === 0) {
            @unlink($out);
            throw new RuntimeException('mysqldump gagal dijalankan: '.implode("\n", $lines));
        }

        return $out;
    }

    private function enkripsiBerkas(string $sumber, string $tujuan, string $kunciMentah): void
    {
        $plain = file_get_contents($sumber);
        if ($plain === false) {
            throw new RuntimeException('Gagal membaca arsip sementara.');
        }

        $encKey = hash('sha256', 'enc:'.$kunciMentah, true);
        $macKey = hash('sha256', 'mac:'.$kunciMentah, true);
        $iv = random_bytes(16);

        $cipher = openssl_encrypt($plain, 'aes-256-cbc', $encKey, OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) {
            throw new RuntimeException('Enkripsi AES-256-CBC gagal.');
        }

        $hmac = hash_hmac('sha256', $iv.$cipher, $macKey, true);
        if (file_put_contents($tujuan, $hmac.$iv.$cipher) === false) {
            throw new RuntimeException('Gagal menulis berkas backup terenkripsi.');
        }
    }

    private function bersihkanRetensi(string $tujuan, int $retensiHari): int
    {
        $batas = now()->subDays($retensiHari)->getTimestamp();
        $dihapus = 0;

        foreach (glob(rtrim($tujuan, '\\/').DIRECTORY_SEPARATOR.'ifpas-backup-*.enc') ?: [] as $file) {
            if (is_file($file) && filemtime($file) < $batas && @unlink($file)) {
                $dihapus++;
            }
        }

        return $dihapus;
    }
}
