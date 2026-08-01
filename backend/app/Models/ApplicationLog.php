<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LogAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan audit permohonan.
 *
 * Baris pada tabel ini hanya pernah ditambahkan, tidak pernah diperbarui
 * maupun dihapus, sehingga kolom updated_at tidak diperlukan.
 */
class ApplicationLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'application_id',
        'actor_id',
        'action',
        'from_status',
        'to_status',
        'revision_no',
        'note',
    ];

    /**
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => LogAction::class,
            'revision_no' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
