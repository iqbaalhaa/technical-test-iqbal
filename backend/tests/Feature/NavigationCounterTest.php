<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NavigationCounterTest extends TestCase
{
    use RefreshDatabase;

    public function test_applicant_only_counts_files_that_still_need_their_own_hand(): void
    {
        $applicant = User::factory()->pemohon()->create();
        $reviewer = User::factory()->penilai()->create();

        Application::factory()->count(2)->create(['applicant_id' => $applicant->id]);
        Application::factory()->revisionRequested($reviewer)->create(['applicant_id' => $applicant->id]);
        // Sudah dikirim, jadi bola ada di penilai, bukan di pemohon.
        Application::factory()->submitted()->create(['applicant_id' => $applicant->id]);
        // Milik pemohon lain, tidak boleh ikut terhitung.
        Application::factory()->count(3)->create();

        Sanctum::actingAs($applicant);

        $data = $this->getJson('/api/navigation/counters')->assertOk()->json('data');

        $this->assertSame(3, $data['applications']['total']);
        $this->assertArrayNotHasKey('review_queue', $data);
    }

    public function test_reviewer_separates_the_open_queue_from_their_own_desk(): void
    {
        $reviewer = User::factory()->penilai()->create();
        $other = User::factory()->penilai()->create();

        Application::factory()->count(4)->submitted()->create();
        Application::factory()->count(2)->underReview($reviewer)->create();
        Application::factory()->underReview($other)->create();
        Application::factory()->revisionRequested($reviewer)->create();

        Sanctum::actingAs($reviewer);

        $data = $this->getJson('/api/navigation/counters')->assertOk()->json('data');

        $this->assertSame(4, $data['review_queue']['total']);
        $this->assertSame(2, $data['applications']['total']);
    }

    public function test_administrator_counts_files_no_reviewer_has_examined_yet(): void
    {
        $administrator = User::factory()->admin()->create();
        $reviewer = User::factory()->penilai()->create();

        Application::factory()->count(3)->submitted()->create();
        Application::factory()->underReview($reviewer)->create();
        Application::factory()->count(2)->create();

        Sanctum::actingAs($administrator);

        $data = $this->getJson('/api/navigation/counters')->assertOk()->json('data');

        $this->assertSame(3, $data['applications']['total']);
        // Administrator tidak mengambil berkas, jadi antrean bukan urusannya.
        $this->assertArrayNotHasKey('review_queue', $data);
    }

    public function test_counters_require_an_authenticated_user(): void
    {
        $this->getJson('/api/navigation/counters')->assertUnauthorized();
    }
}
