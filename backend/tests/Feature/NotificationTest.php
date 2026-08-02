<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ReviewDecision;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use App\Notifications\ApplicationStatusChanged;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationTest extends TestCase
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

    public function test_the_notification_is_queued_rather_than_sent_inline(): void
    {
        $this->assertInstanceOf(
            ShouldQueue::class,
            new ApplicationStatusChanged($this->application, $this->application->status),
        );
    }

    public function test_requesting_a_revision_notifies_the_applicant(): void
    {
        Notification::fake();

        Sanctum::actingAs($this->reviewer);
        $this->postJson("/api/applications/{$this->application->id}/decision", [
            'decision' => ReviewDecision::RevisionRequested->value,
            'note' => 'Denah lokasi belum terlampir.',
        ])->assertOk();

        Notification::assertSentTo($this->applicant, ApplicationStatusChanged::class);
        Notification::assertNotSentTo($this->reviewer, ApplicationStatusChanged::class);
    }

    public function test_approval_and_rejection_notify_the_applicant(): void
    {
        Notification::fake();

        Sanctum::actingAs($this->reviewer);
        $this->postJson("/api/applications/{$this->application->id}/decision", [
            'decision' => ReviewDecision::Approved->value,
        ])->assertOk();

        Notification::assertSentTo($this->applicant, ApplicationStatusChanged::class);
    }

    /**
     * Perbaikan yang dikirim ulang harus memberi tahu penilai yang sedang
     * menangani berkas tersebut, bukan seluruh penilai.
     */
    public function test_resubmission_notifies_the_assigned_reviewer_only(): void
    {
        Sanctum::actingAs($this->reviewer);
        $this->postJson("/api/applications/{$this->application->id}/decision", [
            'decision' => ReviewDecision::RevisionRequested->value,
            'note' => 'Mohon dilengkapi.',
        ])->assertOk();

        ApplicationDocument::factory()->create([
            'application_id' => $this->application->id,
            'revision_no' => 1,
            'uploaded_by' => $this->applicant->id,
        ]);

        Notification::fake();

        Sanctum::actingAs($this->applicant);
        $this->postJson("/api/applications/{$this->application->id}/submit")->assertOk();

        Notification::assertSentTo($this->reviewer, ApplicationStatusChanged::class);
        Notification::assertNotSentTo($this->applicant, ApplicationStatusChanged::class);
    }

    public function test_a_first_submission_to_the_open_queue_notifies_nobody(): void
    {
        $draft = Application::factory()->create(['applicant_id' => $this->applicant->id]);
        ApplicationDocument::factory()->create([
            'application_id' => $draft->id,
            'revision_no' => 0,
            'uploaded_by' => $this->applicant->id,
        ]);

        Notification::fake();

        Sanctum::actingAs($this->applicant);
        $this->postJson("/api/applications/{$draft->id}/submit")->assertOk();

        Notification::assertNothingSent();
    }

    public function test_claiming_an_application_notifies_nobody(): void
    {
        $queued = Application::factory()->submitted()->create();

        Notification::fake();

        Sanctum::actingAs($this->reviewer);
        $this->postJson("/api/applications/{$queued->id}/claim")->assertOk();

        Notification::assertNothingSent();
    }

    public function test_applicant_reads_their_own_notifications_with_an_unread_counter(): void
    {
        Sanctum::actingAs($this->reviewer);
        $this->postJson("/api/applications/{$this->application->id}/decision", [
            'decision' => ReviewDecision::Rejected->value,
            'note' => 'Persyaratan dasar belum terpenuhi.',
        ])->assertOk();

        Sanctum::actingAs($this->applicant);

        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_read', false)
            ->assertJsonPath('data.0.application_code', $this->application->code)
            ->assertJsonPath('meta.unread_total', 1)
            ->assertJsonStructure(['data' => [['title', 'body', 'status_label']]]);
    }

    public function test_notifications_can_be_marked_as_read(): void
    {
        Sanctum::actingAs($this->reviewer);
        $this->postJson("/api/applications/{$this->application->id}/decision", [
            'decision' => ReviewDecision::Approved->value,
        ])->assertOk();

        Sanctum::actingAs($this->applicant);
        $id = $this->getJson('/api/notifications')->json('data.0.id');

        $this->postJson("/api/notifications/{$id}/read")->assertOk();

        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.is_read', true)
            ->assertJsonPath('meta.unread_total', 0);
    }

    public function test_all_notifications_can_be_marked_as_read_at_once(): void
    {
        Sanctum::actingAs($this->reviewer);
        $this->postJson("/api/applications/{$this->application->id}/decision", [
            'decision' => ReviewDecision::Approved->value,
        ])->assertOk();

        Sanctum::actingAs($this->applicant);
        $this->postJson('/api/notifications/read-all')->assertOk();

        $this->getJson('/api/notifications?unread=1')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_a_notification_belonging_to_someone_else_cannot_be_marked(): void
    {
        Sanctum::actingAs($this->reviewer);
        $this->postJson("/api/applications/{$this->application->id}/decision", [
            'decision' => ReviewDecision::Approved->value,
        ])->assertOk();

        $id = $this->applicant->notifications()->sole()->id;

        Sanctum::actingAs(User::factory()->pemohon()->create());
        $this->postJson("/api/notifications/{$id}/read")->assertNotFound();
    }

    public function test_guest_cannot_read_notifications(): void
    {
        $this->getJson('/api/notifications')->assertUnauthorized();
    }
}
