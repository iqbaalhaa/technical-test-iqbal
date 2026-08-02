<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\StoreUserRequest;
use App\Http\Requests\MasterData\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Manajemen akun pengguna. Melalui endpoint inilah akun Penilai dan
 * Administrator diterbitkan, sebab registrasi publik hanya menghasilkan
 * akun Pemohon.
 */
class UserController extends Controller
{
    public function __construct(private readonly UserManagementService $users) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $users = User::query()
            ->with('roles:id,name')
            ->when($request->filled('role'), fn ($query) => $query->role((string) $request->string('role')))
            ->when($request->filled('q'), function ($query) use ($request): void {
                $keyword = '%'.$request->string('q').'%';
                $query->where(function ($inner) use ($keyword): void {
                    $inner->where('name', 'ilike', $keyword)
                        ->orWhere('email', 'ilike', $keyword)
                        ->orWhere('institution', 'ilike', $keyword);
                });
            })
            ->orderBy('name')
            ->paginate(perPage: $request->integer('per_page', 15), page: $request->integer('page', 1));

        return UserResource::collection($users);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->users->create($request->validated());

        return response()->json([
            'message' => 'Akun pengguna berhasil dibuat.',
            'data' => new UserResource($user->loadMissing(['roles', 'permissions'])),
        ], JsonResponse::HTTP_CREATED);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json(['data' => new UserResource($user->loadMissing(['roles', 'permissions']))]);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $user = $this->users->update($user, $request->validated());

        return response()->json([
            'message' => 'Akun pengguna berhasil diperbarui.',
            'data' => new UserResource($user->loadMissing(['roles', 'permissions'])),
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->users->delete($user, $request->user());

        return response()->json(['message' => 'Akun pengguna berhasil dihapus.']);
    }
}
