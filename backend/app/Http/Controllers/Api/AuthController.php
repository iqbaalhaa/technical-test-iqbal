<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    /**
     * Mendaftarkan pemohon baru sekaligus menerbitkan token.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->auth->register($request->validated());

        return $this->tokenResponse($user, 'Pendaftaran berhasil.', JsonResponse::HTTP_CREATED);
    }

    /**
     * Memeriksa kredensial dan menerbitkan token akses.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = $this->auth->authenticate($request->credentials());

        return $this->tokenResponse($user, 'Berhasil masuk.');
    }

    /**
     * Menampilkan data pengguna yang sedang masuk.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => new UserResource($this->withAccessRelations($request->user())),
        ]);
    }

    /**
     * Mencabut token yang sedang dipakai.
     */
    public function logout(Request $request): JsonResponse
    {
        $this->auth->revokeCurrentToken($request->user());

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    private function tokenResponse(User $user, string $message, int $status = JsonResponse::HTTP_OK): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'token' => $this->auth->issueToken($user),
            'data' => new UserResource($this->withAccessRelations($user)),
        ], $status);
    }

    /**
     * Klien membutuhkan peran dan hak akses untuk menyusun menunya, sehingga
     * kedua relasi itu dimuat lebih dahulu alih-alih diambil belakangan.
     */
    private function withAccessRelations(User $user): User
    {
        return $user->loadMissing(['roles', 'permissions']);
    }
}
