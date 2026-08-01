<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\ApplicationDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ApplicationDocument
 */
class ApplicationDocumentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'revision_no' => $this->revision_no,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size' => $this->size,
            'size_label' => $this->humanSize(),
            // Lokasi berkas di server sengaja tidak dibocorkan; unduhan
            // hanya dilayani melalui endpoint yang memeriksa hak akses.
            'download_url' => route('applications.documents.download', [
                'application' => $this->application_id,
                'document' => $this->id,
            ]),
            'uploaded_by' => $this->whenLoaded('uploader', fn () => [
                'id' => $this->uploader->id,
                'name' => $this->uploader->name,
            ]),
            'created_at' => $this->created_at,
        ];
    }

    private function humanSize(): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $size = (float) $this->size;
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return sprintf('%s %s', round($size, $unit === 0 ? 0 : 1), $units[$unit]);
    }
}
