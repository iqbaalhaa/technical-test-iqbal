<?php

declare(strict_types=1);

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Cache ringkasan dashboard.
 *
 * Penyegaran dilakukan dengan menaikkan nomor versi, bukan dengan menghapus
 * kunci satu per satu. Alasannya, ringkasan disimpan per pengguna sehingga
 * jumlah kuncinya sebanyak pengguna yang aktif, dan driver cache berbasis
 * basis data tidak mendukung penandaan kelompok. Entri versi lama tidak
 * pernah dibaca lagi dan gugur sendiri setelah masa berlakunya habis.
 */
class DashboardCache
{
    private const VERSION_KEY = 'dashboard.version';

    private const TTL_SECONDS = 300;

    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $callback
     * @return TValue
     */
    public function remember(string $key, Closure $callback): mixed
    {
        return Cache::remember($this->qualify($key), self::TTL_SECONDS, $callback);
    }

    /**
     * Menandai seluruh ringkasan yang tersimpan sebagai usang.
     */
    public function flush(): void
    {
        Cache::forever(self::VERSION_KEY, $this->version() + 1);
    }

    public function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }

    private function qualify(string $key): string
    {
        return sprintf('dashboard:v%d:%s', $this->version(), $key);
    }
}
