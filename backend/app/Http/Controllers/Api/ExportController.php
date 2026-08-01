<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\ExportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Export\StoreExportRequest;
use App\Http\Resources\ExportResource;
use App\Jobs\GenerateApplicationsExport;
use App\Models\Export;
use App\Services\DocumentStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Permintaan ekspor daftar permohonan ke berkas Excel.
 *
 * Berkas dibuat di latar belakang, sehingga endpoint pembuatan hanya
 * mengembalikan tanda terima. Kemajuannya ditanyakan lewat endpoint daftar
 * atau detail, dan berkasnya diunduh setelah berstatus selesai.
 */
class ExportController extends Controller
{
    public function __construct(private readonly DocumentStorageService $storage) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $exports = Export::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate(perPage: $request->integer('per_page', 15), page: $request->integer('page', 1));

        return ExportResource::collection($exports);
    }

    public function store(StoreExportRequest $request): JsonResponse
    {
        $export = Export::create([
            'user_id' => $request->user()->id,
            'filters' => $request->filters(),
        ]);

        GenerateApplicationsExport::dispatch($export);

        return response()->json([
            'message' => 'Permintaan ekspor diterima dan sedang diproses.',
            'data' => new ExportResource($export),
        ], JsonResponse::HTTP_ACCEPTED);
    }

    public function show(Request $request, Export $export): JsonResponse
    {
        $this->ensureOwnedBy($request, $export);

        return response()->json(['data' => new ExportResource($export)]);
    }

    public function download(Request $request, Export $export): StreamedResponse
    {
        $this->ensureOwnedBy($request, $export);

        abort_unless(
            $export->status === ExportStatus::Completed && $export->file_path !== null,
            JsonResponse::HTTP_CONFLICT,
            'Berkas ekspor belum siap diunduh.',
        );

        return $this->storage->disk()->download($export->file_path, $export->file_name);
    }

    /**
     * Berkas ekspor memuat data sesuai batas keterlihatan pemintanya,
     * sehingga hanya boleh diambil oleh yang meminta.
     */
    private function ensureOwnedBy(Request $request, Export $export): void
    {
        abort_if($export->user_id !== $request->user()->id, JsonResponse::HTTP_NOT_FOUND);
    }
}
