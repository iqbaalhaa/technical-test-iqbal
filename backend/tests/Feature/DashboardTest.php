<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\ReviewDecision;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationReview;
use App\Models\User;
use App\Services\DashboardCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_applicant_summary_counts_only_their_own_applications(): void
    {
        $applicant = User::factory()->pemohon()->create();
        $reviewer = User::factory()->penilai()->create();

        Application::factory()->count(2)->create(['applicant_id' => $applicant->id]);
        Application::factory()->approved($reviewer)->create(['applicant_id' => $applicant->id]);
        Application::factory()->count(4)->create();

        Sanctum::actingAs($applicant);

        $data = $this->getJson('/api/dashboard')->assertOk()->json('data');

        $this->assertSame(UserRole::Pemohon->value, $data['role']);
        $this->assertSame(3, $this->cardTotal($data, 'total'));
        $this->assertSame(2, $this->cardTotal($data, 'draft'));
        $this->assertSame(1, $this->cardTotal($data, 'approved'));
    }

    public function test_reviewer_summary_separates_the_queue_from_their_own_desk(): void
    {
        $reviewer = User::factory()->penilai()->create();

        Application::factory()->count(3)->submitted()->create();
        Application::factory()->count(2)->underReview($reviewer)->create();
        Application::factory()->underReview(User::factory()->penilai()->create())->create();
        ApplicationReview::factory()->count(4)->decided(ReviewDecision::Approved)->create([
            'reviewer_id' => $reviewer->id,
        ]);

        Sanctum::actingAs($reviewer);

        $data = $this->getJson('/api/dashboard')->assertOk()->json('data');

        $this->assertSame(UserRole::Penilai->value, $data['role']);
        $this->assertSame(3, $this->cardTotal($data, 'open_queue'));
        $this->assertSame(2, $this->cardTotal($data, 'on_my_desk'));
        $this->assertSame(4, $this->cardTotal($data, 'my_decisions'));

        $approved = collect($data['my_decision_breakdown'])
            ->firstWhere('decision', ReviewDecision::Approved->value);
        $this->assertSame(4, $approved['total']);
    }

    public function test_administrator_summary_counts_users_per_role(): void
    {
        $applicants = User::factory()->count(3)->pemohon()->create();
        User::factory()->count(2)->penilai()->create();

        // Permohonan dilekatkan pada pemohon yang sudah ada, sebab factory
        // permohonan akan membuat pemohon baru bila pemiliknya tidak
        // disebutkan, dan itu akan menggeser jumlah pengguna.
        Application::factory()->count(5)->create(['applicant_id' => $applicants->first()->id]);

        Sanctum::actingAs(User::factory()->admin()->create());

        $data = $this->getJson('/api/dashboard')->assertOk()->json('data');

        $this->assertSame(UserRole::Admin->value, $data['role']);
        $this->assertSame(5, $this->cardTotal($data, 'total_applications'));
        $this->assertSame(6, $this->cardTotal($data, 'total_users'));

        $byRole = collect($data['users_by_role'])->pluck('total', 'role');
        $this->assertSame(3, $byRole[UserRole::Pemohon->value]);
        $this->assertSame(2, $byRole[UserRole::Penilai->value]);
        $this->assertSame(1, $byRole[UserRole::Admin->value]);
    }

    public function test_status_breakdown_lists_every_status_including_the_empty_ones(): void
    {
        Sanctum::actingAs(User::factory()->pemohon()->create());

        $breakdown = $this->getJson('/api/dashboard')->assertOk()->json('data.status_breakdown');

        $this->assertCount(count(ApplicationStatus::cases()), $breakdown);
        $this->assertSame(0, collect($breakdown)->sum('total'));
    }

    /**
     * Bulan tanpa permohonan tetap disertakan bernilai nol, supaya garis
     * grafik di sisi frontend tidak terputus.
     */
    public function test_monthly_trend_always_covers_twelve_consecutive_months(): void
    {
        Application::factory()->count(2)->create();

        Sanctum::actingAs(User::factory()->admin()->create());

        $trend = $this->getJson('/api/dashboard')->assertOk()->json('data.monthly_trend');

        $this->assertCount(12, $trend);
        $this->assertSame(2, collect($trend)->sum('total'));
        $this->assertSame(now()->format('Y-m'), $trend[11]['period']);
    }

    /**
     * Ringkasan disajikan dari cache, dan setiap perubahan permohonan
     * menjadikannya usang secara otomatis.
     */
    public function test_summary_is_cached_until_an_application_changes(): void
    {
        $applicant = User::factory()->pemohon()->create();
        Application::factory()->create(['applicant_id' => $applicant->id]);

        Sanctum::actingAs($applicant);

        $this->assertSame(1, $this->cardTotal($this->getJson('/api/dashboard')->json('data'), 'total'));

        // Ditulis langsung ke basis data tanpa melewati service, sehingga
        // cache belum tahu ada perubahan.
        Application::factory()->count(2)->create(['applicant_id' => $applicant->id]);
        $this->assertSame(1, $this->cardTotal($this->getJson('/api/dashboard')->json('data'), 'total'));

        app(DashboardCache::class)->flush();
        $this->assertSame(3, $this->cardTotal($this->getJson('/api/dashboard')->json('data'), 'total'));
    }

    public function test_submitting_an_application_refreshes_the_summary(): void
    {
        $applicant = User::factory()->pemohon()->create();
        $application = Application::factory()->create(['applicant_id' => $applicant->id]);
        ApplicationDocument::factory()->create([
            'application_id' => $application->id,
            'revision_no' => 0,
            'uploaded_by' => $applicant->id,
        ]);

        Sanctum::actingAs($applicant);

        $this->assertSame(1, $this->cardTotal($this->getJson('/api/dashboard')->json('data'), 'draft'));

        $this->postJson("/api/applications/{$application->id}/submit")->assertOk();

        $data = $this->getJson('/api/dashboard')->json('data');
        $this->assertSame(0, $this->cardTotal($data, 'draft'));
        $this->assertSame(1, $this->cardTotal($data, 'in_progress'));
    }

    /**
     * Ringkasan adalah halaman pertama yang dibuka setiap kali masuk,
     * sehingga jumlah kuerinya harus tetap kecil dan tidak bergantung pada
     * banyaknya permohonan.
     */
    public function test_summary_uses_a_small_and_constant_number_of_queries(): void
    {
        Application::factory()->count(40)->create();

        Sanctum::actingAs(User::factory()->admin()->create());

        DB::enableQueryLog();
        $this->getJson('/api/dashboard')->assertOk();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(15, $queries, "Dashboard memakai {$queries} kueri.");
    }

    /**
     * Penanda kecenderungan membandingkan rentang hari yang sama panjangnya,
     * bukan bulan berjalan yang baru beberapa hari terhadap bulan lalu yang
     * utuh. Tanpa itu, angkanya akan selalu terlihat menurun tajam.
     */
    public function test_trend_compares_equal_length_periods(): void
    {
        $this->travelTo(Carbon::create(2026, 8, 10, 12));

        $applicant = User::factory()->pemohon()->create();

        // Periode pembanding: 1 sampai 10 Juli, berisi dua permohonan.
        Application::factory()->count(2)->create([
            'applicant_id' => $applicant->id,
            'created_at' => Carbon::create(2026, 7, 5),
        ]);

        // Sisa bulan Juli di luar rentang pembanding, harus diabaikan.
        Application::factory()->count(8)->create([
            'applicant_id' => $applicant->id,
            'created_at' => Carbon::create(2026, 7, 25),
        ]);

        // Periode berjalan: 1 sampai 10 Agustus, berisi tiga permohonan.
        Application::factory()->count(3)->create([
            'applicant_id' => $applicant->id,
            'created_at' => Carbon::create(2026, 8, 4),
        ]);

        Sanctum::actingAs($applicant);

        // Tiga dibanding dua, bukan tiga dibanding sepuluh.
        $this->assertSame(50, $this->getJson('/api/dashboard')->assertOk()->json('data.trend_delta'));
    }

    public function test_trend_is_hidden_when_the_comparison_period_is_empty(): void
    {
        $this->travelTo(Carbon::create(2026, 8, 10, 12));

        $applicant = User::factory()->pemohon()->create();
        Application::factory()->create([
            'applicant_id' => $applicant->id,
            'created_at' => Carbon::create(2026, 8, 4),
        ]);

        Sanctum::actingAs($applicant);

        $this->assertNull($this->getJson('/api/dashboard')->assertOk()->json('data.trend_delta'));
    }

    public function test_guest_cannot_read_the_dashboard(): void
    {
        $this->getJson('/api/dashboard')->assertUnauthorized();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function cardTotal(array $data, string $key): int
    {
        return (int) collect($data['cards'])->firstWhere('key', $key)['total'];
    }
}
