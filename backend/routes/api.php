<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MasterData\DocumentTypeController;
use App\Http\Controllers\Api\MasterData\UserController;
use App\Http\Controllers\Api\ReferenceController;
use Illuminate\Support\Facades\Route;

/*
 * Rute autentikasi.
 *
 * Registrasi dan login dibatasi lajunya untuk mempersulit percobaan
 * pendaftaran massal maupun penebakan kata sandi.
 */
Route::prefix('auth')->group(function (): void {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

Route::middleware('auth:sanctum')->group(function (): void {
    /*
     * Data acuan untuk formulir. Dapat dibaca seluruh peran, karena pemohon
     * pun perlu memilih jenis dokumen saat menyusun permohonan.
     */
    Route::get('references/document-types', [ReferenceController::class, 'documentTypes']);

    /*
     * Master data. Pembatasan memakai hak akses, bukan nama peran, agar
     * kewenangan dapat digeser tanpa menyentuh berkas rute.
     */
    Route::prefix('master')->group(function (): void {
        Route::apiResource('document-types', DocumentTypeController::class)
            ->middleware('permission:'.Permission::ManageDocumentType->value);

        Route::apiResource('users', UserController::class)
            ->middleware('permission:'.Permission::ManageUser->value);
    });
});
