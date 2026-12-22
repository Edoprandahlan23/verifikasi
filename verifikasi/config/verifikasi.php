<?php

/**
 * Isi tetap pada Lembar Verifikasi (Word/Excel).
 * Ubah di sini atau lewat .env (VERIFIKASI_DIVISI, VERIFIKASI_BIDANG).
 */
return [
    'divisi' => env('VERIFIKASI_DIVISI', 'Balai Harta Peninggalan Medan'),
    'bidang' => env('VERIFIKASI_BIDANG', 'Sub Bagian Umum'),
];
