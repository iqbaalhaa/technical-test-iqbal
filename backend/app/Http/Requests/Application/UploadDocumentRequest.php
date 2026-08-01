<?php

declare(strict_types=1);

namespace App\Http\Requests\Application;

use App\Models\Application;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UploadDocumentRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                // Aturan `mimes` memeriksa isi berkas, bukan sekadar
                // ekstensi pada namanya.
                'mimes:'.implode(',', (array) config('documents.allowed_extensions')),
                'max:'.config('documents.max_size_kb'),
            ],
        ];
    }

    /**
     * Batas jumlah berkas per revisi diperiksa setelah aturan dasar lolos,
     * agar pesan galatnya tidak tercampur dengan galat format berkas.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Application $application */
            $application = $this->route('application');
            $max = (int) config('documents.max_per_revision');

            if ($application->currentDocuments()->count() >= $max) {
                $validator->errors()->add(
                    'file',
                    sprintf('Jumlah dokumen untuk satu revisi maksimal %d berkas.', $max),
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['file' => 'dokumen'];
    }
}
