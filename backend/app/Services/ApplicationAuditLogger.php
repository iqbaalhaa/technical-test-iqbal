<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\LogAction;
use App\Models\Application;
use App\Models\ApplicationLog;
use App\Models\User;

/**
 * Penulis catatan audit permohonan.
 *
 * Seluruh service yang menyentuh permohonan menulis lewat kelas ini, agar
 * bentuk barisnya seragam dan tidak ada jalur yang lupa mencatat.
 */
class ApplicationAuditLogger
{
    public function __construct(private readonly DashboardCache $dashboardCache) {}

    public function record(
        Application $application,
        ?User $actor,
        LogAction $action,
        ?string $note = null,
        ?ApplicationStatus $from = null,
        ?ApplicationStatus $to = null,
    ): ApplicationLog {
        $log = ApplicationLog::create([
            'application_id' => $application->id,
            'actor_id' => $actor?->id,
            'action' => $action,
            'from_status' => $from?->value,
            'to_status' => $to?->value,
            'revision_no' => $application->current_revision,
            'note' => $note,
        ]);

        // Setiap perubahan permohonan pasti melewati titik ini, sehingga
        // menyegarkan cache dari sini menjamin tidak ada perubahan yang
        // menyisakan ringkasan dashboard dalam keadaan usang.
        $this->dashboardCache->flush();

        return $log;
    }
}
