<?php

declare(strict_types=1);

namespace App\Http\Controllers;

/**
 * Menampilkan identitas layanan pada rute akar.
 *
 * Isinya sekadar penanda bahwa server sudah berjalan. Ditulis sebagai
 * controller dan bukan closure karena rute berisi closure tidak dapat
 * diserialkan, sehingga `php artisan route:cache` akan gagal. Cache rute
 * itu dipakai pada lingkungan Docker, jadi satu closure di sini sudah
 * cukup untuk membatalkan seluruh manfaatnya.
 */
class ServiceIdentityController extends Controller
{
    /**
     * @return array{name: string, status: string, api_prefix: string}
     */
    public function __invoke(): array
    {
        return [
            'name' => (string) config('app.name'),
            'status' => 'berjalan',
            'api_prefix' => '/api',
        ];
    }
}
