<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ApplicationDocumentResource;
use App\Http\Resources\ApplicationLogResource;
use App\Http\Resources\ApplicationReviewResource;
use App\Models\Application;
use App\Services\ApplicationHistoryService;
use Illuminate\Http\JsonResponse;

/**
 * Pembacaan riwayat sebuah permohonan.
 *
 * Ketiga tampilan di bawah bersumber dari data yang sama, hanya disusun
 * ulang sesuai kebutuhan pembacanya: lini masa untuk menelusuri urutan
 * kejadian, catatan penilaian untuk membaca putusan, dan riwayat revisi
 * untuk membandingkan berkas antar perbaikan.
 */
class ApplicationHistoryController extends Controller
{
    public function __construct(private readonly ApplicationHistoryService $history) {}

    /**
     * Lini masa seluruh perubahan permohonan.
     */
    public function timeline(Application $application): JsonResponse
    {
        $this->authorize('view', $application);

        return response()->json([
            'data' => ApplicationLogResource::collection($this->history->timeline($application)),
        ]);
    }

    /**
     * Catatan dan keputusan penilaian atas permohonan ini.
     */
    public function reviews(Application $application): JsonResponse
    {
        $this->authorize('view', $application);

        return response()->json([
            'data' => ApplicationReviewResource::collection($this->history->reviews($application)),
        ]);
    }

    /**
     * Riwayat revisi beserta dokumen dan catatan pada tiap revisi.
     */
    public function revisions(Application $application): JsonResponse
    {
        $this->authorize('view', $application);

        $revisions = $this->history->revisions($application)->map(fn (array $revision): array => [
            ...$revision,
            'documents' => ApplicationDocumentResource::collection($revision['documents']),
            'reviews' => ApplicationReviewResource::collection($revision['reviews']),
        ]);

        return response()->json(['data' => $revisions]);
    }
}
