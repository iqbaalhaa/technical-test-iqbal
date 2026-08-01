<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Status permohonan beserta aturan perpindahannya.
 *
 * Enum ini adalah satu-satunya tempat aturan transisi dituliskan. Service
 * yang mengubah status wajib bertanya ke sini terlebih dahulu, sehingga
 * tidak ada jalur yang bisa memindahkan permohonan ke status yang tidak sah.
 */
enum ApplicationStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case RevisionRequested = 'revision_requested';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Menunggu Penilaian',
            self::UnderReview => 'Sedang Dinilai',
            self::RevisionRequested => 'Perlu Revisi',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }

    /**
     * Status berikutnya yang sah dari status ini.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted],
            // Diambil penilai dari antrean bersama.
            self::Submitted => [self::UnderReview],
            self::UnderReview => [self::Approved, self::Rejected, self::RevisionRequested, self::Submitted],
            // Pemohon memperbaiki lalu mengirim ulang.
            self::RevisionRequested => [self::Submitted],
            self::Approved, self::Rejected => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    /**
     * Status yang isinya masih boleh disunting pemohon.
     */
    public function isEditableByApplicant(): bool
    {
        return in_array($this, [self::Draft, self::RevisionRequested], true);
    }

    /**
     * Status akhir yang tidak dapat berubah lagi.
     */
    public function isFinal(): bool
    {
        return in_array($this, [self::Approved, self::Rejected], true);
    }

    /**
     * Status yang tampil pada antrean kerja penilai.
     */
    public function isOnReviewerQueue(): bool
    {
        return in_array($this, [self::Submitted, self::UnderReview], true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
