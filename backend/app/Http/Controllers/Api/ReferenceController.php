<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DocumentTypeResource;
use App\Models\DocumentType;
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
}
