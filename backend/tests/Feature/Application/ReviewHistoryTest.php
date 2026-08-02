<?php

declare(strict_types=1);

namespace Tests\Feature\Application;

use App\Enums\ReviewDecision;
use App\Models\Application;
use App\Models\ApplicationReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReviewHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_reviewer_sees_the_history_of_every_review(): void
    {
        ApplicationReview::factory()->count(3)->decided(ReviewDecision::Approved)->create();
        ApplicationReview::factory()->count(2)->decided(ReviewDecision::Rejected)->create();

        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->getJson('/api/reviews/history')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonStructure(['data' => [['decision', 'decision_label', 'note', 'reviewer', 'application']], 'meta' => ['total']]);
    }

    public function test_history_can_be_filtered_by_decision(): void
    {
        ApplicationReview::factory()->count(3)->decided(ReviewDecision::Approved)->create();
        ApplicationReview::factory()->decided(ReviewDecision::Rejected)->create();

        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->getJson('/api/reviews/history?decision='.ReviewDecision::Rejected->value)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.decision', ReviewDecision::Rejected->value);
    }

    public function test_history_can_be_filtered_by_reviewer(): void
    {
        $reviewer = User::factory()->penilai()->create();
        ApplicationReview::factory()->count(2)->create(['reviewer_id' => $reviewer->id]);
        ApplicationReview::factory()->count(3)->create();

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson("/api/reviews/history?reviewer_id={$reviewer->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_history_can_be_searched_by_application_code(): void
    {
        $application = Application::factory()->create(['code' => 'SKO-2026-000777']);
        ApplicationReview::factory()->create(['application_id' => $application->id]);
        ApplicationReview::factory()->count(2)->create();

        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->getJson('/api/reviews/history?q=000777')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.application.code', 'SKO-2026-000777');
    }

    public function test_invalid_decision_filter_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->getJson('/api/reviews/history?decision=dibatalkan')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('decision');
    }

    public function test_applicant_cannot_read_the_global_review_history(): void
    {
        Sanctum::actingAs(User::factory()->pemohon()->create());

        $this->getJson('/api/reviews/history')->assertForbidden();
    }

    public function test_guest_cannot_read_the_global_review_history(): void
    {
        $this->getJson('/api/reviews/history')->assertUnauthorized();
    }
}
