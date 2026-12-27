<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Field administrasi (nomor & tanggal) dipindah dari paket ke transaksi (pengajuan)
     * karena SPP/SPM/SP2D adalah dokumen per transaksi/pembayaran, bukan per paket.
     * Nilai lama pada paket disalin ke transaksi terkait sebagai data awal.
     */
    private const KOLOM = [
        'nomor_kontrak',
        'tanggal_kontrak',
        'nomor_bast',
        'tanggal_bast',
        'nomor_spp',
        'tanggal_spp',
        'nomor_spm',
        'tanggal_spm',
        'nomor_sp2d',
        'tanggal_sp2d',
    ];

    public function up(): void
    {
        Schema::table('pengajuan', function (Blueprint $table) {
            $table->string('nomor_kontrak', 100)->nullable();
            $table->date('tanggal_kontrak')->nullable();
            $table->string('nomor_bast', 100)->nullable();
            $table->date('tanggal_bast')->nullable();
            $table->string('nomor_spp', 100)->nullable();
            $table->date('tanggal_spp')->nullable();
            $table->string('nomor_spm', 100)->nullable();
            $table->date('tanggal_spm')->nullable();
            $table->string('nomor_sp2d', 100)->nullable();
            $table->date('tanggal_sp2d')->nullable();
            $table->unsignedBigInteger('penyelesaian_diperbarui_oleh')->nullable();
            $table->timestamp('penyelesaian_diperbarui_pada')->nullable();
        });

        // Salin data administrasi lama hanya untuk paket yang memiliki tepat satu pengajuan.
        // Paket dengan beberapa pengajuan tidak dapat ditentukan transaksi pemiliknya, jadi dilewati
        // agar nomor/tanggal lama tidak menimpa beberapa transaksi sekaligus.
        DB::table('pengajuan')
            ->whereNotNull('paket_id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $p) {
                    $paket = DB::table('paket_pengadaan')->where('id', $p->paket_id)->first();
                    if (! $paket) {
                        continue;
                    }

                    $jumlahPengajuan = DB::table('pengajuan')->where('paket_id', $paket->id)->count();
                    if ($jumlahPengajuan !== 1) {
                        continue;
                    }

                    $isi = [];
                    foreach (self::KOLOM as $kolom) {
                        if (($paket->{$kolom} ?? null) !== null) {
                            $isi[$kolom] = $paket->{$kolom};
                        }
                    }

                    if ($isi !== []) {
                        DB::table('pengajuan')->where('id', $p->id)->update($isi);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('pengajuan', function (Blueprint $table) {
            $table->dropColumn([
                'nomor_kontrak',
                'tanggal_kontrak',
                'nomor_bast',
                'tanggal_bast',
                'nomor_spp',
                'tanggal_spp',
                'nomor_spm',
                'tanggal_spm',
                'nomor_sp2d',
                'tanggal_sp2d',
                'penyelesaian_diperbarui_oleh',
                'penyelesaian_diperbarui_pada',
            ]);
        });
    }
};
