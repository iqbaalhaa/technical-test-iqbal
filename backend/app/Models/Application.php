<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ApplicationStatus;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory;

    /**
     * Nilai bawaan disebutkan di model, bukan hanya di skema basis data,
     * agar instance yang baru dibuat sudah bernilai benar sebelum dibaca
     * ulang dari basis data.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ApplicationStatus::Draft->value,
        'current_revision' => 0,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'applicant_id',
        'document_type_id',
        'title',
        'description',
        'status',
        'current_revision',
        'reviewer_id',
        'claimed_at',
        'submitted_at',
        'decided_at',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /**
     * Penilai yang memegang berkas ini, bila sudah diambil dari antrean.
     *
     * @return BelongsTo<DocumentType, $this>
     */
    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    /**
     * @return HasMany<ApplicationDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    /**
     * Berkas yang menyertai revisi yang sedang berjalan.
     *
     * @return HasMany<ApplicationDocument, $this>
     */
    public function currentDocuments(): HasMany
    {
        return $this->documents()->where('revision_no', $this->current_revision);
    }

    /**
     * @return HasMany<ApplicationLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(ApplicationLog::class);
    }

    /**
     * @return HasMany<ApplicationReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(ApplicationReview::class);
    }

    /**
     * Permohonan yang menunggu di antrean bersama dan belum dipegang
     * penilai mana pun.
     *
     * @param  Builder<Application>  $query
     */
    public function scopeOpenQueue(Builder $query): void
    {
        $query->where('status', ApplicationStatus::Submitted->value)->whereNull('reviewer_id');
    }

    /**
     * Permohonan yang berada di meja seorang penilai, termasuk berkas yang
     * dikembalikan untuk revisi dan sedang menunggu perbaikan pemohon.
     *
     * @param  Builder<Application>  $query
     */
    public function scopeAssignedTo(Builder $query, User $reviewer): void
    {
        $query->where('reviewer_id', $reviewer->id);
    }

    /**
     * Membatasi kueri pada permohonan milik seorang pemohon.
     *
     * @param  Builder<Application>  $query
     */
    public function scopeOwnedBy(Builder $query, User $user): void
    {
        $query->where('applicant_id', $user->id);
    }

    /**
     * @param  Builder<Application>  $query
     * @param  list<ApplicationStatus>  $statuses
     */
    public function scopeWithStatus(Builder $query, array $statuses): void
    {
        $query->whereIn('status', array_column($statuses, 'value'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'current_revision' => 'integer',
            'claimed_at' => 'datetime',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }
}
