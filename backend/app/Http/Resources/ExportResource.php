<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Export;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Export
 */
class ExportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'filters' => $this->filters,
            'file_name' => $this->file_name,
            'row_count' => $this->row_count,
            'error_message' => $this->error_message,
            'is_downloadable' => $this->status->isDownloadable(),
            'download_url' => $this->when(
                $this->status->isDownloadable(),
                fn (): string => route('exports.download', ['export' => $this->id]),
            ),
            'completed_at' => $this->completed_at,
            'created_at' => $this->created_at,
        ];
    }
}
