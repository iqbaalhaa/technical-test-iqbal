<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Application\StoreDecisionRequest;
use App\Http\Requests\Application\StoreReviewNoteRequest;
use App\Http\Resources\ApplicationResource;
use App\Http\Resources\ApplicationReviewResource;
use App\Models\Application;
use App\Services\ApplicationReviewService;
use App\Services\ApplicationStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Aksi penilai atas sebuah permohonan.
 *
 * Controller ini sengaja tidak menyentuh kolom status maupun menulis log;
 * seluruhnya dititipkan kepada service agar aturan alurnya berlaku sama
 * pada setiap jalur masuk.
 */
class ReviewController extends Controller
{
    public function __construct(
        private readonly ApplicationReviewService $reviews,
        private readonly ApplicationStatusService $status,
    ) {}

    /**
     * Mengambil permohonan dari antrean untuk dinilai.
     */
    public function claim(Request $request, Application $application): JsonResponse
    {
        $this->authorize('claim', $application);

        $application = $this->status->claim($application, $request->user());

        return response()->json([
            'message' => 'Permohonan berhasil diambil untuk dinilai.',
            'data' => new ApplicationResource($application->load(['documentType', 'reviewer:id,name'])),
        ]);
    }

    /**
     * Melepas permohonan kembali ke antrean bersama.
     */
    public function release(Request $request, Application $application): JsonResponse
    {
        $this->authorize('release', $application);

        $application = $this->status->release($application, $request->user());

        return response()->json([
            'message' => 'Permohonan dikembalikan ke antrean.',
            'data' => new ApplicationResource($application->load('documentType')),
        ]);
    }

    /**
     * Membebaskan permohonan yang tertahan pada penilai yang tidak aktif.
     */
    public function forceRelease(Request $request, Application $application): JsonResponse
    {
        $this->authorize('forceRelease', $application);

        $application = $this->status->release(
            $application,
            $request->user(),
            'Dilepas paksa oleh administrator.',
        );

        return response()->json([
            'message' => 'Kunci permohonan berhasil dilepas.',
            'data' => new ApplicationResource($application->load('documentType')),
        ]);
    }

    /**
     * Menambahkan catatan penilaian tanpa mengubah status.
     */
    public function storeNote(StoreReviewNoteRequest $request, Application $application): JsonResponse
    {
        $this->authorize('comment', $application);

        $review = $this->reviews->addNote($application, $request->user(), (string) $request->string('note'));

        return response()->json([
            'message' => 'Catatan penilaian berhasil disimpan.',
            'data' => new ApplicationReviewResource($review->load('reviewer:id,name')),
        ], JsonResponse::HTTP_CREATED);
    }

    /**
     * Menetapkan keputusan: menyetujui, meminta revisi, atau menolak.
     */
    public function decide(StoreDecisionRequest $request, Application $application): JsonResponse
    {
        $this->authorize('decide', $application);

        $decision = $request->decision();

        $this->reviews->decide($application, $request->user(), $decision, $request->note());

        return response()->json([
            'message' => sprintf('Permohonan berhasil ditetapkan sebagai "%s".', $decision->label()),
            'data' => new ApplicationResource($application->refresh()->load(['documentType', 'reviewer:id,name'])),
        ]);
    }
}
