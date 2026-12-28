<?php

use App\Http\Controllers\AdministrasiController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DokumenVerifikasiController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PaketController;
use App\Http\Controllers\PenyediaController;
use App\Http\Controllers\PenyelesaianController;
use App\Http\Controllers\RealisasiController;
use App\Http\Controllers\RevisiAnggaranController;
use App\Http\Controllers\RkaklController;
use App\Http\Controllers\ValidasiVoidController;
use App\Http\Controllers\PengajuanController;
use App\Http\Controllers\ProfilController;
use Illuminate\Support\Facades\Route;

Route::get('/verifikasi-dokumen/{kode}', [DokumenVerifikasiController::class, 'show'])->name('dokumen.verifikasi');
Route::post('/verifikasi-dokumen/{kode}/cek-hash', [DokumenVerifikasiController::class, 'cekHash'])
    ->middleware('throttle:20,1')
    ->name('dokumen.verifikasi.cek');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1');
});

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Pengajuan
    Route::get('/pengajuan', [PengajuanController::class, 'index'])->name('pengajuan.index');
    Route::get('/pengajuan/create', [PengajuanController::class, 'create'])->name('pengajuan.create');
    Route::post('/pengajuan', [PengajuanController::class, 'store'])->name('pengajuan.store');
    Route::get('/pengajuan/{pengajuan}', [PengajuanController::class, 'show'])->name('pengajuan.show');
    Route::post('/pengajuan/{pengajuan}/checklist', [PengajuanController::class, 'simpanChecklist'])->name('pengajuan.checklist');
    Route::post('/pengajuan/{pengajuan}/proses', [PengajuanController::class, 'proses'])->name('pengajuan.proses');
    Route::get('/pengajuan/{pengajuan}/bukti/{checklist}', [PengajuanController::class, 'lihatBukti'])->name('pengajuan.bukti');

    // Unduh Lembar Verifikasi
    Route::get('/pengajuan/{pengajuan}/unduh/xlsx', [ExportController::class, 'xlsx'])->name('pengajuan.unduh.xlsx');
    Route::get('/pengajuan/{pengajuan}/unduh/docx/{set}', [ExportController::class, 'docx'])->name('pengajuan.unduh.docx');

    // Specimen tanda tangan & ubah password milik sendiri
    Route::get('/profil/tanda-tangan', [ProfilController::class, 'ttd'])->name('profil.ttd');
    Route::post('/profil/tanda-tangan', [ProfilController::class, 'simpanTtd'])->name('profil.ttd.simpan');
    Route::delete('/profil/tanda-tangan', [ProfilController::class, 'hapusTtd'])->name('profil.ttd.hapus');
    Route::get('/profil/tanda-tangan/gambar', [ProfilController::class, 'lihatTtd'])->name('profil.ttd.gambar');
    Route::get('/profil/password', [ProfilController::class, 'password'])->name('profil.password');
    Route::post('/profil/password', [ProfilController::class, 'ubahPassword'])->name('profil.password.ubah');

    // Manajemen RKAKL (Bagian Anggaran dan Staf PPK)
    Route::get('/rkakl', [RkaklController::class, 'index'])->name('rkakl.index');
    Route::post('/rkakl', [RkaklController::class, 'store'])->name('rkakl.store');
    Route::get('/rkakl/{roKro}', [RkaklController::class, 'show'])->name('rkakl.show');
    Route::put('/rkakl/{roKro}', [RkaklController::class, 'update'])->name('rkakl.update');
    Route::delete('/rkakl/{roKro}', [RkaklController::class, 'destroy'])->name('rkakl.destroy');
    Route::post('/rkakl/{roKro}/void', [RkaklController::class, 'void'])->name('rkakl.void');
    Route::post('/rkakl/{roKro}/detil', [RkaklController::class, 'storeDetil'])->name('rkakl.detil.store');
    Route::put('/rkakl/{roKro}/detil/{detil}', [RkaklController::class, 'updateDetil'])->name('rkakl.detil.update');
    Route::delete('/rkakl/{roKro}/detil/{detil}', [RkaklController::class, 'destroyDetil'])->name('rkakl.detil.destroy');

    // Kelola Akun & Log Audit (Admin)
    Route::get('/akun', [AkunController::class, 'index'])->name('akun.index');
    Route::get('/akun/baru', [AkunController::class, 'create'])->name('akun.create');
    Route::post('/akun', [AkunController::class, 'store'])->name('akun.store');
    Route::get('/akun/{akun}/ubah', [AkunController::class, 'edit'])->name('akun.edit');
    Route::put('/akun/{akun}', [AkunController::class, 'update'])->name('akun.update');
    Route::post('/akun/{akun}/aktif', [AkunController::class, 'toggleAktif'])->name('akun.aktif');
    Route::post('/akun/{akun}/ttd', [AkunController::class, 'simpanTtd'])->name('akun.ttd.simpan');
    Route::delete('/akun/{akun}/ttd', [AkunController::class, 'hapusTtd'])->name('akun.ttd.hapus');
    Route::get('/akun/{akun}/ttd', [AkunController::class, 'lihatTtd'])->name('akun.ttd.gambar');
    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');

    // Revisi Anggaran (Bagian Anggaran)
    Route::get('/revisi', [RevisiAnggaranController::class, 'index'])->name('revisi.index');
    Route::get('/revisi/baru', [RevisiAnggaranController::class, 'create'])->name('revisi.create');
    Route::post('/revisi', [RevisiAnggaranController::class, 'store'])->name('revisi.store');
    Route::post('/revisi/akun-baru', [RevisiAnggaranController::class, 'storeAkunBaru'])->name('revisi.akun-baru');
    Route::post('/revisi/hapus-akun', [RevisiAnggaranController::class, 'hapusAkun'])->name('revisi.hapus-akun');
    Route::get('/revisi/{revisi}', [RevisiAnggaranController::class, 'show'])->name('revisi.show');

    // Menu Void Akun/MAK (Bagian Anggaran) & Validasi Void (PPK)
    Route::get('/void-akun', [ValidasiVoidController::class, 'indexAnggaran'])->name('void-akun.index');
    Route::post('/void-akun/{roKro}/proses', [ValidasiVoidController::class, 'prosesAnggaran'])->name('void-akun.proses');
    Route::get('/validasi-void', [ValidasiVoidController::class, 'index'])->name('void.index');
    Route::post('/validasi-void/{roKro}', [ValidasiVoidController::class, 'proses'])->name('void.proses');

    // Paket Pengadaan (Staf PPK), Realisasi (Staf PPK), Pembayaran (Bendahara)
    Route::get('/paket', [PaketController::class, 'index'])->name('paket.index');
    Route::get('/paket/baru', [PaketController::class, 'create'])->name('paket.create');
    Route::post('/paket', [PaketController::class, 'store'])->name('paket.store');
    Route::get('/paket/{paket}/ubah', [PaketController::class, 'edit'])->name('paket.edit');
    Route::get('/paket/{paket}/pdf', [PaketController::class, 'pdf'])->name('paket.pdf');
    Route::put('/paket/{paket}', [PaketController::class, 'update'])->name('paket.update');
    Route::delete('/paket/{paket}', [PaketController::class, 'destroy'])->name('paket.destroy');
    Route::get('/realisasi', [RealisasiController::class, 'index'])->name('realisasi.index');
    Route::get('/realisasi/nomor-otomatis', [RealisasiController::class, 'nomorOtomatis'])->name('realisasi.nomor');
    Route::post('/realisasi', [RealisasiController::class, 'store'])->name('realisasi.store');
    Route::put('/realisasi/{realisasi}', [RealisasiController::class, 'update'])->name('realisasi.update');
    Route::delete('/realisasi/{realisasi}', [RealisasiController::class, 'destroy'])->name('realisasi.destroy');
    Route::get('/realisasi/{realisasi}/nota', [RealisasiController::class, 'notaPdf'])->name('realisasi.nota');
    Route::get('/realisasi/pengajuan/{pengajuan}/nota', [RealisasiController::class, 'notaPdfPengajuan'])->name('realisasi.nota_pengajuan');
    Route::get('/pembayaran', [PaketController::class, 'pembayaran'])->name('pembayaran.index');

    // Master Penyedia (CRUD Staff PPK; lihat untuk PPK, Bendahara, PPSPM, Admin)
    Route::resource('penyedia', PenyediaController::class)->parameters(['penyedia' => 'penyedia'])->except(['show']);

    // Kelola jenis dan dokumen (Staf PPK dan Bendahara)
    Route::get('/master', [MasterController::class, 'index'])->name('master.index');
    Route::post('/master/jenis', [MasterController::class, 'storeJenis'])->name('master.jenis.store');
    Route::get('/master/jenis/{jenis}', [MasterController::class, 'show'])->name('master.show');
    Route::delete('/master/jenis/{jenis}', [MasterController::class, 'destroyJenis'])->name('master.jenis.destroy');
    Route::post('/master/jenis/{jenis}/dokumen', [MasterController::class, 'storeDokumen'])->name('master.dokumen.store');
    Route::delete('/master/dokumen/{template}', [MasterController::class, 'destroyDokumen'])->name('master.dokumen.destroy');

    // Fase 5: Penyelesaian & Administrasi (Cetak Dokumen)
    Route::get('/penyelesaian', [PenyelesaianController::class, 'index'])->name('penyelesaian.index');
    Route::post('/penyelesaian/{pengajuan}', [PenyelesaianController::class, 'simpan'])->name('penyelesaian.simpan');
    Route::post('/penyelesaian/{pengajuan}/finalisasi', [PenyelesaianController::class, 'finalisasi'])->name('penyelesaian.finalisasi');
    Route::get('/penyelesaian/{pengajuan}/riwayat', [PenyelesaianController::class, 'riwayat'])->name('penyelesaian.riwayat');

    Route::get('/administrasi', [AdministrasiController::class, 'index'])->name('administrasi.index');
    Route::post('/administrasi/tambah-bast', [AdministrasiController::class, 'tambahBast'])->name('administrasi.tambah-bast');
    Route::post('/administrasi/{pengajuan}/cetak', [AdministrasiController::class, 'cetak'])->name('administrasi.cetak');
});
