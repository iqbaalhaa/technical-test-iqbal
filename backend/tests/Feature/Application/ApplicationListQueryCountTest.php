<?php

declare(strict_types=1);

namespace Tests\Feature\Application;

use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Penjaga terhadap kueri N+1 pada daftar permohonan.
 *
 * Daftar adalah halaman yang paling sering dibuka, sehingga penambahan
 * relasi baru pada resource-nya paling berisiko diam-diam melipatgandakan
 * jumlah kueri seiring bertambahnya baris.
 */
class ApplicationListQueryCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_query_count_does_not_grow_with_the_number_of_rows(): void
    {
        Application::factory()->count(30)->create();
        Sanctum::actingAs(User::factory()->penilai()->create());

        // Permintaan pertama ikut memuat cache hak akses dan token, sehingga
        // yang dibandingkan adalah dua permintaan yang sama sama sudah panas.
        $this->getJson('/api/applications?per_page=1')->assertOk();

        $forFive = $this->countQueries('/api/applications?per_page=5');
        $forThirty = $this->countQueries('/api/applications?per_page=30');

        $this->assertSame(
            $forFive,
            $forThirty,
            "Jumlah kueri berubah dari {$forFive} menjadi {$forThirty} saat baris bertambah.",
        );
    }

    public function test_the_list_stays_within_a_small_query_budget(): void
    {
        Application::factory()->count(20)->create();
        Sanctum::actingAs(User::factory()->penilai()->create());

        $queries = $this->countQueries('/api/applications?per_page=20');

        $this->assertLessThanOrEqual(12, $queries, "Daftar permohonan memakai {$queries} kueri.");
    }

    private function countQueries(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson($url)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
