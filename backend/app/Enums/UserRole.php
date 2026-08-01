<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Peran pengguna di dalam sistem.
 *
 * Spesifikasi menyebutkan dua peran (Pemohon dan Penilai). Peran Admin
 * ditambahkan karena pengelolaan master data tidak diberikan kepada
 * keduanya, sehingga tanpa peran ketiga kewenangan administrasi harus
 * dititipkan pada peran yang tidak seharusnya memilikinya.
 */
enum UserRole: string
{
    case Pemohon = 'pemohon';
    case Penilai = 'penilai';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Pemohon => 'Pemohon Dokumen',
            self::Penilai => 'Penilai Dokumen',
            self::Admin => 'Administrator',
        };
    }

    /**
     * Hak akses yang melekat pada peran ini.
     *
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Pemohon => [
                Permission::ViewOwnApplication,
                Permission::CreateApplication,
                Permission::UpdateApplication,
                Permission::DeleteApplication,
                Permission::SubmitApplication,
            ],
            self::Penilai => [
                Permission::ViewAnyApplication,
                Permission::ClaimReview,
                Permission::ReleaseReview,
                Permission::CommentReview,
                Permission::ApproveApplication,
                Permission::RequestRevision,
                Permission::RejectApplication,
                Permission::ViewReviewHistory,
            ],
            self::Admin => [
                Permission::ViewAnyApplication,
                Permission::ForceReleaseApplication,
                Permission::ViewReviewHistory,
                Permission::ManageUser,
                Permission::ManageDocumentType,
            ],
        };
    }

    /**
     * Peran yang boleh dipilih sendiri melalui formulir registrasi publik.
     *
     * Hanya Pemohon. Akun Penilai dan Admin diterbitkan oleh Administrator
     * melalui menu master data, karena keduanya adalah pihak internal instansi.
     */
    public static function selfRegisterable(): self
    {
        return self::Pemohon;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
