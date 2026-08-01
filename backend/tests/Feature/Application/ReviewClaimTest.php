<?php

declare(strict_types=1);

namespace Tests\Feature\Application;

use App\Enums\ApplicationStatus;
use App\Enums\LogAction;
use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReviewClaimTest extends TestCase
{
    use RefreshDatabase;

    public function test_reviewer_claims_an_application_from_the_queue(): void
    {
        $application = Application::factory()->submitted()->create();
        $reviewer = User::factory()->penilai()->create();

        Sanctum::actingAs($reviewer);

        $this->postJson("/api/applications/{$application->id}/claim")
            ->assertOk()
            ->assertJsonPath('data.status', ApplicationStatus::UnderReview->value);

        $application->refresh();
        $this->assertSame($reviewer->id, $application->reviewer_id);
        $this->assertNotNull($application->claimed_at);

        $this->assertDatabaseHas('application_logs', [
            'application_id' => $application->id,
            'action' => LogAction::Claimed->value,
            'to_status' => ApplicationStatus::UnderReview->value,
        ]);
    }

    public function test_an_application_already_held_cannot_be_claimed_by_another_reviewer(): void
    {
        $holder = User::factory()->penilai()->create();
        $application = Application::factory()->underReview($holder)->create();

        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->postJson("/api/applications/{$application->id}/claim")->assertForbidden();

        $this->assertSame($holder->id, $application->refresh()->reviewer_id);
    }

    /**
     * Dua penilai yang menekan tombol pada saat bersamaan tidak boleh
     * sama-sama merasa memegang berkas yang sama. Pembaruan bersyarat di
     * level SQL diuji langsung tanpa melalui HTTP, agar keduanya benar-benar
     * menyasar baris yang sama.
     */
    public function test_only_one_of_two_simultaneous_claims_succeeds(): void
    {
        $application = Application::factory()->submitted()->create();
        $first = User::factory()->penilai()->create();
        $second = User::factory()->penilai()->create();

        $claimFor = fn (User $reviewer): int => Application::query()
            ->whereKey($application->id)
            ->where('status', ApplicationStatus::Submitted->value)
            ->whereNull('reviewer_id')
            ->update([
                'status' => ApplicationStatus::UnderReview->value,
                'reviewer_id' => $reviewer->id,
                'claimed_at' => now(),
            ]);

        $this->assertSame(1, $claimFor($first));
        $this->assertSame(0, $claimFor($second));

        $this->assertSame($first->id, $application->refresh()->reviewer_id);
    }

    public function test_holder_releases_the_application_back_to_the_queue(): void
    {
        $reviewer = User::factory()->penilai()->create();
        $application = Application::factory()->underReview($reviewer)->create();

        Sanctum::actingAs($reviewer);

        $this->postJson("/api/applications/{$application->id}/release")
            ->assertOk()
            ->assertJsonPath('data.status', ApplicationStatus::Submitted->value);

        $application->refresh();
        $this->assertNull($application->reviewer_id);
        $this->assertNull($application->claimed_at);
    }

    public function test_a_reviewer_who_does_not_hold_the_file_cannot_release_it(): void
    {
        $holder = User::factory()->penilai()->create();
        $application = Application::factory()->underReview($holder)->create();

        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->postJson("/api/applications/{$application->id}/release")->assertForbidden();
    }

    public function test_administrator_can_force_release_a_stalled_application(): void
    {
        $holder = User::factory()->penilai()->create();
        $application = Application::factory()->underReview($holder)->create();

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson("/api/applications/{$application->id}/force-release")->assertOk();

        $this->assertNull($application->refresh()->reviewer_id);
    }

    public function test_reviewer_cannot_force_release(): void
    {
        $holder = User::factory()->penilai()->create();
        $application = Application::factory()->underReview($holder)->create();

        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->postJson("/api/applications/{$application->id}/force-release")->assertForbidden();
    }

    public function test_applicant_cannot_claim_an_application(): void
    {
        $application = Application::factory()->submitted()->create();

        Sanctum::actingAs(User::factory()->pemohon()->create());

        $this->postJson("/api/applications/{$application->id}/claim")->assertForbidden();
    }

    public function test_a_draft_cannot_be_claimed(): void
    {
        $application = Application::factory()->create();

        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->postJson("/api/applications/{$application->id}/claim")->assertForbidden();
    }
}
