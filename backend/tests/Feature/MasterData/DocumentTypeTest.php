<?php

declare(strict_types=1);

namespace Tests\Feature\MasterData;

use App\Models\Application;
use App\Models\DocumentType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DocumentTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_list_document_types(): void
    {
        DocumentType::factory()->count(3)->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/master/document-types')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => [['id', 'code', 'name', 'is_active']], 'meta' => ['total']]);
    }

    public function test_administrator_can_create_a_document_type(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/master/document-types', [
            'code' => 'sko',
            'name' => 'Sertifikat Kelayakan Operasi',
            'description' => 'Pernyataan kelayakan operasi.',
        ])
            ->assertCreated()
            // Kode selalu disimpan dalam huruf kapital.
            ->assertJsonPath('data.code', 'SKO');

        $this->assertDatabaseHas('document_types', ['code' => 'SKO', 'is_active' => true]);
    }

    public function test_administrator_can_update_and_deactivate_a_document_type(): void
    {
        $type = DocumentType::factory()->create(['code' => 'SKO']);
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->putJson("/api/master/document-types/{$type->id}", [
            'code' => 'SKO',
            'name' => 'Sertifikat Kelayakan Operasi',
            'is_active' => false,
        ])->assertOk()->assertJsonPath('data.is_active', false);
    }

    public function test_administrator_can_delete_a_document_type(): void
    {
        $type = DocumentType::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->deleteJson("/api/master/document-types/{$type->id}")->assertOk();

        $this->assertDatabaseMissing('document_types', ['id' => $type->id]);
    }

    /**
     * Penghapusan harus ditolak dengan penjelasan, bukan dengan galat
     * batasan kunci asing yang tidak dapat dibaca pengguna.
     */
    public function test_a_document_type_used_by_an_application_cannot_be_deleted(): void
    {
        $type = DocumentType::factory()->create();
        Application::factory()->create(['document_type_id' => $type->id]);

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->deleteJson("/api/master/document-types/{$type->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('document_type');

        $this->assertDatabaseHas('document_types', ['id' => $type->id]);
    }

    public function test_duplicate_code_is_rejected(): void
    {
        DocumentType::factory()->create(['code' => 'SKO']);
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/master/document-types', [
            'code' => 'SKO',
            'name' => 'Duplikat',
        ])->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    public function test_reviewer_cannot_manage_document_types(): void
    {
        $type = DocumentType::factory()->create();
        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->getJson('/api/master/document-types')->assertForbidden();
        $this->postJson('/api/master/document-types', ['code' => 'ABC', 'name' => 'Coba'])->assertForbidden();
        $this->deleteJson("/api/master/document-types/{$type->id}")->assertForbidden();
    }

    public function test_applicant_cannot_manage_document_types(): void
    {
        Sanctum::actingAs(User::factory()->pemohon()->create());

        $this->getJson('/api/master/document-types')->assertForbidden();
    }

    public function test_guest_cannot_manage_document_types(): void
    {
        $this->getJson('/api/master/document-types')->assertUnauthorized();
    }

    /**
     * Pemohon tetap perlu membaca daftar jenis dokumen untuk mengisi
     * formulir permohonan, namun hanya yang masih aktif.
     */
    public function test_reference_endpoint_returns_only_active_types_to_any_authenticated_user(): void
    {
        DocumentType::factory()->create(['name' => 'Masih Dilayani']);
        DocumentType::factory()->inactive()->create(['name' => 'Sudah Ditutup']);

        Sanctum::actingAs(User::factory()->pemohon()->create());

        $this->getJson('/api/references/document-types')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Masih Dilayani');
    }
}
