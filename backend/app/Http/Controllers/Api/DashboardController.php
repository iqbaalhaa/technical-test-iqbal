<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ringkasan dashboard.
 *
 * Satu endpoint melayani ketiga peran; bentuk ringkasannya ditentukan peran
 * pengguna yang sedang masuk, sehingga frontend tidak perlu menebak alamat
 * mana yang harus dipanggil.
 */
class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard) {}

    public function __invoke(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->dashboard->forUser($request->user())]);
    }
}
