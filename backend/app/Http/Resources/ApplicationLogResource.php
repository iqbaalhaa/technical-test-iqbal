<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\ApplicationStatus;
use App\Models\ApplicationLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ApplicationLog
 */
class ApplicationLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $from = $this->from_status === null ? null : ApplicationStatus::from($this->from_status);
        $to = $this->to_status === null ? null : ApplicationStatus::from($this->to_status);

        return [
            'id' => $this->id,
            'action' => $this->action->value,
            'action_label' => $this->action->label(),
            'from_status' => $from?->value,
            'from_status_label' => $from?->label(),
            'to_status' => $to?->value,
            'to_status_label' => $to?->label(),
            'revision_no' => $this->revision_no,
            'note' => $this->note,
            // Pelaku dapat kosong bila akunnya telah dihapus; barisnya sendiri
            // tetap dipertahankan sebagai catatan audit.
            'actor' => $this->whenLoaded('actor', fn (): ?array => $this->actor === null ? null : [
                'id' => $this->actor->id,
                'name' => $this->actor->name,
            ]),
            'created_at' => $this->created_at,
        ];
    }
}
