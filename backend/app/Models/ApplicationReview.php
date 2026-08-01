<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReviewDecision;
use Database\Factories\ApplicationReviewFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan penilaian atas sebuah permohonan.
 *
 * Baris tanpa keputusan berarti catatan biasa yang ditulis penilai selama
 * memeriksa berkas; baris dengan keputusan menandai putusan resmi.
 */
class ApplicationReview extends Model
{
    /** @use HasFactory<ApplicationReviewFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'application_id',
        'reviewer_id',
        'revision_no',
        'decision',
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
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /**
     * Hanya baris yang memuat putusan resmi.
     *
     * @param  Builder<ApplicationReview>  $query
     */
    public function scopeDecisions(Builder $query): void
    {
        $query->whereNotNull('decision');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'decision' => ReviewDecision::class,
            'revision_no' => 'integer',
        ];
    }
}
