<?php

declare(strict_types=1);

namespace Tests\Feature\Application;

use App\Models\Application;
use App\Models\ApplicationReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApplicationPaginationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->penilai()->create());
    }

    public function test_default_mode_reports_the_total_and_page_numbers(): void
    {
        Application::factory()->count(25)->create();

        $this->getJson('/api/applications?per_page=10')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 25)
            ->assertJsonPath('meta.last_page', 3);
    }

    public function test_cursor_mode_walks_through_pages_without_repeating_rows(): void
    {
        Application::factory()->count(25)->create();

        $first = $this->getJson('/api/applications?mode=cursor&per_page=10')->assertOk();
        $first->assertJsonCount(10, 'data');

        $cursor = $first->json('meta.next_cursor');
        $this->assertNotNull($cursor);

        $second = $this->getJson('/api/applications?mode=cursor&per_page=10&cursor='.$cursor)->assertOk();

        $firstIds = collect($first->json('data'))->pluck('id');
        $secondIds = collect($second->json('data'))->pluck('id');

        $this->assertCount(10, $secondIds);
        $this->assertEmpty($firstIds->intersect($secondIds), 'Halaman kedua memuat baris yang sudah tampil.');
    }

    /**
     * Mode kursor sengaja tidak menjalankan COUNT(*), sebab justru itu yang
     * membuatnya tetap ringan pada tabel yang sangat besar.
     */
    public function test_cursor_mode_does_not_report_a_total(): void
    {
        Application::factory()->count(5)->create();

        $meta = $this->getJson('/api/applications?mode=cursor')->assertOk()->json('meta');

        $this->assertArrayNotHasKey('total', $meta);
        $this->assertArrayHasKey('next_cursor', $meta);
    }

    public function test_page_size_is_capped(): void
    {
        Application::factory()->count(30)->create();

        $this->getJson('/api/applications?per_page=5000')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    }

    public function test_review_history_also_supports_cursor_mode(): void
    {
        ApplicationReview::factory()->count(12)->create();

        $this->getJson('/api/reviews/history?mode=cursor&per_page=5')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.per_page', 5);
    }

    public function test_filters_still_apply_in_cursor_mode(): void
    {
        Application::factory()->count(4)->create();
        Application::factory()->count(3)->submitted()->create();

        $this->getJson('/api/applications?mode=cursor&status=submitted')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }
}
