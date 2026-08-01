<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Jenis kejadian yang dicatat pada log audit permohonan.
 */
enum LogAction: string
{
    case Created = 'created';
    case Updated = 'updated';
    case DocumentUploaded = 'document_uploaded';
    case DocumentRemoved = 'document_removed';
    case Submitted = 'submitted';
    case Claimed = 'claimed';
    case Released = 'released';
    case Commented = 'commented';
    case Approved = 'approved';
    case RevisionRequested = 'revision_requested';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Permohonan dibuat',
            self::Updated => 'Permohonan diperbarui',
            self::DocumentUploaded => 'Dokumen diunggah',
            self::DocumentRemoved => 'Dokumen dihapus',
            self::Submitted => 'Permohonan dikirim untuk dinilai',
            self::Claimed => 'Permohonan diambil penilai',
            self::Released => 'Permohonan dilepas kembali ke antrean',
            self::Commented => 'Catatan penilaian ditambahkan',
            self::Approved => 'Permohonan disetujui',
            self::RevisionRequested => 'Revisi diminta kepada pemohon',
            self::Rejected => 'Permohonan ditolak',
        };
    }
}
