<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\ExportStatus;
use App\Jobs\GenerateApplicationsExport;
use App\Models\Application;
use App\Models\Export;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('documents.disk'));
    }

    public function test_requesting_an_export_is_accepted_and_queued(): void
    {
        Bus::fake();

        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->postJson('/api/exports', ['status' => ApplicationStatus::Approved->value])
            ->assertAccepted()
            ->assertJsonPath('data.status', ExportStatus::Pending->value)
            ->assertJsonPath('data.is_downloadable', false);

        Bus::assertDispatched(GenerateApplicationsExport::class);

        $this->assertDatabaseHas('exports', ['status' => ExportStatus::Pending->value]);
    }

    public function test_invalid_filter_is_rejected_before_anything_is_queued(): void
    {
        Bus::fake();

        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->postJson('/api/exports', ['status' => 'dibatalkan'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        Bus::assertNothingDispatched();
    }

    public function test_the_job_produces_a_downloadable_file(): void
    {
        $reviewer = User::factory()->penilai()->create();
        Application::factory()->count(3)->create();

        Sanctum::actingAs($reviewer);

        $id = $this->postJson('/api/exports')->assertAccepted()->json('data.id');

        $export = Export::findOrFail($id)->refresh();

        $this->assertSame(ExportStatus::Completed, $export->status);
        $this->assertSame(3, $export->row_count);
        Storage::disk(config('documents.disk'))->assertExists($export->file_path);

        $this->getJson("/api/exports/{$id}")
            ->assertOk()
            ->assertJsonPath('data.is_downloadable', true)
            ->assertJsonPath('data.row_count', 3);

        $this->get("/api/exports/{$id}/download")->assertOk()->assertDownload($export->file_name);
    }

    /**
     * Berkas ekspor harus tunduk pada batas keterlihatan pemintanya, sama
     * seperti daftar permohonan di layar.
     */
    public function test_an_applicant_export_only_covers_their_own_applications(): void
    {
        $applicant = User::factory()->pemohon()->create();
        Application::factory()->count(2)->create(['applicant_id' => $applicant->id]);
        Application::factory()->count(5)->create();

        Sanctum::actingAs($applicant);

        $id = $this->postJson('/api/exports')->assertAccepted()->json('data.id');

        $this->assertSame(2, Export::findOrFail($id)->row_count);
    }

    public function test_filters_are_applied_to_the_exported_rows(): void
    {
        $reviewer = User::factory()->penilai()->create();
        Application::factory()->count(4)->create();
        Application::factory()->count(2)->approved($reviewer)->create();

        Sanctum::actingAs($reviewer);

        $id = $this->postJson('/api/exports', ['status' => ApplicationStatus::Approved->value])
            ->assertAccepted()
            ->json('data.id');

        $this->assertSame(2, Export::findOrFail($id)->row_count);
    }

    public function test_an_export_belonging_to_someone_else_is_not_reachable(): void
    {
        $export = Export::create(['user_id' => User::factory()->penilai()->create()->id]);

        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->getJson("/api/exports/{$export->id}")->assertNotFound();
        $this->getJson("/api/exports/{$export->id}/download")->assertNotFound();
    }

    public function test_a_pending_export_cannot_be_downloaded_yet(): void
    {
        $user = User::factory()->penilai()->create();
        $export = Export::create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $this->getJson("/api/exports/{$export->id}/download")->assertConflict();
    }

    public function test_application_detail_is_printed_to_pdf(): void
    {
        $applicant = User::factory()->pemohon()->create();
        $application = Application::factory()->create(['applicant_id' => $applicant->id]);

        Sanctum::actingAs($applicant);

        $response = $this->get("/api/applications/{$application->id}/pdf")->assertOk();

        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());

        // Isi halaman terkompresi di dalam berkas, sehingga yang dapat
        // diperiksa sebagai teks hanyalah judul dokumen pada metadatanya.
        $title = bin2hex(mb_convert_encoding('Permohonan '.$application->code, 'UTF-16BE'));
        $this->assertStringContainsString($title, bin2hex($response->getContent()));
    }

    public function test_a_stranger_cannot_print_someone_elses_application(): void
    {
        $application = Application::factory()->create();

        Sanctum::actingAs(User::factory()->pemohon()->create());

        $this->getJson("/api/applications/{$application->id}/pdf")->assertForbidden();
    }

    public function test_guest_cannot_request_an_export(): void
    {
        $this->postJson('/api/exports')->assertUnauthorized();
    }
}
