<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
 * Backend ini melayani REST API saja; antarmuka pengguna berada pada
 * aplikasi Vue terpisah. Rute akar hanya menampilkan identitas layanan
 * agar mudah dipastikan bahwa server sudah berjalan.
 */
Route::get('/', fn (): array => [
    'name' => config('app.name'),
    'status' => 'berjalan',
    'api_prefix' => '/api',
]);
