<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\ApplicationStatus;
use PHPUnit\Framework\TestCase;

/**
 * Tabel perpindahan status adalah aturan main permohonan. Seluruh service
 * bertanya ke sini sebelum mengubah status, sehingga satu baris yang keliru
 * membuka jalur yang seharusnya tertutup. Pengujian ini menjaga bentuk
 * tabelnya, bukan sekadar satu dua jalur yang kebetulan dipakai.
 */
class ApplicationStatusTest extends TestCase
{
    public function test_a_draft_can_only_be_submitted(): void
    {
        $this->assertSame([ApplicationStatus::Submitted], ApplicationStatus::Draft->allowedTransitions());
    }

    public function test_a_decided_application_has_no_way_out(): void
    {
        foreach ([ApplicationStatus::Approved, ApplicationStatus::Rejected] as $status) {
            $this->assertTrue($status->isFinal());
            $this->assertSame([], $status->allowedTransitions(), "Status {$status->value} masih memiliki jalur keluar.");
        }
    }

    public function test_no_status_lists_itself_as_its_own_next_step(): void
    {
        foreach (ApplicationStatus::cases() as $status) {
            $this->assertNotContains($status, $status->allowedTransitions(), "Status {$status->value} berpindah ke dirinya sendiri.");
        }
    }

    public function test_the_permission_check_agrees_with_the_transition_table(): void
    {
        foreach (ApplicationStatus::cases() as $from) {
            foreach (ApplicationStatus::cases() as $to) {
                $this->assertSame(
                    in_array($to, $from->allowedTransitions(), true),
                    $from->canTransitionTo($to),
                    "Pemeriksaan {$from->value} ke {$to->value} tidak sesuai dengan tabelnya.",
                );
            }
        }
    }

    /**
     * Permohonan yang diminta revisi harus bisa kembali berputar, dan penilai
     * yang batal memutuskan harus bisa melepasnya ke antrean semula.
     */
    public function test_the_revision_loop_returns_the_application_to_the_queue(): void
    {
        $this->assertTrue(ApplicationStatus::RevisionRequested->canTransitionTo(ApplicationStatus::Submitted));
        $this->assertTrue(ApplicationStatus::UnderReview->canTransitionTo(ApplicationStatus::Submitted));
        $this->assertTrue(ApplicationStatus::Submitted->canTransitionTo(ApplicationStatus::UnderReview));
    }

    public function test_a_submitted_application_cannot_skip_the_review_stage(): void
    {
        foreach ([ApplicationStatus::Approved, ApplicationStatus::Rejected, ApplicationStatus::RevisionRequested] as $decision) {
            $this->assertFalse(
                ApplicationStatus::Submitted->canTransitionTo($decision),
                "Permohonan bisa menjadi {$decision->value} tanpa melewati penilaian.",
            );
        }
    }

    /**
     * Setiap status harus dapat dicapai dari draf. Status yang tidak terjangkau
     * berarti ada cabang alur yang tertulis tetapi tidak pernah bisa terjadi.
     */
    public function test_every_status_is_reachable_from_a_draft(): void
    {
        $reached = [ApplicationStatus::Draft];
        $queue = [ApplicationStatus::Draft];

        while ($current = array_shift($queue)) {
            foreach ($current->allowedTransitions() as $next) {
                if (!in_array($next, $reached, true)) {
                    $reached[] = $next;
                    $queue[] = $next;
                }
            }
        }

        foreach (ApplicationStatus::cases() as $status) {
            $this->assertContains($status, $reached, "Status {$status->value} tidak dapat dicapai dari draf.");
        }
    }

    public function test_only_a_draft_and_a_revision_may_still_be_edited(): void
    {
        $editable = array_filter(
            ApplicationStatus::cases(),
            static fn (ApplicationStatus $status): bool => $status->isEditableByApplicant(),
        );

        $this->assertSame(
            [ApplicationStatus::Draft, ApplicationStatus::RevisionRequested],
            array_values($editable),
        );
    }

    public function test_the_reviewer_queue_holds_only_the_two_working_statuses(): void
    {
        $queued = array_filter(
            ApplicationStatus::cases(),
            static fn (ApplicationStatus $status): bool => $status->isOnReviewerQueue(),
        );

        $this->assertSame(
            [ApplicationStatus::Submitted, ApplicationStatus::UnderReview],
            array_values($queued),
        );
    }

    public function test_a_final_status_never_appears_on_the_reviewer_queue(): void
    {
        foreach (ApplicationStatus::cases() as $status) {
            if ($status->isFinal()) {
                $this->assertFalse($status->isOnReviewerQueue(), "Status akhir {$status->value} masih tampil di antrean.");
                $this->assertFalse($status->isEditableByApplicant(), "Status akhir {$status->value} masih dapat disunting.");
            }
        }
    }

    public function test_every_status_has_a_readable_label(): void
    {
        foreach (ApplicationStatus::cases() as $status) {
            $this->assertNotSame('', $status->label());
        }
    }

    public function test_values_lists_every_case_in_order(): void
    {
        $this->assertSame(
            ['draft', 'submitted', 'under_review', 'revision_requested', 'approved', 'rejected'],
            ApplicationStatus::values(),
        );
    }
}
