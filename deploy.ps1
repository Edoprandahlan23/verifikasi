<#
.SYNOPSIS
    Automasi deploy aplikasi Laravel IFPAS ke Hostinger (hPanel via SSH/SCP, tanpa Git).
    Hanya bekerja di dalam folder ~/domains/ifpas.batamen.com/ agar tidak menyentuh folder lain.

.EXAMPLE
    .\deploy.ps1 -Check        # Cek koneksi SSH, versi PHP, Composer, & folder ifpas.batamen.com
    .\deploy.ps1               # Deploy update kode + composer install + migrate + optimize
    .\deploy.ps1 -Seed         # Deploy + jalankan DatabaseSeeder (untuk deploy pertama kali)
#>

param(
    [switch]$Check,
    [switch]$Seed
)

$ErrorActionPreference = "Stop"

# ==============================================================================
# KONFIGURASI SERVER HOSTINGER
# ==============================================================================
$SshUser         = "u268197941"
$SshHost         = "72.61.212.19"
$SshPort         = 65002
$Domain          = "ifpas.batamen.com"
$DbName          = "u268197941_ifpas"
$RemoteBaseDir   = "~/domains/$Domain"
$RemoteTarget    = "$SshUser@$SshHost"

# ==============================================================================
# DAFTAR FILE / FOLDER YANG TIDAK PERLU DI-UPLOAD
# ==============================================================================
$ExcludeList = @(
    ".git"
    ".claude"
    ".ai"
    ".vscode"
    ".idea"
    ".env"
    ".env.*"
    ".mcp.json"
    ".npmrc"
    ".editorconfig"
    ".gitattributes"
    ".gitignore"
    "node_modules"
    "vendor"
    "tests"
    "storage"
    "database/*.sqlite*"
    "*.log"
    "deploy.ps1"
    "phpunit.xml"
    "boost.json"
    "AGENTS.md"
    "CLAUDE.md"
    "README.md"
    "PANDUAN.md"
    "DESIGN.md"
    "DESIGN_UI.md"
    "CATATAN-DISKUSI.md"
    "IMPLEMENTATION_PLAN.md"
    "SYSTEM_DEVELOPMENT.md"
    "spec.md"
    "package.json"
    "package-lock.json"
    "vite.config.js"
)

# ==============================================================================
# 1. MODE CEK SERVER (-Check)
# ==============================================================================
if ($Check) {
    Write-Host ">> Mengecek koneksi SSH, PHP >= 8.3, Composer, dan folder $RemoteBaseDir..." -ForegroundColor Cyan

    $checkScript = @'
set -e
DOMAIN="$1"
BASE_DIR="$HOME/domains/$DOMAIN"

echo "=== INFO SERVER ==="
whoami
echo "Target folder: $BASE_DIR"
echo ""
echo "=== PHP CLI ==="
php -v || true
for p in /opt/alt/php83/usr/bin/php /opt/alt/php84/usr/bin/php /opt/alt/php85/usr/bin/php; do
    if [ -x "$p" ]; then
        echo "Ditemukan: $p -> $($p -v | head -n 1)"
    fi
done
echo ""
echo "=== COMPOSER ==="
command -v composer || echo "Composer belum ditemukan di PATH"
echo ""
echo "=== EKSTENSI PHP (DomPDF) & BACKUP ==="
CHECK_PHP="$(command -v php || true)"
if [ -z "$CHECK_PHP" ] || ! "$CHECK_PHP" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' 2>/dev/null; then
    for p in /opt/alt/php83/usr/bin/php /opt/alt/php84/usr/bin/php /opt/alt/php85/usr/bin/php; do
        if [ -x "$p" ]; then CHECK_PHP="$p"; break; fi
    done
fi
if [ -n "$CHECK_PHP" ]; then
    "$CHECK_PHP" -r 'foreach (["gd","dom","mbstring","xml","fileinfo"] as $ext) { echo $ext . ": " . (extension_loaded($ext) ? "OK" : "KURANG") . PHP_EOL; }'
fi
command -v mysqldump >/dev/null 2>&1 && echo "mysqldump: OK" || echo "mysqldump: TIDAK DITEMUKAN"
echo ""
echo "=== ISI FOLDER $BASE_DIR ==="
if [ -d "$BASE_DIR" ]; then
    ls -la "$BASE_DIR"
else
    echo "ERROR: Folder $BASE_DIR tidak ditemukan!"
    exit 1
fi
'@
    $checkLf = $checkScript -replace "`r`n", "`n"
    $tmpCheck = Join-Path $env:TEMP "ifpas-check.sh"
    [System.IO.File]::WriteAllText($tmpCheck, $checkLf, [System.Text.UTF8Encoding]::new($false))

    scp -P $SshPort $tmpCheck "${RemoteTarget}:${RemoteBaseDir}/ifpas-check.sh"
    ssh -p $SshPort $RemoteTarget "bash ~/domains/$Domain/ifpas-check.sh '$Domain'; rm -f ~/domains/$Domain/ifpas-check.sh"
    Remove-Item $tmpCheck -Force -ErrorAction SilentlyContinue
    exit 0
}

