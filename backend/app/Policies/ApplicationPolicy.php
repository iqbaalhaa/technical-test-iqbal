<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ApplicationStatus;
use App\Enums\Permission;
use App\Models\Application;
use App\Models\User;

/**
 * Aturan otorisasi permohonan.
 *
 * Kepemilikan berkas dan status permohonan diperiksa di sini, bukan di
 * controller, sehingga aturan yang sama berlaku pada setiap jalur masuk.
 */
class ApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAbility(Permission::ViewAnyApplication)
            || $user->hasAbility(Permission::ViewOwnApplication);
    }

    public function view(User $user, Application $application): bool
    {
        if ($user->hasAbility(Permission::ViewAnyApplication)) {
            return true;
        }

        return $this->owns($user, $application) && $user->hasAbility(Permission::ViewOwnApplication);
    }

    public function create(User $user): bool
    {
        return $user->hasAbility(Permission::CreateApplication);
    }

    /**
     * Isi permohonan hanya boleh disunting selama masih draf atau sedang
     * diminta revisi, dan hanya oleh pemiliknya sendiri.
     */
    public function update(User $user, Application $application): bool
    {
        return $this->owns($user, $application)
            && $user->hasAbility(Permission::UpdateApplication)
            && $application->status->isEditableByApplicant();
    }

    /**
     * Penghapusan hanya berlaku untuk draf yang belum pernah dikirim.
     */
    public function delete(User $user, Application $application): bool
    {
        return $this->owns($user, $application)
            && $user->hasAbility(Permission::DeleteApplication)
            && $application->status === ApplicationStatus::Draft;
    }

    public function submit(User $user, Application $application): bool
    {
        return $this->owns($user, $application)
            && $user->hasAbility(Permission::SubmitApplication)
            && $application->status->isEditableByApplicant();
    }

    /**
     * Berkas hanya dapat ditambah atau dihapus selama permohonan masih
     * berada di tangan pemohon.
     */
    public function manageDocuments(User $user, Application $application): bool
    {
        return $this->update($user, $application);
    }

    public function downloadDocument(User $user, Application $application): bool
    {
        return $this->view($user, $application);
    }

    /**
     * Permohonan boleh diambil bila masih berada di antrean, dan belum
     * dipegang penilai lain. Berkas revisi hanya boleh diambil kembali oleh
     * penilai yang sebelumnya menanganinya.
     */
    public function claim(User $user, Application $application): bool
    {
        if (!$user->hasAbility(Permission::ClaimReview)) {
            return false;
        }

        if ($application->status !== ApplicationStatus::Submitted) {
            return false;
        }

        return $application->reviewer_id === null || $application->reviewer_id === $user->id;
    }

    public function release(User $user, Application $application): bool
    {
        return $user->hasAbility(Permission::ReleaseReview) && $this->holds($user, $application);
    }

    /**
     * Administrator membebaskan berkas yang tertahan pada penilai yang
     * tidak lagi aktif menanganinya.
     */
    public function forceRelease(User $user, Application $application): bool
    {
        return $user->hasAbility(Permission::ForceReleaseApplication)
            && $application->status === ApplicationStatus::UnderReview;
    }

    public function comment(User $user, Application $application): bool
    {
        return $user->hasAbility(Permission::CommentReview) && $this->holds($user, $application);
    }

    /**
     * Keputusan hanya boleh diambil penilai yang sedang memegang berkas.
     * Pemeriksaan hak akses per jenis keputusan dilakukan pada request.
     */
    public function decide(User $user, Application $application): bool
    {
        return $this->holds($user, $application);
    }

    /**
     * Berkas sedang dipegang pengguna ini dan berstatus sedang dinilai.
     */
    private function holds(User $user, Application $application): bool
    {
        return $application->status === ApplicationStatus::UnderReview
            && $application->reviewer_id === $user->id;
    }

    private function owns(User $user, Application $application): bool
    {
        return $application->applicant_id === $user->id;
    }
}
