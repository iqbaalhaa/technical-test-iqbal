<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LogAction;
use App\Enums\ReviewDecision;
use App\Models\Application;
use App\Models\ApplicationReview;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Penilaian permohonan oleh penilai: pemberian catatan dan pengambilan
 * keputusan. Perpindahan statusnya tetap dititipkan kepada
 * ApplicationStatusService agar tidak ada jalur yang melewati pemeriksaan
 * keabsahan transisi maupun pencatatan audit.
 */
class ApplicationReviewService
{
    public function __construct(
        private readonly ApplicationStatusService $status,
        private readonly ApplicationAuditLogger $logger,
    ) {}

    /**
     * Menambahkan catatan penilaian tanpa mengubah status permohonan.
     */
    public function addNote(Application $application, User $reviewer, string $note): ApplicationReview
    {
        return DB::transaction(function () use ($application, $reviewer, $note): ApplicationReview {
            $review = $this->recordReview($application, $reviewer, $note, null);

            $this->logger->record(
                application: $application,
                actor: $reviewer,
                action: LogAction::Commented,
                note: $note,
            );

            return $review;
        });
    }

    /**
     * Menetapkan keputusan atas permohonan.
     *
     * Permintaan revisi menaikkan nomor revisi, sehingga dokumen perbaikan
     * yang diunggah pemohon tersimpan terpisah dari berkas versi sebelumnya.
     */
    public function decide(
        Application $application,
        User $reviewer,
        ReviewDecision $decision,
        ?string $note,
    ): ApplicationReview {
        return DB::transaction(function () use ($application, $reviewer, $decision, $note): ApplicationReview {
            $review = $this->recordReview($application, $reviewer, (string) $note, $decision);

            $attributes = $decision === ReviewDecision::RevisionRequested
                ? ['current_revision' => $application->current_revision + 1]
                : ['decided_at' => now()];

            $this->status->transition(
                application: $application,
                to: $decision->toStatus(),
                actor: $reviewer,
                action: $decision->toLogAction(),
                note: $note,
                attributes: $attributes,
            );

            return $review;
        });
    }

    /**
     * Catatan selalu melekat pada revisi yang sedang berjalan, agar riwayat
     * penilaian versi terdahulu tidak ikut berubah maknanya.
     */
    private function recordReview(
        Application $application,
        User $reviewer,
        string $note,
        ?ReviewDecision $decision,
    ): ApplicationReview {
        return $application->reviews()->create([
            'reviewer_id' => $reviewer->id,
            'revision_no' => $application->current_revision,
            'decision' => $decision,
            'note' => $note,
        ]);
    }
}