# ==============================================================================
# 2. PACKING PROYEK DI LOKAL
# ==============================================================================
$ProjectRoot = $PSScriptRoot
$ArchiveName = "ifpas-deploy.tar.gz"
$ArchivePath = Join-Path $env:TEMP $ArchiveName
$RemoteSh    = Join-Path $env:TEMP "ifpas-remote-deploy.sh"
$SshOpts     = @("-o", "ConnectTimeout=25", "-o", "ServerAliveInterval=15", "-o", "ServerAliveCountMax=4")

Write-Host ">> [1/4] Mengarsipkan proyek dari $ProjectRoot..." -ForegroundColor Cyan

$TarArgs = @("-czf", $ArchivePath)
foreach ($item in $ExcludeList) {
    $TarArgs += "--exclude=$item"
}
$TarArgs += "."

Push-Location $ProjectRoot
try {
    & tar.exe @TarArgs
    if ($LASTEXITCODE -ne 0) {
        throw "Gagal membuat arsip tar.gz"
    }
}
finally {
    Pop-Location
}

$SizeMb = [math]::Round((Get-Item $ArchivePath).Length / 1MB, 2)
Write-Host "   Arsip siap: $ArchiveName ($SizeMb MB)" -ForegroundColor Green

# ==============================================================================
# 3. SIAPKAN SKRIP REMOTE DEPLOY (LF LINE ENDINGS)
# ==============================================================================
$SeedFlag = if ($Seed) { "1" } else { "0" }

$remoteScript = @'
#!/usr/bin/env bash
set -euo pipefail

DOMAIN="$1"
DB_NAME="$2"
SEED_FLAG="$3"

BASE_DIR="$HOME/domains/$DOMAIN"
if [ ! -d "$BASE_DIR" ]; then
    echo "ERROR: Folder target $BASE_DIR tidak ditemukan! Deploy dibatalkan agar tidak menyentuh folder lain."
    exit 1
fi

APP_DIR="$BASE_DIR/app"
PUBLIC_HTML="$BASE_DIR/public_html"
ARCHIVE="$BASE_DIR/ifpas-deploy.tar.gz"

echo ">> Base Dir   : $BASE_DIR"
echo ">> App Dir    : $APP_DIR"
echo ">> Public HTML: $PUBLIC_HTML"

# Cari PHP >= 8.3
PHP_BIN="$(command -v php || true)"
if [ -z "$PHP_BIN" ] || ! "$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' 2>/dev/null; then
    for p in /opt/alt/php83/usr/bin/php /opt/alt/php84/usr/bin/php /opt/alt/php85/usr/bin/php /usr/local/bin/php83; do
        if [ -x "$p" ]; then
            PHP_BIN="$p"
            break
        fi
    done
fi

if [ -z "$PHP_BIN" ] || ! "$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' 2>/dev/null; then
    echo "ERROR: PHP >= 8.3 tidak ditemukan di server!"
    exit 1
fi
echo ">> PHP Binary : $PHP_BIN ($($PHP_BIN -r 'echo PHP_VERSION;'))"

# Cari Composer
COMPOSER_BIN="$(command -v composer || true)"
if [ -z "$COMPOSER_BIN" ]; then
    for c in /usr/local/bin/composer "$HOME/bin/composer" "$HOME/composer.phar"; do
        if [ -f "$c" ]; then
            COMPOSER_BIN="$c"
            break
        fi
    done
fi
if [ -z "$COMPOSER_BIN" ]; then
    echo "ERROR: Composer tidak ditemukan di server!"
    exit 1
fi

# Buat struktur direktori permanen (storage & bootstrap/cache tidak tertimpa)
mkdir -p "$APP_DIR" "$BASE_DIR/backups"
mkdir -p "$APP_DIR/storage/app/private" "$APP_DIR/storage/app/public"
mkdir -p "$APP_DIR/storage/framework/cache/data" "$APP_DIR/storage/framework/sessions" "$APP_DIR/storage/framework/views"
mkdir -p "$APP_DIR/storage/logs" "$APP_DIR/bootstrap/cache"

