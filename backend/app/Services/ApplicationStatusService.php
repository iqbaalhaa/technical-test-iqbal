<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\LogAction;
use App\Exceptions\ApplicationStatusException;
use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu perubahan status permohonan.
 *
 * Tidak ada controller maupun model yang boleh menulis kolom status secara
 * langsung. Dengan demikian setiap perpindahan dijamin diperiksa keabsahannya
 * dan selalu meninggalkan jejak pada log audit.
 */
class ApplicationStatusService
{
    public function __construct(private readonly ApplicationAuditLogger $logger) {}

    /**
     * Mengirim permohonan ke antrean penilaian.
     *
     * Berlaku untuk pengiriman pertama maupun pengiriman ulang setelah
     * pemohon memperbaiki berkas yang diminta revisi.
     */
    public function submit(Application $application, User $actor): Application
    {
        if ($application->currentDocuments()->doesntExist()) {
            throw ApplicationStatusException::because(
                'Permohonan belum memiliki dokumen. Unggah minimal satu dokumen sebelum mengirim.',
            );
        }

        $isResubmission = $application->status === ApplicationStatus::RevisionRequested;

        return $this->transition(
            application: $application,
            to: ApplicationStatus::Submitted,
            actor: $actor,
            action: LogAction::Submitted,
            note: $isResubmission
                ? sprintf('Perbaikan revisi ke-%d dikirim ulang.', $application->current_revision)
                : null,
            attributes: ['submitted_at' => now()],
        );
    }

    /**
     * Memindahkan permohonan ke status berikutnya.
     *
     * @param  array<string, mixed>  $attributes  Kolom lain yang ikut diperbarui.
     *
     * @throws ApplicationStatusException bila perpindahan tidak sah
     */
    public function transition(
        Application $application,
        ApplicationStatus $to,
        User $actor,
        LogAction $action,
        ?string $note = null,
        array $attributes = [],
    ): Application {
        $from = $application->status;

        if (!$from->canTransitionTo($to)) {
            throw ApplicationStatusException::invalidTransition($from, $to);
        }

        return DB::transaction(function () use ($application, $from, $to, $actor, $action, $note, $attributes): Application {
            $application->fill([...$attributes, 'status' => $to])->save();

            $this->logger->record(
                application: $application,
                actor: $actor,
                action: $action,
                note: $note,
                from: $from,
                to: $to,
            );

            return $application;
        });
    }
}
