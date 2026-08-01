<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Tiga kemungkinan keputusan penilai atas sebuah permohonan.
 *
 * Pemetaan keputusan ke status permohonan dan ke jenis catatan audit
 * dituliskan di sini, sehingga penambahan keputusan baru cukup disentuh
 * pada satu berkas.
 */
enum ReviewDecision: string
{
    case Approved = 'approved';
    case RevisionRequested = 'revision_requested';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Approved => 'Disetujui',
            self::RevisionRequested => 'Perlu Revisi',
            self::Rejected => 'Ditolak',
        };
    }

    public function toStatus(): ApplicationStatus
    {
        return match ($this) {
            self::Approved => ApplicationStatus::Approved,
            self::RevisionRequested => ApplicationStatus::RevisionRequested,
            self::Rejected => ApplicationStatus::Rejected,
        };
    }

    public function toLogAction(): LogAction
    {
        return match ($this) {
            self::Approved => LogAction::Approved,
            self::RevisionRequested => LogAction::RevisionRequested,
            self::Rejected => LogAction::Rejected,
        };
    }

    /**
     * Hak akses yang harus dimiliki penilai untuk mengambil keputusan ini.
     */
    public function requiredPermission(): Permission
    {
        return match ($this) {
            self::Approved => Permission::ApproveApplication,
            self::RevisionRequested => Permission::RequestRevision,
            self::Rejected => Permission::RejectApplication,
        };
    }

    /**
     * Keputusan yang merugikan pemohon wajib disertai alasan tertulis.
     */
    public function requiresNote(): bool
    {
        return $this !== self::Approved;
    }

    /**
     * Keputusan yang mengakhiri proses permohonan.
     */
    public function isFinal(): bool
    {
        return $this !== self::RevisionRequested;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