# Aktifkan mode maintenance sementara jika aplikasi sudah terpasang sebelumnya
MAINTENANCE_ON=0
cleanup() {
    if [ "$MAINTENANCE_ON" = "1" ] && [ -f "$APP_DIR/artisan" ]; then
        "$PHP_BIN" "$APP_DIR/artisan" up >/dev/null 2>&1 || true
        echo ">> Mode maintenance dimatikan."
    fi
}
trap cleanup EXIT

if [ -f "$APP_DIR/artisan" ] && [ -f "$APP_DIR/vendor/autoload.php" ] && [ -f "$APP_DIR/.env" ]; then
    echo ">> Mengaktifkan mode maintenance..."
    "$PHP_BIN" "$APP_DIR/artisan" down --retry=60 || true
    MAINTENANCE_ON=1
fi

# Ekstrak kode aplikasi
echo ">> Mengekstrak kode aplikasi..."
tar -xzf "$ARCHIVE" -C "$APP_DIR"
rm -f "$ARCHIVE"

cd "$APP_DIR"

# Cek .env
if [ ! -f ".env" ]; then
    cat > .env <<EOF
APP_NAME=IFPAS
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://$DOMAIN

APP_LOCALE=id
APP_FALLBACK_LOCALE=id

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=$DB_NAME
DB_USERNAME=$DB_NAME
DB_PASSWORD=ISI_PASSWORD_DB_ANDA

SESSION_DRIVER=database
SESSION_LIFETIME=120
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
CACHE_STORE=database

VERIFIKASI_DIVISI="Balai Harta Peninggalan Medan"
VERIFIKASI_BIDANG="Sub Bagian Umum"
EOF
    echo ""
    echo "=================================================================="
    echo "PERHATIAN: File .env baru saja dibuat di $APP_DIR/.env"
    echo "Silakan isi DB_USERNAME dan DB_PASSWORD yang sesuai dari hPanel,"
    echo "lalu jalankan ulang .\deploy.ps1 untuk menjalankan migrasi database."
    echo "=================================================================="
fi

# Install dependencies Composer (production)
echo ">> Menjalankan composer install..."
"$PHP_BIN" "$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction

# Pastikan APP_KEY terisi setelah vendor/ tersedia
if grep -q "^APP_KEY=$" .env || ! grep -q "^APP_KEY=" .env; then
    echo ">> Membuat APP_KEY..."
    "$PHP_BIN" artisan key:generate --force
fi

# Link public_html -> app/public
if [ -L "$PUBLIC_HTML" ]; then
    ln -sfn "$APP_DIR/public" "$PUBLIC_HTML"
elif [ -d "$PUBLIC_HTML" ]; then
    BACKUP_DIR="${PUBLIC_HTML}_backup_$(date +%Y%m%d%H%M%S)"
    mv "$PUBLIC_HTML" "$BACKUP_DIR"
    ln -s "$APP_DIR/public" "$PUBLIC_HTML"
    echo ">> public_html lama dipindah ke $BACKUP_DIR dan di-link ke $APP_DIR/public"
else
    ln -s "$APP_DIR/public" "$PUBLIC_HTML"
fi

# Permission storage
chmod -R 775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"

# Jika DB_PASSWORD masih placeholder, lewati migrate dulu
if grep -q "ISI_PASSWORD_DB_ANDA" .env; then
    echo ">> Lewati migrate & optimize karena DB_PASSWORD di .env belum diisi."
    exit 0
fi

# Bersihkan cache lama sebelum migrasi agar tidak merujuk kode/config lama
echo ">> Membersihkan cache Laravel..."
"$PHP_BIN" artisan optimize:clear

