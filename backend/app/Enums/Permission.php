<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Daftar hak akses yang dikenal sistem.
 *
 * Nilai enum inilah yang disimpan sebagai nama permission pada Spatie
 * Permission, sehingga tidak ada nama hak akses yang ditulis sebagai
 * teks bebas di dalam controller maupun policy.
 */
enum Permission: string
{
    // Permohonan
    case ViewOwnApplication = 'applications.view-own';
    case ViewAnyApplication = 'applications.view-any';
    case CreateApplication = 'applications.create';
    case UpdateApplication = 'applications.update';
    case DeleteApplication = 'applications.delete';
    case SubmitApplication = 'applications.submit';
    case ForceReleaseApplication = 'applications.force-release';

    // Penilaian
    case ClaimReview = 'reviews.claim';
    case ReleaseReview = 'reviews.release';
    case CommentReview = 'reviews.comment';
    case ApproveApplication = 'reviews.approve';
    case RequestRevision = 'reviews.request-revision';
    case RejectApplication = 'reviews.reject';
    case ViewReviewHistory = 'reviews.view-history';

    // Master data
    case ManageUser = 'users.manage';
    case ManageDocumentType = 'document-types.manage';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
