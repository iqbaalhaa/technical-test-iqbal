<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\ApplicationStatus;
use App\Enums\LogAction;
use App\Enums\Permission;
use App\Enums\ReviewDecision;
use PHPUnit\Framework\TestCase;

/**
 * Keputusan penilai menyimpan empat pemetaan sekaligus: ke status, ke catatan
 * audit, ke hak akses, dan ke kewajiban menulis alasan. Pengujian ini menjaga
 * agar keempatnya tetap sejalan, terutama pemetaan ke status yang harus
 * disetujui juga oleh tabel perpindahan di ApplicationStatus.
 */
class ReviewDecisionTest extends TestCase
{
    /**
     * Ini penjaga terpenting di berkas ini. Keputusan hanya diambil atas
     * permohonan yang sedang dinilai, sehingga status tujuannya wajib berupa
     * langkah yang sah dari sedang_dinilai. Tanpa pengujian ini, menambah
     * keputusan baru bisa menghasilkan status yang ditolak service saat
     * dijalankan.
     */
    public function test_every_decision_leads_to_a_status_the_review_stage_allows(): void
    {
        foreach (ReviewDecision::cases() as $decision) {
            $this->assertTrue(
                ApplicationStatus::UnderReview->canTransitionTo($decision->toStatus()),
                "Keputusan {$decision->value} menuju status yang tidak sah dari sedang dinilai.",
            );
        }
    }

    public function test_only_an_approval_may_omit_a_written_reason(): void
    {
        $this->assertFalse(ReviewDecision::Approved->requiresNote());
        $this->assertTrue(ReviewDecision::RevisionRequested->requiresNote());
        $this->assertTrue(ReviewDecision::Rejected->requiresNote());
    }

    public function test_a_revision_is_the_only_decision_that_keeps_the_process_open(): void
    {
        foreach (ReviewDecision::cases() as $decision) {
            $this->assertSame(
                $decision->isFinal(),
                $decision->toStatus()->isFinal(),
                "Sifat akhir keputusan {$decision->value} berbeda dengan status tujuannya.",
            );
        }

        $this->assertFalse(ReviewDecision::RevisionRequested->isFinal());
    }

    public function test_each_decision_is_guarded_by_its_own_permission(): void
    {
        $permissions = array_map(
            static fn (ReviewDecision $decision): Permission => $decision->requiredPermission(),
            ReviewDecision::cases(),
        );

        $this->assertCount(count(ReviewDecision::cases()), array_unique($permissions, SORT_REGULAR));
    }

    public function test_each_decision_is_recorded_under_its_own_log_action(): void
    {
        $actions = array_map(
            static fn (ReviewDecision $decision): LogAction => $decision->toLogAction(),
            ReviewDecision::cases(),
        );

        $this->assertCount(count(ReviewDecision::cases()), array_unique($actions, SORT_REGULAR));
    }

    /**
     * Nilai keputusan dipakai apa adanya sebagai nilai status, sehingga penyaring
     * di antarmuka dan di ekspor tidak perlu tabel penerjemah tersendiri.
     */
    public function test_a_decision_shares_its_value_with_the_status_it_produces(): void
    {
        foreach (ReviewDecision::cases() as $decision) {
            $this->assertSame($decision->value, $decision->toStatus()->value);
        }
    }

    public function test_every_decision_has_a_readable_label(): void
    {
        foreach (ReviewDecision::cases() as $decision) {
            $this->assertNotSame('', $decision->label());
        }
    }

    public function test_values_lists_every_case(): void
    {
        $this->assertSame(['approved', 'revision_requested', 'rejected'], ReviewDecision::values());
    }
}
