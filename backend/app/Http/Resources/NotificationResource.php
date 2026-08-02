<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;

/**
 * @mixin DatabaseNotification
 */
class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var array<string, mixed> $payload */
        $payload = $this->data;

        return [
            'id' => $this->id,
            'title' => $payload['title'] ?? null,
            'body' => $payload['body'] ?? null,
            'note' => $payload['note'] ?? null,
            'application_id' => $payload['application_id'] ?? null,
            'application_code' => $payload['application_code'] ?? null,
            'status' => $payload['status'] ?? null,
            'status_label' => $payload['status_label'] ?? null,
            'is_read' => $this->read_at !== null,
            'read_at' => $this->read_at,
            'created_at' => $this->created_at,
        ];
    }
}
