<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\ApplicationDocumentController;
use App\Http\Controllers\Api\ApplicationHistoryController;
use App\Http\Controllers\Api\ApplicationPdfController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\MasterData\DocumentTypeController;
use App\Http\Controllers\Api\MasterData\UserController;
use App\Http\Controllers\Api\NavigationCounterController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ReferenceController;
use App\Http\Controllers\Api\ReviewController;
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
    Route::get('references/upload-rules', [ReferenceController::class, 'uploadRules']);

    /*
     * Ringkasan dashboard, menyesuaikan peran pengguna yang sedang masuk.
     */
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    /*
     * Angka penanda pada menu samping, menyesuaikan hak akses pengguna.
     */
    Route::get('navigation/counters', NavigationCounterController::class)->name('navigation.counters');

    /*
     * Kotak masuk pemberitahuan milik pengguna yang sedang masuk.
     */
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead'])
        ->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');

    /*
     * Permohonan dokumen. Pembatasan siapa boleh melakukan apa ditentukan
     * ApplicationPolicy, sebab aturannya bergantung pada kepemilikan berkas
     * dan status permohonan, bukan sekadar peran pengguna.
     */
    Route::apiResource('applications', ApplicationController::class);
    Route::post('applications/{application}/submit', [ApplicationController::class, 'submit'])
        ->name('applications.submit');

    Route::post('applications/{application}/documents', [ApplicationDocumentController::class, 'store'])
        ->name('applications.documents.store');
    Route::delete('applications/{application}/documents/{document}', [ApplicationDocumentController::class, 'destroy'])
        ->name('applications.documents.destroy');
    Route::get('applications/{application}/documents/{document}/download', [ApplicationDocumentController::class, 'download'])
        ->name('applications.documents.download');

    /*
     * Ekspor laporan. Daftar permohonan dibuat di latar belakang karena
     * jumlah barisnya dapat sangat besar, sedangkan rincian satu permohonan
     * cukup ringan untuk dikirim langsung.
     */
    Route::get('exports', [ExportController::class, 'index'])->name('exports.index');
    Route::post('exports', [ExportController::class, 'store'])->name('exports.store');
    Route::get('exports/{export}', [ExportController::class, 'show'])->name('exports.show');
    Route::get('exports/{export}/download', [ExportController::class, 'download'])->name('exports.download');

    Route::get('applications/{application}/pdf', ApplicationPdfController::class)
        ->name('applications.pdf');

    /*
     * Riwayat permohonan. Ketiganya memakai otorisasi yang sama dengan
     * pembacaan detail permohonan.
     */
    Route::get('applications/{application}/timeline', [ApplicationHistoryController::class, 'timeline'])
        ->name('applications.timeline');
    Route::get('applications/{application}/reviews', [ApplicationHistoryController::class, 'reviews'])
        ->name('applications.reviews');
    Route::get('applications/{application}/revisions', [ApplicationHistoryController::class, 'revisions'])
        ->name('applications.revisions');

    /*
     * Histori seluruh penilaian, hanya untuk pemegang hak akses terkait.
     */
    Route::get('reviews/history', [ReviewController::class, 'history'])
        ->middleware('permission:'.Permission::ViewReviewHistory->value)
        ->name('reviews.history');

    /*
     * Penilaian permohonan.
     */
    Route::post('applications/{application}/claim', [ReviewController::class, 'claim'])
        ->name('applications.claim');
    Route::post('applications/{application}/release', [ReviewController::class, 'release'])
        ->name('applications.release');
    Route::post('applications/{application}/force-release', [ReviewController::class, 'forceRelease'])
        ->name('applications.force-release');
    Route::post('applications/{application}/notes', [ReviewController::class, 'storeNote'])
        ->name('applications.notes.store');
    Route::post('applications/{application}/decision', [ReviewController::class, 'decide'])
        ->name('applications.decision');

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