# Backup database MySQL otomatis sebelum migrasi (jika mysqldump tersedia)
if command -v mysqldump >/dev/null 2>&1; then
    BACKUP_FILE="$BASE_DIR/backups/db-$(date +%Y%m%d-%H%M%S).sql.gz"
    echo ">> Mem-backup database ke $BACKUP_FILE..."
    MY_CNF="$BASE_DIR/backups/.tmp-my.cnf"
    set +e
    "$PHP_BIN" -r '
        $env = [];
        foreach (file(".env", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === "" || str_starts_with($line, "#") || !str_contains($line, "=")) continue;
            [$k, $v] = explode("=", $line, 2);
            $env[trim($k)] = trim($v, " \t\"'\''");
        }
        if (($env["DB_CONNECTION"] ?? "") !== "mysql") exit(2);
        $host = $env["DB_HOST"] ?? "127.0.0.1";
        $port = $env["DB_PORT"] ?? "3306";
        $user = $env["DB_USERNAME"] ?? "";
        $pass = $env["DB_PASSWORD"] ?? "";
        $db   = $env["DB_DATABASE"] ?? "";
        $cnf  = "[client]\nhost=$host\nport=$port\nuser=$user\npassword=$pass\n";
        file_put_contents($argv[1], $cnf);
        echo $db;
    ' "$MY_CNF" > "$BASE_DIR/backups/.tmp-dbname"
    PARSE_EXIT=$?
    set -e
    if [ "$PARSE_EXIT" = "2" ]; then
        rm -f "$MY_CNF" "$BASE_DIR/backups/.tmp-dbname"
        echo "   (DB_CONNECTION bukan mysql, backup mysqldump dilewati.)"
    elif [ "$PARSE_EXIT" != "0" ] || [ ! -f "$MY_CNF" ]; then
        rm -f "$MY_CNF" "$BASE_DIR/backups/.tmp-dbname"
        echo "ERROR: Gagal membaca konfigurasi database dari .env! Migrasi dibatalkan."
        exit 1
    else
        chmod 600 "$MY_CNF"
        TARGET_DB="$(cat "$BASE_DIR/backups/.tmp-dbname")"
        rm -f "$BASE_DIR/backups/.tmp-dbname"
        set +e
        mysqldump --defaults-extra-file="$MY_CNF" --single-transaction --quick "$TARGET_DB" | gzip > "$BACKUP_FILE"
        BACKUP_EXIT=$?
        set -e
        rm -f "$MY_CNF"
        if [ "$BACKUP_EXIT" != "0" ]; then
            rm -f "$BACKUP_FILE"
            echo "ERROR: Backup database gagal (exit $BACKUP_EXIT)! Migrasi dibatalkan."
            exit 1
        fi
        echo "   Backup database berhasil ($(du -h "$BACKUP_FILE" | cut -f1))."
    fi
else
    echo "PERINGATAN: mysqldump tidak ditemukan, backup otomatis dilewati."
fi

# Migrasi & Seeder
echo ">> Menjalankan migrasi database..."
"$PHP_BIN" artisan migrate --force

if [ "$SEED_FLAG" = "1" ]; then
    echo ">> Menjalankan DatabaseSeeder..."
    "$PHP_BIN" artisan db:seed --force
fi

# Rebuild cache konfigurasi, route, dan view
echo ">> Mengoptimalkan cache Laravel..."
"$PHP_BIN" artisan optimize

echo ">> DEPLOY SELESAI! Website: https://$DOMAIN"
'@

$remoteScriptLf = $remoteScript -replace "`r`n", "`n"
[System.IO.File]::WriteAllText($RemoteSh, $remoteScriptLf, [System.Text.UTF8Encoding]::new($false))

# ==============================================================================
# 4. UPLOAD & EKSEKUSI DI HOSTINGER
# ==============================================================================
try {
    Write-Host ">> [2/4] Mengunggah arsip & skrip dalam 1 koneksi ke ${RemoteTarget}:${RemoteBaseDir} (port $SshPort)..." -ForegroundColor Cyan
    $uploaded = $false
    for ($attempt = 1; $attempt -le 2; $attempt++) {
        & scp @SshOpts -P $SshPort $ArchivePath $RemoteSh "${RemoteTarget}:${RemoteBaseDir}/"
        if ($LASTEXITCODE -eq 0) { $uploaded = $true; break }
        if ($attempt -lt 2) {
            Write-Host "   Koneksi terputus, mencoba ulang dalam 5 detik..." -ForegroundColor Yellow
            Start-Sleep -Seconds 5
        }
    }
    if (-not $uploaded) { throw "Gagal upload arsip & skrip via SCP" }

    Start-Sleep -Seconds 2
    Write-Host ">> [3/4] Menjalankan proses deploy di server Hostinger..." -ForegroundColor Cyan
    & ssh @SshOpts -p $SshPort $RemoteTarget "bash ~/domains/$Domain/ifpas-remote-deploy.sh '$Domain' '$DbName' '$SeedFlag'; EXIT_CODE=`$?; rm -f ~/domains/$Domain/ifpas-remote-deploy.sh; exit `$EXIT_CODE"
    if ($LASTEXITCODE -ne 0) { throw "Proses deploy di server gagal (exit code $LASTEXITCODE)" }

    Write-Host ">> [4/4] Selesai!" -ForegroundColor Green
}
finally {
    Remove-Item $ArchivePath -Force -ErrorAction SilentlyContinue
    Remove-Item $RemoteSh -Force -ErrorAction SilentlyContinue
}
