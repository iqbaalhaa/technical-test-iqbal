<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\StoreDocumentTypeRequest;
use App\Http\Requests\MasterData\UpdateDocumentTypeRequest;
use App\Http\Resources\DocumentTypeResource;
use App\Models\DocumentType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

/**
 * Pengelolaan master data jenis dokumen. Seluruh aksi di sini hanya dapat
 * diakses pemegang hak akses document-types.manage, yaitu Administrator.
 */
class DocumentTypeController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $types = DocumentType::query()
            ->when($request->filled('q'), function ($query) use ($request): void {
                $keyword = '%'.$request->string('q').'%';
                $query->where(function ($inner) use ($keyword): void {
                    $inner->where('name', 'ilike', $keyword)->orWhere('code', 'ilike', $keyword);
                });
            })
            ->when($request->filled('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->orderBy('name')
            ->paginate(perPage: $request->integer('per_page', 15), page: $request->integer('page', 1));

        return DocumentTypeResource::collection($types);
    }

    public function store(StoreDocumentTypeRequest $request): JsonResponse
    {
        $documentType = DocumentType::create($request->validated());

        return response()->json([
            'message' => 'Jenis dokumen berhasil ditambahkan.',
            'data' => new DocumentTypeResource($documentType),
        ], JsonResponse::HTTP_CREATED);
    }

    public function show(DocumentType $documentType): JsonResponse
    {
        return response()->json(['data' => new DocumentTypeResource($documentType)]);
    }

    public function update(UpdateDocumentTypeRequest $request, DocumentType $documentType): JsonResponse
    {
        $documentType->update($request->validated());

        return response()->json([
            'message' => 'Jenis dokumen berhasil diperbarui.',
            'data' => new DocumentTypeResource($documentType),
        ]);
    }

    /**
     * Jenis dokumen yang sudah pernah dipakai tidak boleh dihapus, sebab
     * permohonan lama merujuk padanya dan riwayatnya harus tetap dapat
     * ditelusuri. Pemeriksaan dilakukan lebih dahulu agar pengguna menerima
     * penjelasan, bukan galat batasan basis data.
     */
    public function destroy(DocumentType $documentType): JsonResponse
    {
        if ($documentType->applications()->exists()) {
            throw ValidationException::withMessages([
                'document_type' => 'Jenis dokumen ini sudah dipakai permohonan sehingga tidak dapat dihapus. Nonaktifkan saja agar tidak lagi dapat dipilih.',
            ]);
        }

        $documentType->delete();

        return response()->json(['message' => 'Jenis dokumen berhasil dihapus.']);
    }
}
