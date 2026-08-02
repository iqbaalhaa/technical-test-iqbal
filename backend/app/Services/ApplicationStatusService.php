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
 * langsung. Dengan demikian setiap perpindahan dijamin diperiksa keabsahannya,
 * selalu meninggalkan jejak pada log audit, dan selalu memberi tahu pihak
 * yang berkepentingan.
 */
class ApplicationStatusService
{
    public function __construct(
        private readonly ApplicationAuditLogger $logger,
        private readonly ApplicationNotifier $notifier,
    ) {}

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
     * Mengambil permohonan dari antrean untuk dinilai.
     *
     * Pengambilan dikerjakan sebagai satu pembaruan bersyarat di level SQL,
     * bukan dengan membaca lalu menulis. Bila dua penilai menekan tombol pada
     * saat bersamaan, hanya satu pembaruan yang menemukan baris yang cocok,
     * dan yang lain menerima penolakan alih-alih sama-sama merasa memegang
     * berkas yang sama.
     */
    public function claim(Application $application, User $reviewer): Application
    {
        return DB::transaction(function () use ($application, $reviewer): Application {
            $claimed = Application::query()
                ->whereKey($application->id)
                ->where('status', ApplicationStatus::Submitted->value)
                // Berkas yang belum dipegang siapa pun, atau berkas revisi
                // yang memang dikembalikan kepada penilai ini.
                ->where(fn ($query) => $query->whereNull('reviewer_id')->orWhere('reviewer_id', $reviewer->id))
                ->update([
                    'status' => ApplicationStatus::UnderReview->value,
                    'reviewer_id' => $reviewer->id,
                    'claimed_at' => now(),
                    'updated_at' => now(),
                ]);

            if ($claimed === 0) {
                throw ApplicationStatusException::because(
                    'Permohonan ini sedang dinilai oleh penilai lain atau sudah tidak berada di antrean.',
                );
            }

            $application->refresh();

            $this->logger->record(
                application: $application,
                actor: $reviewer,
                action: LogAction::Claimed,
                from: ApplicationStatus::Submitted,
                to: ApplicationStatus::UnderReview,
            );

            return $application;
        });
    }

    /**
     * Mengembalikan permohonan ke antrean bersama tanpa keputusan.
     *
     * Dipakai penilai yang membatalkan pengambilannya, dan oleh administrator
     * untuk membebaskan berkas yang tertahan pada penilai yang tidak aktif.
     */
    public function release(Application $application, User $actor, ?string $note = null): Application
    {
        return $this->transition(
            application: $application,
            to: ApplicationStatus::Submitted,
            actor: $actor,
            action: LogAction::Released,
            note: $note,
            attributes: ['reviewer_id' => null, 'claimed_at' => null],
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

        $application = DB::transaction(function () use ($application, $from, $to, $actor, $action, $note, $attributes): Application {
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

        // Pemberitahuan dikirim setelah transaksi berhasil disimpan, agar
        // tidak ada pesan yang terlanjur terkirim untuk perubahan yang
        // ternyata dibatalkan.
        $this->notifier->statusChanged($application, $to, $actor, $note);

        return $application;
    }
}
