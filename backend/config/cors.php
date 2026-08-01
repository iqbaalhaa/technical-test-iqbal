<?php

declare(strict_types=1);

/*
 * Konfigurasi Cross-Origin Resource Sharing.
 *
 * Frontend Vue berjalan pada porta yang berbeda dari backend, sehingga
 * asalnya perlu diizinkan secara eksplisit. Asal dibatasi pada FRONTEND_URL
 * dan bukan tanda bintang, agar hanya aplikasi resmi yang boleh memanggil API.
 */

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_filter([
        env('FRONTEND_URL', 'http://localhost:5173'),
    ]),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // Autentikasi memakai token pada header, bukan cookie sesi.
    'supports_credentials' => false,

];
