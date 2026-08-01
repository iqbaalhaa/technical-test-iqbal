<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Application\StoreApplicationRequest;
use App\Http\Requests\Application\UpdateApplicationRequest;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use App\Queries\ApplicationQuery;
use App\Services\ApplicationService;
use App\Services\ApplicationStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ApplicationController extends Controller
{
    public function __construct(
        private readonly ApplicationService $applications,
        private readonly ApplicationStatusService $status,
        private readonly ApplicationQuery $query,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Application::class);

        $applications = $this->query
            ->build($request->user(), $request->query())
            ->with(['documentType', 'applicant:id,name,institution', 'reviewer:id,name'])
            ->withCount('documents')
            ->latest('id')
            ->paginate(perPage: $request->integer('per_page', 15), page: $request->integer('page', 1))
            ->withQueryString();

        return ApplicationResource::collection($applications);
    }

    public function store(StoreApplicationRequest $request): JsonResponse
    {
        $this->authorize('create', Application::class);

        $application = $this->applications->create($request->user(), $request->validated());

        return response()->json([
            'message' => 'Permohonan berhasil dibuat sebagai draf.',
            'data' => new ApplicationResource($application->load('documentType')),
        ], JsonResponse::HTTP_CREATED);
    }

    public function show(Application $application): JsonResponse
    {
        $this->authorize('view', $application);

        $application->load([
            'documentType',
            'applicant:id,name,institution,email',
            'reviewer:id,name',
            'documents' => fn ($query) => $query->with('uploader:id,name')->latest('id'),
        ]);

        return response()->json(['data' => new ApplicationResource($application)]);
    }

    public function update(UpdateApplicationRequest $request, Application $application): JsonResponse
    {
        $this->authorize('update', $application);

        $application = $this->applications->update($application, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Permohonan berhasil diperbarui.',
            'data' => new ApplicationResource($application->load('documentType')),
        ]);
    }

    public function destroy(Application $application): JsonResponse
    {
        $this->authorize('delete', $application);

        $this->applications->delete($application);

        return response()->json(['message' => 'Draf permohonan berhasil dihapus.']);
    }

    /**
     * Mengirim permohonan untuk dinilai.
     */
    public function submit(Request $request, Application $application): JsonResponse
    {
        $this->authorize('submit', $application);

        $application = $this->status->submit($application, $request->user());

        return response()->json([
            'message' => 'Permohonan berhasil dikirim untuk dinilai.',
            'data' => new ApplicationResource($application->load('documentType')),
        ]);
    }
}
