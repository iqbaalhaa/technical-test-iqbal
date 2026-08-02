<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Application;
use App\Models\User;
use App\Policies\ApplicationPolicy;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Application
 */
class ApplicationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            'code' => $this->code,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'current_revision' => $this->current_revision,
            'revision_label' => $this->current_revision === 0
                ? 'Pengajuan awal'
                : sprintf('Revisi ke-%d', $this->current_revision),

            'document_type' => new DocumentTypeResource($this->whenLoaded('documentType')),
            'applicant' => $this->whenLoaded('applicant', fn (): array => [
                'id' => $this->applicant->id,
                'name' => $this->applicant->name,
                'institution' => $this->applicant->institution,
            ]),
            'reviewer' => $this->whenLoaded('reviewer', fn (): ?array => $this->reviewer === null ? null : [
                'id' => $this->reviewer->id,
                'name' => $this->reviewer->name,
            ]),
            'documents' => ApplicationDocumentResource::collection($this->whenLoaded('documents')),
            'documents_count' => $this->whenCounted('documents'),

            'claimed_at' => $this->claimed_at,
            'submitted_at' => $this->submitted_at,
            'decided_at' => $this->decided_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Membantu frontend menentukan tombol mana yang perlu ditampilkan
            // tanpa harus menyalin ulang aturan otorisasi di sisi klien.
            'abilities' => $this->when($user !== null, fn (): array => $this->abilitiesFor($user)),
        ];
    }

    /**
     * Policy dipanggil langsung, bukan lewat $user->can().
     *
     * Aturannya tetap satu-satunya sumber kebenaran; yang dilewati hanyalah
     * penyelesaian Gate yang membangun ulang policy dan menelusuri kait
     * before/after pada setiap pemanggilan. Pada pengukuran 400 pemeriksaan,
     * jalur Gate memakan 101 ms sedangkan pemanggilan langsung 5 ms. Selisih
     * itu terasa karena daftar memeriksa empat kewenangan untuk setiap baris.
     *
     * @return array<string, bool>
     */
    private function abilitiesFor(User $user): array
    {
        $policy = app(ApplicationPolicy::class);

        return [
            'update' => $policy->update($user, $this->resource),
            'delete' => $policy->delete($user, $this->resource),
            'submit' => $policy->submit($user, $this->resource),
            'manage_documents' => $policy->manageDocuments($user, $this->resource),
            'claim' => $policy->claim($user, $this->resource),
            'release' => $policy->release($user, $this->resource),
            'force_release' => $policy->forceRelease($user, $this->resource),
            'comment' => $policy->comment($user, $this->resource),
            'decide' => $policy->decide($user, $this->resource),
        ];
    }
}
