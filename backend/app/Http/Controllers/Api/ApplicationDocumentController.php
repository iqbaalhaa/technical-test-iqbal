<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Application\UploadDocumentRequest;
use App\Http\Resources\ApplicationDocumentResource;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Services\DocumentStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationDocumentController extends Controller
{
    public function __construct(private readonly DocumentStorageService $documents) {}

    public function store(UploadDocumentRequest $request, Application $application): JsonResponse
    {
        $this->authorize('manageDocuments', $application);

        $document = $this->documents->store($application, $request->file('file'), $request->user());

        return response()->json([
            'message' => 'Dokumen berhasil diunggah.',
            'data' => new ApplicationDocumentResource($document),
        ], JsonResponse::HTTP_CREATED);
    }

    public function destroy(Request $request, Application $application, ApplicationDocument $document): JsonResponse
    {
        $this->authorize('manageDocuments', $application);
        $this->ensureBelongsTo($application, $document);

        $this->documents->delete($document, $request->user());

        return response()->json(['message' => 'Dokumen berhasil dihapus.']);
    }

    /**
     * Melayani unduhan berkas dari disk privat setelah hak akses diperiksa.
     */
    public function download(Application $application, ApplicationDocument $document): StreamedResponse
    {
        $this->authorize('downloadDocument', $application);
        $this->ensureBelongsTo($application, $document);

        return $this->documents->disk()->download($document->path, $document->original_name);
    }

    /**
     * Mencegah berkas milik permohonan lain diakses lewat penggabungan
     * identitas yang tidak cocok pada alamat rute.
     */
    private function ensureBelongsTo(Application $application, ApplicationDocument $document): void
    {
        abort_if($document->application_id !== $application->id, JsonResponse::HTTP_NOT_FOUND);
    }
}
