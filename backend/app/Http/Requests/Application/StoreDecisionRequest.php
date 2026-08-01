<?php

declare(strict_types=1);

namespace App\Http\Requests\Application;

use App\Enums\ReviewDecision;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDecisionRequest extends FormRequest
{
    /**
     * Setiap jenis keputusan memiliki hak aksesnya sendiri, sehingga
     * kewenangan menyetujui dapat dipisahkan dari kewenangan menolak.
     */
    public function authorize(): bool
    {
        $decision = ReviewDecision::tryFrom((string) $this->string('decision'));

        if ($decision === null) {
            // Nilai yang tidak dikenal dibiarkan gugur pada tahap validasi,
            // agar pengguna menerima pesan yang menjelaskan masalahnya.
            return true;
        }

        return $this->user()->can($decision->requiredPermission()->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(ReviewDecision::values())],
            'note' => [
                // Keputusan yang merugikan pemohon wajib disertai alasan.
                Rule::requiredIf(fn (): bool => ReviewDecision::tryFrom((string) $this->string('decision'))?->requiresNote() ?? false),
                'nullable',
                'string',
                'min:5',
                'max:5000',
            ],
        ];
    }

    public function decision(): ReviewDecision
    {
        return ReviewDecision::from((string) $this->string('decision'));
    }

    public function note(): ?string
    {
        $note = trim((string) $this->string('note'));

        return $note === '' ? null : $note;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'decision' => 'keputusan',
            'note' => 'catatan penilaian',
        ];
    }
}
