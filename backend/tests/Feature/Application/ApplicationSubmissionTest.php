<?php

declare(strict_types=1);

namespace Tests\Feature\Application;

use App\Enums\ApplicationStatus;
use App\Enums\LogAction;
use App\Models\Application;
use App\Models\DocumentType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApplicationSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private User $applicant;

    private DocumentType $type;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('documents.disk'));

        $this->applicant = User::factory()->pemohon()->create();
        $this->type = DocumentType::factory()->create(['code' => 'SKO']);
    }

    public function test_applicant_creates_a_draft_with_a_generated_code(): void
    {
        Sanctum::actingAs($this->applicant);

        $response = $this->postJson('/api/applications', [
            'document_type_id' => $this->type->id,
            'title' => 'Permohonan kelayakan operasi gudang',
            'description' => 'Gudang penyimpanan bahan baku.',
        ])->assertCreated()->assertJsonPath('data.status', ApplicationStatus::Draft->value);

        $code = $response->json('data.code');
        $this->assertMatchesRegularExpression('/^SKO-\d{4}-\d{6}$/', $code);

        $this->assertDatabaseHas('application_logs', [
            'application_id' => $response->json('data.id'),
            'action' => LogAction::Created->value,
        ]);
    }

    public function test_inactive_document_type_cannot_be_chosen(): void
    {
        $inactive = DocumentType::factory()->inactive()->create();
        Sanctum::actingAs($this->applicant);

        $this->postJson('/api/applications', [
            'document_type_id' => $inactive->id,
            'title' => 'Permohonan',
        ])->assertUnprocessable()->assertJsonValidationErrors('document_type_id');
    }

    public function test_applicant_only_sees_their_own_applications(): void
    {
        Application::factory()->count(2)->create(['applicant_id' => $this->applicant->id]);
        Application::factory()->count(3)->create();

        Sanctum::actingAs($this->applicant);

        $this->getJson('/api/applications')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_reviewer_sees_every_application(): void
    {
        Application::factory()->count(4)->create();
        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->getJson('/api/applications')->assertOk()->assertJsonCount(4, 'data');
    }

    public function test_applicant_cannot_open_someone_elses_application(): void
    {
        $other = Application::factory()->create();
        Sanctum::actingAs($this->applicant);

        $this->getJson("/api/applications/{$other->id}")->assertForbidden();
    }

    public function test_draft_can_be_updated_by_its_owner(): void
    {
        $application = Application::factory()->create(['applicant_id' => $this->applicant->id]);
        Sanctum::actingAs($this->applicant);

        $this->putJson("/api/applications/{$application->id}", [
            'document_type_id' => $this->type->id,
            'title' => 'Judul yang diperbaiki',
        ])->assertOk()->assertJsonPath('data.title', 'Judul yang diperbaiki');
    }

    /**
     * Penguncian penyuntingan harus berlaku di sisi server, bukan sekadar
     * dengan menyembunyikan tombol pada antarmuka.
     */
    public function test_submitted_application_can_no_longer_be_edited(): void
    {
        $application = Application::factory()->submitted()->create(['applicant_id' => $this->applicant->id]);
        Sanctum::actingAs($this->applicant);

        $this->putJson("/api/applications/{$application->id}", [
            'document_type_id' => $this->type->id,
            'title' => 'Menyelundupkan perubahan',
        ])->assertForbidden();

        $this->assertNotSame('Menyelundupkan perubahan', $application->refresh()->title);
    }

    public function test_only_a_draft_can_be_deleted(): void
    {
        $draft = Application::factory()->create(['applicant_id' => $this->applicant->id]);
        $submitted = Application::factory()->submitted()->create(['applicant_id' => $this->applicant->id]);

        Sanctum::actingAs($this->applicant);

        $this->deleteJson("/api/applications/{$draft->id}")->assertOk();
        $this->deleteJson("/api/applications/{$submitted->id}")->assertForbidden();
    }

    public function test_application_without_documents_cannot_be_submitted(): void
    {
        $application = Application::factory()->create(['applicant_id' => $this->applicant->id]);
        Sanctum::actingAs($this->applicant);

        $this->postJson("/api/applications/{$application->id}/submit")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertSame(ApplicationStatus::Draft, $application->refresh()->status);
    }

    public function test_application_with_documents_is_submitted_and_logged(): void
    {
        $application = Application::factory()->create(['applicant_id' => $this->applicant->id]);
        Sanctum::actingAs($this->applicant);

        $this->postJson("/api/applications/{$application->id}/documents", [
            'file' => UploadedFile::fake()->create('berkas.pdf', 120, 'application/pdf'),
        ])->assertCreated();

        $this->postJson("/api/applications/{$application->id}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', ApplicationStatus::Submitted->value);

        $application->refresh();
        $this->assertNotNull($application->submitted_at);

        $this->assertDatabaseHas('application_logs', [
            'application_id' => $application->id,
            'action' => LogAction::Submitted->value,
            'from_status' => ApplicationStatus::Draft->value,
            'to_status' => ApplicationStatus::Submitted->value,
        ]);
    }

    public function test_reviewer_cannot_create_an_application(): void
    {
        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->postJson('/api/applications', [
            'document_type_id' => $this->type->id,
            'title' => 'Permohonan oleh penilai',
        ])->assertForbidden();
    }

    public function test_guest_cannot_reach_applications(): void
    {
        $this->getJson('/api/applications')->assertUnauthorized();
    }
}
