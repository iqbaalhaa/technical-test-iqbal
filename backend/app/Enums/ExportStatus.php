<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Tahapan pemrosesan sebuah permintaan ekspor.
 */
enum ExportStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Diproses',
            self::Processing => 'Sedang Diproses',
            self::Completed => 'Selesai',
            self::Failed => 'Gagal',
        };
    }

    public function isDownloadable(): bool
    {
        return $this === self::Completed;
    }
}
