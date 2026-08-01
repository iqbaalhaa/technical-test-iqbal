<?php

declare(strict_types=1);

namespace App\Http\Requests\Export;

use App\Enums\ApplicationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExportRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in(ApplicationStatus::values())],
            'document_type_id' => ['nullable', 'integer', 'exists:document_types,id'],
            'reviewer_id' => ['nullable', 'integer', 'exists:users,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'q' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Penyaring yang benar-benar diisi saja yang disimpan, agar baris
     * permintaan ekspor tidak dipenuhi nilai kosong.
     *
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return array_filter($this->validated(), fn ($value): bool => $value !== null && $value !== '');
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => 'status',
            'document_type_id' => 'jenis dokumen',
            'reviewer_id' => 'penilai',
            'from' => 'tanggal awal',
            'to' => 'tanggal akhir',
        ];
    }
}
