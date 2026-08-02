<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Permintaan ekspor daftar permohonan ke berkas Excel.
 *
 * Pembuatan berkas dikerjakan di latar belakang, sehingga barisnya berperan
 * sebagai penanda kemajuan yang dapat ditanyakan ulang oleh pemintanya.
 */
class Export extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'status',
        'filters',
        'file_name',
        'file_path',
        'row_count',
        'error_message',
        'completed_at',
    ];

    protected $attributes = [
        'status' => ExportStatus::Pending->value,
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ExportStatus::class,
            'filters' => 'array',
            'row_count' => 'integer',
            'completed_at' => 'datetime',
        ];
    }
}
