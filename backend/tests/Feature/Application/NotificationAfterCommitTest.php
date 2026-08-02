<?php

declare(strict_types=1);

namespace Tests\Feature\Application;

use App\Enums\ApplicationStatus;
use App\Enums\ReviewDecision;
use App\Models\Application;
use App\Models\User;
use App\Services\ApplicationReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/**
 * Pemberitahuan tidak boleh terkirim untuk perubahan yang dibatalkan.
 *
 * Keputusan penilaian dijalankan di dalam transaksi. Bila transaksi itu
 * dibatalkan, status permohonan kembali seperti semula, tetapi pesan yang
 * terlanjur diserahkan ke antrean tidak ikut kembali: Redis tidak mengenal
 * rollback basis data. Akibatnya pemohon menerima kabar "permohonan Anda
 * disetujui" untuk persetujuan yang tidak pernah tersimpan.
 *
 * Catatan tentang cara pengujiannya. Jumlah pengiriman dihitung lewat event
 * NotificationSent yang ditampung variabel biasa di memori, bukan lewat
 * Notification::fake(). Alasannya, Notification::fake() menggantikan seluruh
 * pengirim notifikasi dengan pencatat yang mencatat seketika dan sama sekali
 * tidak mengenal transaksi, sehingga pengujian dengannya akan lulus baik
 * sebelum maupun sesudah perbaikan, alias tidak membuktikan apa pun.
 * Menghitung di memori juga penting karena isi tabel `notifications` ikut
 * dibatalkan oleh rollback, sehingga tabelnya kosong pada kedua keadaan.
 */
class NotificationAfterCommitTest extends TestCase
{
    use RefreshDatabase;

    private User $reviewer;

    private Application $application;

    /**
     * Jumlah pemberitahuan yang benar-benar dikirim selama satu pengujian.
     */
    private int $sentCount = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('documents.disk'));

        $this->reviewer = User::factory()->penilai()->create();
        $this->application = Application::factory()->underReview($this->reviewer)->create();

        $this->sentCount = 0;

        Event::listen(NotificationSent::class, function (): void {
            $this->sentCount++;
        });
    }

    public function test_no_notification_is_sent_when_the_surrounding_transaction_rolls_back(): void
    {
        $service = app(ApplicationReviewService::class);

        try {
            DB::transaction(function () use ($service): void {
                $service->decide(
                    application: $this->application,
                    reviewer: $this->reviewer,
                    decision: ReviewDecision::Approved,
                    note: null,
                );

                // Mewakili kegagalan apa pun yang terjadi setelah keputusan
                // tersimpan namun sebelum transaksinya selesai.
                throw new RuntimeException('Pembatalan yang disengaja.');
            });

            $this->fail('Transaksi seharusnya dibatalkan.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Pembatalan yang disengaja.', $exception->getMessage());
        }

        $this->assertSame(
            0,
            $this->sentCount,
            'Pemberitahuan terkirim padahal keputusannya dibatalkan.',
        );

        // Pembanding: keadaan basis data memang benar-benar kembali semula,
        // sehingga pesan yang tadi ditahan memang tidak punya dasar apa pun.
        $this->assertSame(ApplicationStatus::UnderReview, $this->application->refresh()->status);
        $this->assertDatabaseCount('application_reviews', 0);
    }

    public function test_notification_is_sent_to_the_applicant_once_the_transaction_commits(): void
    {
        $service = app(ApplicationReviewService::class);

        $service->decide(
            application: $this->application,
            reviewer: $this->reviewer,
            decision: ReviewDecision::Approved,
            note: null,
        );

        $this->assertSame(
            1,
            $this->sentCount,
            'Keputusan yang tersimpan seharusnya menghasilkan tepat satu pemberitahuan.',
        );

        $this->assertSame(ApplicationStatus::Approved, $this->application->refresh()->status);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->application->applicant_id,
            'notifiable_type' => User::class,
        ]);
    }

    /**
     * Penundaan hanya menyangkut saat penyerahannya, bukan isinya. Permohonan
     * yang ditolak tetap harus memberitahu pemohon, bukan penilai yang
     * mengambil keputusan itu sendiri.
     */
    public function test_a_rejection_that_commits_still_reaches_the_applicant_only(): void
    {
        $service = app(ApplicationReviewService::class);

        $service->decide(
            application: $this->application,
            reviewer: $this->reviewer,
            decision: ReviewDecision::Rejected,
            note: 'Dokumen kelayakan konstruksi tidak dilampirkan.',
        );

        $this->assertSame(1, $this->sentCount);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->application->applicant_id,
        ]);

        $this->assertDatabaseMissing('notifications', [
            'notifiable_id' => $this->reviewer->id,
        ]);
    }
}
