<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Models\DocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDocumentTypeRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var DocumentType $documentType */
        $documentType = $this->route('document_type');

        return [
            'code' => [
                'required',
                'string',
                'max:16',
                'alpha_dash',
                Rule::unique('document_types', 'code')->ignore($documentType->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => mb_strtoupper((string) $this->string('code'))]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'kode',
            'name' => 'nama',
            'description' => 'keterangan',
            'is_active' => 'status aktif',
        ];
    }
}
