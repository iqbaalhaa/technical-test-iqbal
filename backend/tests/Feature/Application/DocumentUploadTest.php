<?php

declare(strict_types=1);

namespace Tests\Feature\Application;

use App\Enums\LogAction;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    private User $applicant;

    private Application $application;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('documents.disk'));

        $this->applicant = User::factory()->pemohon()->create();
        $this->application = Application::factory()->create(['applicant_id' => $this->applicant->id]);
    }

    public function test_a_pdf_is_stored_on_the_private_disk_and_recorded(): void
    {
        Sanctum::actingAs($this->applicant);

        $this->postJson("/api/applications/{$this->application->id}/documents", [
            'file' => UploadedFile::fake()->create('surat-permohonan.pdf', 200, 'application/pdf'),
        ])
            ->assertCreated()
            ->assertJsonPath('data.original_name', 'surat-permohonan.pdf')
            ->assertJsonStructure(['data' => ['id', 'size_label', 'download_url']]);

        $document = ApplicationDocument::sole();

        Storage::disk(config('documents.disk'))->assertExists($document->path);

        // Nama berkas kiriman pengguna tidak boleh ikut menentukan lokasi
        // penyimpanan di server.
        $this->assertStringNotContainsString('surat-permohonan', $document->path);
        $this->assertSame(64, strlen($document->checksum));

        $this->assertDatabaseHas('application_logs', [
            'application_id' => $this->application->id,
            'action' => LogAction::DocumentUploaded->value,
        ]);
    }

    /**
     * Validasi menerima berkas berdasarkan isinya, sehingga isi PDF yang
     * dinamai menyesatkan tetap lolos. Nama tampilannya harus diselaraskan
     * dengan jenis isi yang sesungguhnya.
     */
    public function test_misleading_file_name_is_corrected_to_the_real_type(): void
    {
        Sanctum::actingAs($this->applicant);

        $this->postJson("/api/applications/{$this->application->id}/documents", [
            'file' => UploadedFile::fake()->create('laporan.exe', 100, 'application/pdf'),
        ])
            ->assertCreated()
            ->assertJsonPath('data.original_name', 'laporan.pdf');
    }

    public function test_path_separators_in_the_file_name_are_stripped(): void
    {
        Sanctum::actingAs($this->applicant);

        $this->postJson("/api/applications/{$this->application->id}/documents", [
            'file' => UploadedFile::fake()->create('../../etc/passwd.pdf', 100, 'application/pdf'),
        ])->assertCreated();

        $name = ApplicationDocument::sole()->original_name;

        $this->assertStringNotContainsString('/', $name);
        $this->assertStringNotContainsString('..', $name);
    }

    public function test_disallowed_file_type_is_rejected(): void
    {
        Sanctum::actingAs($this->applicant);

        $this->postJson("/api/applications/{$this->application->id}/documents", [
            'file' => UploadedFile::fake()->create('skrip-berbahaya.exe', 10),
        ])->assertUnprocessable()->assertJsonValidationErrors('file');

        $this->assertSame(0, ApplicationDocument::count());
    }

    public function test_oversized_file_is_rejected(): void
    {
        Sanctum::actingAs($this->applicant);

        $tooLarge = (int) config('documents.max_size_kb') + 1;

        $this->postJson("/api/applications/{$this->application->id}/documents", [
            'file' => UploadedFile::fake()->create('besar.pdf', $tooLarge, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonValidationErrors('file');
    }

    public function test_document_count_per_revision_is_capped(): void
    {
        $max = (int) config('documents.max_per_revision');
        ApplicationDocument::factory()->count($max)->create([
            'application_id' => $this->application->id,
            'revision_no' => 0,
            'uploaded_by' => $this->applicant->id,
        ]);

        Sanctum::actingAs($this->applicant);

        $this->postJson("/api/applications/{$this->application->id}/documents", [
            'file' => UploadedFile::fake()->create('kelebihan.pdf', 50, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonValidationErrors('file');
    }

    public function test_owner_can_delete_a_document_while_the_draft_is_editable(): void
    {
        Sanctum::actingAs($this->applicant);

        $id = $this->postJson("/api/applications/{$this->application->id}/documents", [
            'file' => UploadedFile::fake()->create('lampiran.pdf', 50, 'application/pdf'),
        ])->json('data.id');

        $path = ApplicationDocument::findOrFail($id)->path;

        $this->deleteJson("/api/applications/{$this->application->id}/documents/{$id}")->assertOk();

        Storage::disk(config('documents.disk'))->assertMissing($path);
        $this->assertDatabaseMissing('application_documents', ['id' => $id]);
    }

    public function test_documents_cannot_be_uploaded_after_submission(): void
    {
        $submitted = Application::factory()->submitted()->create(['applicant_id' => $this->applicant->id]);
        Sanctum::actingAs($this->applicant);

        $this->postJson("/api/applications/{$submitted->id}/documents", [
            'file' => UploadedFile::fake()->create('susulan.pdf', 50, 'application/pdf'),
        ])->assertForbidden();
    }

    public function test_another_applicant_cannot_upload_to_someone_elses_application(): void
    {
        Sanctum::actingAs(User::factory()->pemohon()->create());

        $this->postJson("/api/applications/{$this->application->id}/documents", [
            'file' => UploadedFile::fake()->create('titipan.pdf', 50, 'application/pdf'),
        ])->assertForbidden();
    }

    public function test_reviewer_may_download_but_stranger_may_not(): void
    {
        Sanctum::actingAs($this->applicant);
        $id = $this->postJson("/api/applications/{$this->application->id}/documents", [
            'file' => UploadedFile::fake()->create('lampiran.pdf', 50, 'application/pdf'),
        ])->json('data.id');

        $url = "/api/applications/{$this->application->id}/documents/{$id}/download";

        Sanctum::actingAs(User::factory()->penilai()->create());
        $this->get($url)->assertOk()->assertDownload('lampiran.pdf');

        Sanctum::actingAs(User::factory()->pemohon()->create());
        $this->getJson($url)->assertForbidden();
    }

    /**
     * Identitas permohonan dan dokumen pada alamat rute harus cocok, agar
     * berkas milik permohonan lain tidak dapat diintip dengan menukar id.
     */
    public function test_document_from_another_application_returns_not_found(): void
    {
        $otherDocument = ApplicationDocument::factory()->create();

        Sanctum::actingAs($this->applicant);

        $this->getJson("/api/applications/{$this->application->id}/documents/{$otherDocument->id}/download")
            ->assertNotFound();
    }
}
