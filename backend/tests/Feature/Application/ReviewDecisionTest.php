<?php

declare(strict_types=1);

namespace Tests\Feature\Application;

use App\Enums\ApplicationStatus;
use App\Enums\LogAction;
use App\Enums\ReviewDecision;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReviewDecisionTest extends TestCase
{
    use RefreshDatabase;

    private User $reviewer;

    private Application $application;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('documents.disk'));

        $this->reviewer = User::factory()->penilai()->create();
        $this->application = Application::factory()->underReview($this->reviewer)->create();
    }

    public function test_holder_can_add_a_note_without_changing_the_status(): void
    {
        Sanctum::actingAs($this->reviewer);

        $this->postJson("/api/applications/{$this->application->id}/notes", [
            'note' => 'Lampiran denah lokasi belum terbaca jelas.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.decision', null);

        $this->assertSame(ApplicationStatus::UnderReview, $this->application->refresh()->status);

        $this->assertDatabaseHas('application_logs', [
            'application_id' => $this->application->id,
            'action' => LogAction::Commented->value,
        ]);
    }

    public function test_a_reviewer_who_does_not_hold_the_file_cannot_comment(): void
    {
        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->postJson("/api/applications/{$this->application->id}/notes", [
            'note' => 'Catatan dari penilai lain.',
        ])->assertForbidden();
    }

    public function test_application_can_be_approved(): void
    {
        Sanctum::actingAs($this->reviewer);

        $this->postJson("/api/applications/{$this->application->id}/decision", [
            'decision' => ReviewDecision::Approved->value,
        ])->assertOk()->assertJsonPath('data.status', ApplicationStatus::Approved->value);

        $application = $this->application->refresh();
        $this->assertNotNull($application->decided_at);

        $this->assertDatabaseHas('application_reviews', [
            'application_id' => $application->id,
            'decision' => ReviewDecision::Approved->value,
        ]);
    }

    public function test_rejection_requires_a_written_reason(): void
    {
        Sanctum::actingAs($this->reviewer);

        $this->postJson("/api/applications/{$this->application->id}/decision", [
            'decision' => ReviewDecision::Rejected->value,
        ])->assertUnprocessable()->assertJsonValidationErrors('note');

        $this->assertSame(ApplicationStatus::UnderReview, $this->application->refresh()->status);
    }

    public function test_application_can_be_rejected_with_a_reason(): void
    {
        Sanctum::actingAs($this->reviewer);

        $this->postJson("/api/applications/{$this->application->id}/decision", [
            'decision' => ReviewDecision::Rejected->value,
            'note' => 'Persyaratan dasar tidak terpenuhi.',
        ])->assertOk()->assertJsonPath('data.status', ApplicationStatus::Rejected->value);
    }

    public function test_requesting_a_revision_raises_the_revision_number(): void
    {
        Sanctum::actingAs($this->reviewer);

        $this->postJson("/api/applications/{$this->application->id}/decision", [
            'decision' => ReviewDecision::RevisionRequested->value,
            'note' => 'Mohon lampirkan denah lokasi yang terbaca.',
        ])->assertOk()->assertJsonPath('data.status', ApplicationStatus::RevisionRequested->value);

        $application = $this->application->refresh();
        $this->assertSame(1, $application->current_revision);
        // Berkas tetap melekat pada penilai yang sama agar konteks
        // penilaiannya tidak hilang saat perbaikan dikirim ulang.
        $this->assertSame($this->reviewer->id, $application->reviewer_id);
    }

    /**
     * Alur revisi utuh: penilai meminta perbaikan, pemohon menyunting dan
     * mengirim ulang, lalu berkas kembali ke penilai yang sama.
     */
    public function test_revision_loop_returns_the_file_to_the_same_reviewer(): void
    {
        $applicant = User::factory()->pemohon()->create();
        $this->application->update(['applicant_id' => $applicant->id]);

        Sanctum::actingAs($this->reviewer);
        $this->postJson("/api/applications/{$this->application->id}/decision", [
            'decision' => ReviewDecision::RevisionRequested->value,
            'note' => 'Dokumen kurang lengkap.',
        ])->assertOk();

        // Pemohon kembali dapat menyunting berkasnya.
        Sanctum::actingAs($applicant);
        $this->putJson("/api/applications/{$this->application->id}", [
            'document_type_id' => $this->application->document_type_id,
            'title' => 'Judul hasil perbaikan',
        ])->assertOk();

        ApplicationDocument::factory()->create([
            'application_id' => $this->application->id,
            'revision_no' => 1,
            'uploaded_by' => $applicant->id,
        ]);

        $this->postJson("/api/applications/{$this->application->id}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', ApplicationStatus::Submitted->value);

        // Penilai lain tidak boleh menyerobot berkas revisi ini.
        Sanctum::actingAs(User::factory()->penilai()->create());
        $this->postJson("/api/applications/{$this->application->id}/claim")->assertForbidden();

        Sanctum::actingAs($this->reviewer);
        $this->postJson("/api/applications/{$this->application->id}/claim")->assertOk();

        $this->assertSame(ApplicationStatus::UnderReview, $this->application->refresh()->status);
    }

    public function test_a_final_application_cannot_be_decided_again(): void
    {
        $approved = Application::factory()->approved($this->reviewer)->create();

        Sanctum::actingAs($this->reviewer);

        $this->postJson("/api/applications/{$approved->id}/decision", [
            'decision' => ReviewDecision::Rejected->value,
            'note' => 'Mencoba membatalkan persetujuan.',
        ])->assertForbidden();

        $this->assertSame(ApplicationStatus::Approved, $approved->refresh()->status);
    }

    public function test_applicant_cannot_decide_on_their_own_application(): void
    {
        Sanctum::actingAs(User::factory()->pemohon()->create());

        $this->postJson("/api/applications/{$this->application->id}/decision", [
            'decision' => ReviewDecision::Approved->value,
        ])->assertForbidden();
    }

    public function test_unknown_decision_value_is_rejected(): void
    {
        Sanctum::actingAs($this->reviewer);

        $this->postJson("/api/applications/{$this->application->id}/decision", [
            'decision' => 'dibatalkan',
            'note' => 'Keputusan yang tidak dikenal.',
        ])->assertUnprocessable()->assertJsonValidationErrors('decision');
    }
}
