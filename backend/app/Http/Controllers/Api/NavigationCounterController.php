<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\NavigationCounterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Angka penanda pada menu samping.
 *
 * Dipisahkan dari ringkasan dashboard karena dipanggil jauh lebih sering,
 * yaitu setiap kali pengguna berpindah halaman. Ringkasan dashboard memuat
 * tren dua belas bulan beserta sebaran-sebarannya, dan menyeret seluruh
 * beban itu hanya untuk dua angka di menu jelas tidak sepadan.
 */
class NavigationCounterController extends Controller
{
    public function __construct(private readonly NavigationCounterService $counters) {}

    public function __invoke(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->counters->forUser($request->user())]);
    }
}
