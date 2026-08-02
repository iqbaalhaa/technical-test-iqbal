<?php

declare(strict_types=1);

namespace App\Providers;

use App\Policies\ApplicationPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Policy permohonan dipanggil berkali-kali saat menyusun daftar,
        // sehingga instansinya cukup dibuat sekali per permintaan.
        $this->app->singleton(ApplicationPolicy::class);
    }

    public function boot(): void
    {
        // Di lingkungan pengembangan, kesalahan yang mudah lolos justru
        // dibuat berisik: relasi yang belum dimuat dan penulisan kolom yang
        // tidak ada akan langsung memunculkan galat, bukan diam-diam
        // menghasilkan kueri tambahan atau data yang tidak tersimpan.
        Model::preventLazyLoading(!$this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(!$this->app->isProduction());

        // Kueri yang berjalan lebih dari sedetik dicatat agar cepat
        // ketahuan saat data membesar.
        DB::whenQueryingForLongerThan(1000, function ($connection, $event): void {
            logger()->warning('Kueri berjalan lebih dari satu detik.', [
                'sql' => $event->sql,
                'time_ms' => $event->time,
            ]);
        });
    }
}
