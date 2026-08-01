<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\ApplicationReview;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ApplicationReview
 */
class ApplicationReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'application_id' => $this->application_id,
            'revision_no' => $this->revision_no,
            'decision' => $this->decision?->value,
            'decision_label' => $this->decision?->label(),
            'note' => $this->note,
            'reviewer' => $this->whenLoaded('reviewer', fn (): array => [
                'id' => $this->reviewer->id,
                'name' => $this->reviewer->name,
            ]),
            'application' => $this->whenLoaded('application', fn (): array => [
                'id' => $this->application->id,
                'code' => $this->application->code,
                'title' => $this->application->title,
            ]),
            'created_at' => $this->created_at,
        ];
    }
}
