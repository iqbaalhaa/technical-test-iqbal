<?php

declare(strict_types=1);

use App\Http\Controllers\ServiceIdentityController;
use Illuminate\Support\Facades\Route;

/*
 * Backend ini melayani REST API saja; antarmuka pengguna berada pada
 * aplikasi Vue terpisah. Rute akar hanya menampilkan identitas layanan
 * agar mudah dipastikan bahwa server sudah berjalan.
 */
Route::get('/', ServiceIdentityController::class);
