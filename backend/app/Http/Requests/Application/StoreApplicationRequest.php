<?php

declare(strict_types=1);

namespace App\Http\Requests\Application;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApplicationRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'document_type_id' => [
                'required',
                'integer',
                // Jenis dokumen yang sudah tidak dilayani tidak boleh dipilih
                // untuk permohonan baru.
                Rule::exists('document_types', 'id')->where('is_active', true),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'document_type_id' => 'jenis dokumen',
            'title' => 'judul permohonan',
            'description' => 'uraian',
        ];
    }
}
