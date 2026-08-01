<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;
use App\Notifications\ApplicationStatusChanged;

/**
 * Penentu penerima pemberitahuan perubahan status.
 *
 * Aturan "siapa yang perlu diberi tahu" dikumpulkan di satu tempat agar
 * mudah ditelusuri, dan agar service transisi status tidak ikut memikul
 * urusan penyampaian pesan.
 */
class ApplicationNotifier
{
    public function statusChanged(
        Application $application,
        ApplicationStatus $status,
        User $actor,
        ?string $note = null,
    ): void {
        $recipient = $this->recipientFor($application, $status);

        // Pelaku perubahan tidak perlu diberi tahu atas tindakannya sendiri.
        if ($recipient === null || $recipient->is($actor)) {
            return;
        }

        $recipient->notify(new ApplicationStatusChanged($application, $status, $note));
    }

    /**
     * Keputusan penilaian ditujukan kepada pemohon, sedangkan pengiriman
     * ulang hasil perbaikan ditujukan kepada penilai yang menanganinya.
     * Perpindahan lain tidak menghasilkan pemberitahuan karena sudah
     * terlihat langsung pada antrean maupun daftar permohonan.
     */
    private function recipientFor(Application $application, ApplicationStatus $status): ?User
    {
        return match ($status) {
            ApplicationStatus::Submitted => $application->reviewer,
            ApplicationStatus::RevisionRequested,
            ApplicationStatus::Approved,
            ApplicationStatus::Rejected => $application->applicant,
            default => null,
        };
    }
}
