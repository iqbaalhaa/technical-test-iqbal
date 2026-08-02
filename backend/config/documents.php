<?php

declare(strict_types=1);

/*
 * Aturan berkas dokumen permohonan.
 *
 * Dikumpulkan pada satu berkas agar batasan yang sama dapat dipakai oleh
 * aturan validasi, lapisan penyimpanan, maupun pesan yang dilihat pengguna.
 */

return [

    /*
     * Disk penyimpanan. Bawaannya disk privat, sehingga berkas tidak dapat
     * diakses lewat URL publik dan hanya dilayani melalui endpoint unduhan
     * yang memeriksa hak akses terlebih dahulu.
     */
    'disk' => env('DOCUMENT_DISK', 'local'),

    /*
     * Ukuran maksimum satu berkas dalam kilobita.
     */
    'max_size_kb' => (int) env('DOCUMENT_MAX_SIZE_KB', 5120),

    /*
     * Ekstensi berkas yang diterima. Dipakai langsung oleh aturan validasi
     * `mimes`, yang memeriksa isi berkas dan bukan sekadar namanya.
     */
    'allowed_extensions' => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'],

    /*
     * Jumlah berkas maksimum untuk satu revisi permohonan.
     */
    'max_per_revision' => (int) env('DOCUMENT_MAX_PER_REVISION', 10),

];
