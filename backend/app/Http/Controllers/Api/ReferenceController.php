<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DocumentTypeResource;
use App\Models\DocumentType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Data acuan yang dibutuhkan formulir di sisi frontend.
 *
 * Berbeda dengan modul master data, endpoint ini terbuka bagi seluruh
 * pengguna yang sudah masuk namun hanya dapat dibaca, dan hanya memuat
 * baris yang masih aktif.
 */
class ReferenceController extends Controller
{
    public function documentTypes(): AnonymousResourceCollection
    {
        $types = DocumentType::query()->active()->orderBy('name')->get();

        return DocumentTypeResource::collection($types);
    }

    /**
     * Aturan unggahan berkas.
     *
     * Frontend memeriksa berkas sebelum mengirimnya agar pengguna tidak
     * perlu menunggu unggahan besar hanya untuk ditolak. Aturannya diambil
     * dari sini, bukan disalin ke sisi klien, sehingga keduanya mustahil
     * berbeda. Pemeriksaan di server tetap menjadi penentu.
     */
    public function uploadRules(): JsonResponse
    {
        return response()->json([
            'data' => [
                'max_size_kb' => (int) config('documents.max_size_kb'),
                'max_per_revision' => (int) config('documents.max_per_revision'),
                'allowed_extensions' => array_values((array) config('documents.allowed_extensions')),
            ],
        ]);
    }
}
