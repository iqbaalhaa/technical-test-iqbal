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
        return $user->can(Permission::ViewAnyApplication->value)
            || $user->can(Permission::ViewOwnApplication->value);
    }

    public function view(User $user, Application $application): bool
    {
        if ($user->can(Permission::ViewAnyApplication->value)) {
            return true;
        }

        return $this->owns($user, $application) && $user->can(Permission::ViewOwnApplication->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::CreateApplication->value);
    }

    /**
     * Isi permohonan hanya boleh disunting selama masih draf atau sedang
     * diminta revisi, dan hanya oleh pemiliknya sendiri.
     */
    public function update(User $user, Application $application): bool
    {
        return $this->owns($user, $application)
            && $user->can(Permission::UpdateApplication->value)
            && $application->status->isEditableByApplicant();
    }

    /**
     * Penghapusan hanya berlaku untuk draf yang belum pernah dikirim.
     */
    public function delete(User $user, Application $application): bool
    {
        return $this->owns($user, $application)
            && $user->can(Permission::DeleteApplication->value)
            && $application->status === ApplicationStatus::Draft;
    }

    public function submit(User $user, Application $application): bool
    {
        return $this->owns($user, $application)
            && $user->can(Permission::SubmitApplication->value)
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

    private function owns(User $user, Application $application): bool
    {
        return $application->applicant_id === $user->id;
    }
}
