<?php

declare(strict_types=1);

namespace Tests\Feature\Application;

use App\Enums\LogAction;
use App\Enums\ReviewDecision;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApplicationHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $applicant;

    private User $reviewer;

    private Application $application;

    protected function setUp(): void
    {
        parent::setUp();

        $this->applicant = User::factory()->pemohon()->create();
        $this->reviewer = User::factory()->penilai()->create();
        $this->application = Application::factory()->underReview($this->reviewer)->create([
            'applicant_id' => $this->applicant->id,
        ]);
    }

    public function test_applicant_can_read_the_timeline_of_their_application(): void
    {
        Sanctum::actingAs($this->reviewer);
        $this->postJson("/api/applications/{$this->application->id}/decision", [
            'decision' => ReviewDecision::RevisionRequested->value,
            'note' => 'Lampiran denah lokasi belum ada.',
        ])->assertOk();

        Sanctum::actingAs($this->applicant);

        $timeline = $this->getJson("/api/applications/{$this->application->id}/timeline")
            ->assertOk()
            ->assertJsonStructure(['data' => [['action', 'action_label', 'to_status_label', 'actor', 'created_at']]])
            ->json('data');

        $this->assertSame(LogAction::RevisionRequested->value, $timeline[0]['action']);
        $this->assertSame($this->reviewer->name, $timeline[0]['actor']['name']);
    }

    public function test_applicant_can_read_the_review_notes_of_their_application(): void
    {
        ApplicationReview::factory()->count(2)->create([
            'application_id' => $this->application->id,
            'reviewer_id' => $this->reviewer->id,
        ]);

        Sanctum::actingAs($this->applicant);

        $this->getJson("/api/applications/{$this->application->id}/reviews")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.reviewer.name', $this->reviewer->name);
    }

    public function test_revision_history_groups_documents_and_notes_per_revision(): void
    {
        $this->application->update(['current_revision' => 1]);

        ApplicationDocument::factory()->create([
            'application_id' => $this->application->id,
            'revision_no' => 0,
            'original_name' => 'berkas-awal.pdf',
            'uploaded_by' => $this->applicant->id,
        ]);
        ApplicationDocument::factory()->create([
            'application_id' => $this->application->id,
            'revision_no' => 1,
            'original_name' => 'berkas-perbaikan.pdf',
            'uploaded_by' => $this->applicant->id,
        ]);
        ApplicationReview::factory()->decided(ReviewDecision::RevisionRequested)->create([
            'application_id' => $this->application->id,
            'reviewer_id' => $this->reviewer->id,
            'revision_no' => 0,
        ]);

        Sanctum::actingAs($this->applicant);

        $revisions = $this->getJson("/api/applications/{$this->application->id}/revisions")
            ->assertOk()
            ->json('data');

        $this->assertCount(2, $revisions);

        $this->assertSame('Pengajuan awal', $revisions[0]['label']);
        $this->assertFalse($revisions[0]['is_current']);
        $this->assertSame('berkas-awal.pdf', $revisions[0]['documents'][0]['original_name']);
        $this->assertSame(ReviewDecision::RevisionRequested->value, $revisions[0]['reviews'][0]['decision']);

        $this->assertSame('Revisi ke-1', $revisions[1]['label']);
        $this->assertTrue($revisions[1]['is_current']);
        $this->assertSame('berkas-perbaikan.pdf', $revisions[1]['documents'][0]['original_name']);
        $this->assertSame([], $revisions[1]['reviews']);
    }

    /**
     * Jumlah kueri riwayat revisi tidak boleh bertambah seiring banyaknya
     * revisi, sebab permohonan lama dapat memiliki puluhan perbaikan.
     */
    public function test_revision_history_query_count_does_not_grow_with_revisions(): void
    {
        $this->application->update(['current_revision' => 6]);

        foreach (range(0, 6) as $revision) {
            ApplicationDocument::factory()->create([
                'application_id' => $this->application->id,
                'revision_no' => $revision,
                'uploaded_by' => $this->applicant->id,
            ]);
            ApplicationReview::factory()->create([
                'application_id' => $this->application->id,
                'reviewer_id' => $this->reviewer->id,
                'revision_no' => $revision,
            ]);
        }

        Sanctum::actingAs($this->applicant);

        DB::enableQueryLog();
        $this->getJson("/api/applications/{$this->application->id}/revisions")->assertOk();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(10, $queries, "Riwayat revisi memakai {$queries} kueri.");
    }

    public function test_a_stranger_cannot_read_the_history(): void
    {
        Sanctum::actingAs(User::factory()->pemohon()->create());

        $this->getJson("/api/applications/{$this->application->id}/timeline")->assertForbidden();
        $this->getJson("/api/applications/{$this->application->id}/reviews")->assertForbidden();
        $this->getJson("/api/applications/{$this->application->id}/revisions")->assertForbidden();
    }

    public function test_reviewer_may_read_the_history_of_any_application(): void
    {
        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->getJson("/api/applications/{$this->application->id}/timeline")->assertOk();
    }
}
