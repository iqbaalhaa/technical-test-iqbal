<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\ReviewDecision;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ApplicationReview;
use App\Models\DocumentType;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Penyusun ringkasan dashboard.
 *
 * Seluruh angka dihitung lewat agregasi di basis data, bukan dengan menarik
 * baris lalu menjumlahkannya di PHP. Ini yang membuat halaman pertama tetap
 * ringan meskipun jumlah permohonan mencapai ratusan ribu.
 */
class DashboardService
{
    private const TREND_MONTHS = 12;

    private const STALLED_AFTER_DAYS = 7;

    public function __construct(private readonly DashboardCache $cache) {}

    /**
     * @return array<string, mixed>
     */
    public function forUser(User $user): array
    {
        $role = $user->primaryRole();

        return match ($role) {
            UserRole::Pemohon => $this->cache->remember(
                "applicant:{$user->id}",
                fn (): array => $this->applicantSummary($user),
            ),
            UserRole::Penilai => $this->cache->remember(
                "reviewer:{$user->id}",
                fn (): array => $this->reviewerSummary($user),
            ),
            UserRole::Admin => $this->cache->remember(
                'administrator',
                fn (): array => $this->administratorSummary(),
            ),
            default => ['role' => null, 'cards' => [], 'status_breakdown' => [], 'monthly_trend' => []],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function applicantSummary(User $user): array
    {
        $byStatus = $this->countByStatus(fn (Builder $query) => $query->ownedBy($user));

        return [
            'role' => UserRole::Pemohon->value,
            'cards' => [
                $this->card('total', 'Total Permohonan', array_sum($byStatus)),
                $this->card('draft', 'Masih Draf', $byStatus[ApplicationStatus::Draft->value] ?? 0),
                $this->card('in_progress', 'Sedang Diproses', $this->sumOf($byStatus, [
                    ApplicationStatus::Submitted,
                    ApplicationStatus::UnderReview,
                ])),
                $this->card('needs_revision', 'Perlu Revisi', $byStatus[ApplicationStatus::RevisionRequested->value] ?? 0),
                $this->card('approved', 'Disetujui', $byStatus[ApplicationStatus::Approved->value] ?? 0),
                $this->card('rejected', 'Ditolak', $byStatus[ApplicationStatus::Rejected->value] ?? 0),
            ],
            'status_breakdown' => $this->statusBreakdown($byStatus),
            'monthly_trend' => $this->monthlyTrend(fn (Builder $query) => $query->ownedBy($user)),
            'recent' => $this->recentApplications(fn (Builder $query) => $query->ownedBy($user)),
            // Berkas yang menunggu tindakan pemohon ditonjolkan, sebab
            // inilah satu-satunya hal yang dapat ia kerjakan sekarang.
            'needs_action' => $this->recentApplications(fn (Builder $query) => $query
                ->ownedBy($user)
                ->whereIn('status', [
                    ApplicationStatus::Draft->value,
                    ApplicationStatus::RevisionRequested->value,
                ])),
            'trend_delta' => $this->monthOverMonthDelta(fn (Builder $query) => $query->ownedBy($user)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function reviewerSummary(User $user): array
    {
        $byStatus = $this->countByStatus();

        $openQueue = Application::query()->openQueue()->count();
        $onMyDesk = Application::query()
            ->assignedTo($user)
            ->where('status', ApplicationStatus::UnderReview->value)
            ->count();

        $myDecisions = ApplicationReview::query()
            ->where('reviewer_id', $user->id)
            ->decisions()
            ->toBase()
            ->selectRaw('decision, count(*) as total')
            ->groupBy('decision')
            ->pluck('total', 'decision');

        return [
            'role' => UserRole::Penilai->value,
            'cards' => [
                $this->card('open_queue', 'Antrean Tersedia', $openQueue),
                $this->card('on_my_desk', 'Sedang Saya Nilai', $onMyDesk),
                $this->card('awaiting_revision', 'Menunggu Perbaikan Pemohon', Application::query()
                    ->assignedTo($user)
                    ->where('status', ApplicationStatus::RevisionRequested->value)
                    ->count()),
                $this->card('my_decisions', 'Total Keputusan Saya', (int) $myDecisions->sum()),
            ],
            'status_breakdown' => $this->statusBreakdown($byStatus),
            'my_decision_breakdown' => collect(ReviewDecision::cases())
                ->map(fn (ReviewDecision $decision): array => [
                    'decision' => $decision->value,
                    'label' => $decision->label(),
                    'total' => (int) ($myDecisions[$decision->value] ?? 0),
                ])
                ->values()
                ->all(),
            'monthly_trend' => $this->monthlyTrend(),
            'recent' => $this->recentApplications(fn (Builder $query) => $query->openQueue()),
            // Berkas yang ada di meja penilai, yaitu daftar kerja hari ini.
            'my_desk' => $this->recentApplications(fn (Builder $query) => $query
                ->assignedTo($user)
                ->where('status', ApplicationStatus::UnderReview->value)),
            'recently_reviewed' => $this->recentDecisions($user),
            'trend_delta' => $this->decisionDelta($user),
        ];
    }

    /**
     * Lima keputusan terakhir yang ditetapkan seorang penilai.
     *
     * @return list<array<string, mixed>>
     */
    private function recentDecisions(User $reviewer): array
    {
        return ApplicationReview::query()
            ->where('reviewer_id', $reviewer->id)
            ->decisions()
            ->with('application:id,code,title')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (ApplicationReview $review): array => [
                'id' => $review->id,
                'application_id' => $review->application_id,
                'code' => $review->application?->code,
                'title' => $review->application?->title,
                'decision' => $review->decision?->value,
                'decision_label' => $review->decision?->label(),
                'created_at' => $review->created_at,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function administratorSummary(): array
    {
        $byStatus = $this->countByStatus();

        $usersByRole = User::query()
            ->toBase()
            ->join('model_has_roles', 'model_has_roles.model_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->selectRaw('roles.name as role, count(*) as total')
            ->groupBy('roles.name')
            ->pluck('total', 'role');

        return [
            'role' => UserRole::Admin->value,
            'cards' => [
                $this->card('total_applications', 'Total Permohonan', array_sum($byStatus)),
                $this->card('total_users', 'Total Pengguna', (int) $usersByRole->sum()),
                $this->card('document_types', 'Jenis Dokumen Aktif', DocumentType::query()->active()->count()),
                $this->card('stalled', 'Tertahan di Penilai', $this->stalledCount()),
            ],
            'users_by_role' => collect(UserRole::cases())
                ->map(fn (UserRole $role): array => [
                    'role' => $role->value,
                    'label' => $role->label(),
                    'total' => (int) ($usersByRole[$role->value] ?? 0),
                ])
                ->values()
                ->all(),
            'status_breakdown' => $this->statusBreakdown($byStatus),
            'monthly_trend' => $this->monthlyTrend(),
            'recent' => $this->recentApplications(),
            'document_type_distribution' => $this->documentTypeDistribution(),
            'top_reviewers' => $this->topReviewers(),
            'trend_delta' => $this->monthOverMonthDelta(),
        ];
    }

    /**
     * Sebaran permohonan menurut jenis dokumen yang dimohonkan.
     *
     * @return list<array{label: string, total: int}>
     */
    private function documentTypeDistribution(): array
    {
        return Application::query()
            ->toBase()
            ->join('document_types', 'document_types.id', '=', 'applications.document_type_id')
            ->selectRaw('document_types.name as label, count(*) as total')
            ->groupBy('document_types.name')
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->map(fn ($row): array => ['label' => (string) $row->label, 'total' => (int) $row->total])
            ->all();
    }

    /**
     * Penilai dengan keputusan terbanyak, dipakai memantau sebaran beban kerja.
     *
     * @return list<array{name: string, total: int}>
     */
    private function topReviewers(): array
    {
        return ApplicationReview::query()
            ->toBase()
            ->join('users', 'users.id', '=', 'application_reviews.reviewer_id')
            ->whereNotNull('application_reviews.decision')
            ->selectRaw('users.name, count(*) as total')
            ->groupBy('users.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($row): array => ['name' => (string) $row->name, 'total' => (int) $row->total])
            ->all();
    }

    /**
     * Selisih jumlah permohonan bulan berjalan dibanding bulan sebelumnya.
     *
     * @param  (Closure(Builder<Application>): mixed)|null  $scope
     */
    private function monthOverMonthDelta(?callable $scope = null): ?int
    {
        return $this->periodDelta(function (Carbon $start, Carbon $end) use ($scope): int {
            $query = Application::query()->whereBetween('created_at', [$start, $end]);

            if ($scope !== null) {
                $scope($query);
            }

            return $query->count();
        });
    }

    /**
     * Selisih jumlah keputusan penilai bulan berjalan dibanding bulan sebelumnya.
     */
    private function decisionDelta(User $reviewer): ?int
    {
        return $this->periodDelta(fn (Carbon $start, Carbon $end): int => ApplicationReview::query()
            ->where('reviewer_id', $reviewer->id)
            ->decisions()
            ->whereBetween('created_at', [$start, $end])
            ->count());
    }

    /**
     * Persentase perubahan antara bulan berjalan dan bulan sebelumnya.
     *
     * Yang dibandingkan adalah rentang hari yang sama panjangnya: tanggal 1
     * sampai hari ini, terhadap tanggal 1 sampai tanggal yang sama bulan lalu.
     * Membandingkan bulan berjalan yang baru beberapa hari dengan bulan lalu
     * yang utuh akan selalu terlihat menurun tajam, dan itu menyesatkan.
     *
     * Bernilai null bila periode pembanding kosong, sebab persentase
     * perubahan dari nol tidak bermakna.
     *
     * @param  Closure(Carbon, Carbon): int  $countBetween
     */
    private function periodDelta(callable $countBetween): ?int
    {
        $now = Carbon::now();
        $dayOfMonth = $now->day;

        $previousStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        // Bulan sebelumnya bisa lebih pendek, sehingga tanggal akhirnya dijaga
        // agar tidak melewati akhir bulan tersebut.
        $previousEnd = $previousStart->copy()
            ->addDays(min($dayOfMonth, $previousStart->daysInMonth) - 1)
            ->endOfDay();

        $current = $countBetween($now->copy()->startOfMonth(), $now);
        $previous = $countBetween($previousStart, $previousEnd);

        return $previous === 0 ? null : (int) round((($current - $previous) / $previous) * 100);
    }

    /**
     * Jumlah permohonan per status dalam satu kueri agregasi.
     *
     * @param  (Closure(Builder<Application>): mixed)|null  $scope
     * @return array<string, int>
     */
    private function countByStatus(?callable $scope = null): array
    {
        $query = Application::query();

        if ($scope !== null) {
            $scope($query);
        }

        return $query->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    /**
     * @param  array<string, int>  $byStatus
     * @return list<array{status: string, label: string, total: int}>
     */
    private function statusBreakdown(array $byStatus): array
    {
        return collect(ApplicationStatus::cases())
            ->map(fn (ApplicationStatus $status): array => [
                'status' => $status->value,
                'label' => $status->label(),
                'total' => $byStatus[$status->value] ?? 0,
            ])
            ->values()
            ->all();
    }

    /**
     * Tren jumlah permohonan per bulan untuk dua belas bulan terakhir.
     *
     * Bulan yang tidak memiliki permohonan tetap disertakan bernilai nol,
     * supaya grafik di sisi frontend tidak terputus.
     *
     * @param  (Closure(Builder<Application>): mixed)|null  $scope
     * @return list<array{period: string, label: string, total: int}>
     */
    private function monthlyTrend(?callable $scope = null): array
    {
        $start = Carbon::now()->startOfMonth()->subMonths(self::TREND_MONTHS - 1);

        $query = Application::query()->where('created_at', '>=', $start);

        if ($scope !== null) {
            $scope($query);
        }

        $totals = $query->toBase()
            ->selectRaw("to_char(created_at, 'YYYY-MM') as period, count(*) as total")
            ->groupBy('period')
            ->pluck('total', 'period');

        return Collection::range(0, self::TREND_MONTHS - 1)
            ->map(function (int $offset) use ($start, $totals): array {
                $month = $start->copy()->addMonths($offset);
                $period = $month->format('Y-m');

                return [
                    'period' => $period,
                    'label' => $month->translatedFormat('M Y'),
                    'total' => (int) ($totals[$period] ?? 0),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Permohonan yang sudah lama tertahan pada seorang penilai.
     */
    private function stalledCount(): int
    {
        return Application::query()
            ->where('status', ApplicationStatus::UnderReview->value)
            ->where('claimed_at', '<=', Carbon::now()->subDays(self::STALLED_AFTER_DAYS))
            ->count();
    }

    /**
     * @param  (Closure(Builder<Application>): mixed)|null  $scope
     * @return list<array<string, mixed>>
     */
    private function recentApplications(?callable $scope = null): array
    {
        $query = Application::query()->with('documentType:id,code,name');

        if ($scope !== null) {
            $scope($query);
        }

        return $query->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Application $application): array => [
                'id' => $application->id,
                'code' => $application->code,
                'title' => $application->title,
                'status' => $application->status->value,
                'status_label' => $application->status->label(),
                'document_type' => $application->documentType?->name,
                'created_at' => $application->created_at,
            ])
            ->all();
    }

    /**
     * @return array{key: string, label: string, total: int}
     */
    private function card(string $key, string $label, int $total): array
    {
        return ['key' => $key, 'label' => $label, 'total' => $total];
    }

    /**
     * @param  array<string, int>  $byStatus
     * @param  list<ApplicationStatus>  $statuses
     */
    private function sumOf(array $byStatus, array $statuses): int
    {
        return collect($statuses)->sum(fn (ApplicationStatus $status): int => $byStatus[$status->value] ?? 0);
    }
}
