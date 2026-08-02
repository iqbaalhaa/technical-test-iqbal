<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\LogAction;
use App\Enums\ReviewDecision;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\DocumentType;
use App\Models\User;
use App\Notifications\ApplicationStatusChanged;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Data uji berskala penuh sesuai jumlah yang diminta soal: 1.000 pemohon,
 * 1.000 penilai, dan 10.000 permohonan beserta dokumen, penilaian, dan
 * riwayatnya.
 *
 * Seluruh baris ditulis dengan penyisipan massal bertahap, bukan lewat
 * factory satu per satu. Perbedaannya bukan sedikit: membuat 10.000 model
 * Eloquent berarti 10.000 kali perjalanan ke basis data, sedangkan cara ini
 * cukup beberapa puluh perintah INSERT.
 *
 * Seeder ini tidak ikut dipanggil DatabaseSeeder karena memakan waktu;
 * jalankan sendiri bila memang ingin menguji performa:
 *
 *     php artisan db:seed --class=PerformanceDatasetSeeder
 */
class PerformanceDatasetSeeder extends Seeder
{
    private const APPLICANTS = 1000;

    private const REVIEWERS = 1000;

    private const APPLICATIONS = 10000;

    private const CHUNK = 500;

    /**
     * Sebaran status dibuat menyerupai keadaan nyata: sebagian besar
     * permohonan sudah selesai dinilai, sisanya masih berjalan.
     *
     * @var array<string, int>
     */
    private const STATUS_WEIGHTS = [
        ApplicationStatus::Draft->value => 12,
        ApplicationStatus::Submitted->value => 13,
        ApplicationStatus::UnderReview->value => 10,
        ApplicationStatus::RevisionRequested->value => 10,
        ApplicationStatus::Approved->value => 40,
        ApplicationStatus::Rejected->value => 15,
    ];

    public function run(): void
    {
        // Seeder ini menulis akun dengan alamat surel yang tetap, sehingga
        // menjalankannya dua kali akan bentrok. Lebih baik berhenti dengan
        // penjelasan daripada menampilkan galat basis data.
        if (DB::table('users')->where('email', 'like', 'pemohon0%@contoh.test')->exists()) {
            $this->command?->warn('Data uji sudah ada. Jalankan `php artisan migrate:fresh --seed` lebih dahulu bila ingin menanamnya ulang.');

            return;
        }

        $this->command?->info('Menyiapkan data uji berskala penuh. Proses ini memakan waktu sekitar dua puluh detik.');

        $this->call([RolePermissionSeeder::class, DocumentTypeSeeder::class]);

        $applicantIds = $this->seedUsers(UserRole::Pemohon, self::APPLICANTS, 'pemohon');
        $reviewerIds = $this->seedUsers(UserRole::Penilai, self::REVIEWERS, 'penilai');

        $this->seedApplications($applicantIds, $reviewerIds);
        $this->attachSampleToDefaultAccounts();

        $this->command?->info('Selesai.');
    }

    /**
     * @return list<int>
     */
    private function seedUsers(UserRole $role, int $total, string $prefix): array
    {
        $this->command?->getOutput()->writeln("  Menanam {$total} akun {$role->value}");

        // Kata sandi dihitung satu kali lalu dipakai ulang. Meng-hash 2.000
        // kata sandi dengan bcrypt justru menghabiskan waktu paling lama
        // dari seluruh proses seeding.
        $password = Hash::make('password123');
        $now = now();
        $roleId = Role::findByName($role->value, 'web')->id;

        $startId = (int) (DB::table('users')->max('id') ?? 0);
        $companies = $this->companyPool();

        foreach (array_chunk(range(1, $total), self::CHUNK) as $chunk) {
            $rows = [];

            foreach ($chunk as $index) {
                $rows[] = [
                    'name' => $this->personName($index),
                    'email' => sprintf('%s%04d@contoh.test', $prefix, $index),
                    'email_verified_at' => $now,
                    'password' => $password,
                    'institution' => $role === UserRole::Pemohon ? $companies[$index % count($companies)] : null,
                    'phone' => sprintf('08%09d', random_int(100000000, 999999999)),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('users')->insert($rows);
        }

        $ids = DB::table('users')->where('id', '>', $startId)->orderBy('id')->pluck('id')->all();

        foreach (array_chunk($ids, self::CHUNK) as $chunk) {
            DB::table('model_has_roles')->insert(array_map(fn (int $id): array => [
                'role_id' => $roleId,
                'model_type' => User::class,
                'model_id' => $id,
            ], $chunk));
        }

        return array_map('intval', $ids);
    }

    /**
     * @param  list<int>  $applicantIds
     * @param  list<int>  $reviewerIds
     */
    private function seedApplications(array $applicantIds, array $reviewerIds): void
    {
        $this->command?->getOutput()->writeln('  Menanam '.self::APPLICATIONS.' permohonan beserta riwayatnya');

        $types = DocumentType::query()->get(['id', 'code'])->all();
        $statuses = $this->weightedStatuses();
        $titles = $this->titlePool();
        $notes = $this->notePool();

        $startId = (int) (DB::table('applications')->max('id') ?? 0);
        $nextId = $startId + 1;

        foreach (array_chunk(range(1, self::APPLICATIONS), self::CHUNK) as $chunk) {
            $applications = [];
            $documents = [];
            $reviews = [];
            $logs = [];

            foreach ($chunk as $ignored) {
                $id = $nextId++;
                $status = ApplicationStatus::from($statuses[array_rand($statuses)]);
                $type = $types[array_rand($types)];
                $applicantId = $applicantIds[array_rand($applicantIds)];

                // Disebar sepanjang dua belas bulan terakhir agar grafik tren
                // pada dashboard memperlihatkan sebaran yang wajar.
                $createdAt = Carbon::now()->subDays(random_int(0, 364))->subMinutes(random_int(0, 1439));
                $revision = $status === ApplicationStatus::RevisionRequested ? random_int(1, 2) : 0;

                $needsReviewer = !in_array($status, [ApplicationStatus::Draft, ApplicationStatus::Submitted], true);
                $reviewerId = $needsReviewer ? $reviewerIds[array_rand($reviewerIds)] : null;

                $submittedAt = $status === ApplicationStatus::Draft ? null : $createdAt->copy()->addHours(random_int(1, 72));
                $claimedAt = $reviewerId === null ? null : $submittedAt?->copy()->addHours(random_int(1, 48));
                $decidedAt = $status->isFinal() ? $claimedAt?->copy()->addHours(random_int(1, 120)) : null;

                $applications[] = [
                    'id' => $id,
                    'code' => sprintf('%s-%s-%06d', $type->code, $createdAt->format('Y'), $id),
                    'applicant_id' => $applicantId,
                    'document_type_id' => $type->id,
                    'title' => $titles[array_rand($titles)],
                    'description' => 'Permohonan diajukan sesuai persyaratan yang berlaku pada instansi terkait.',
                    'status' => $status->value,
                    'current_revision' => $revision,
                    'reviewer_id' => $reviewerId,
                    'claimed_at' => $claimedAt,
                    'submitted_at' => $submittedAt,
                    'decided_at' => $decidedAt,
                    'created_at' => $createdAt,
                    'updated_at' => $decidedAt ?? $claimedAt ?? $submittedAt ?? $createdAt,
                ];

                foreach (range(0, $revision) as $rev) {
                    foreach (range(1, random_int(1, 3)) as $ignoredDocument) {
                        $documents[] = [
                            'application_id' => $id,
                            'revision_no' => $rev,
                            'original_name' => 'dokumen-pendukung-'.Str::random(6).'.pdf',
                            'path' => sprintf('applications/%d/rev-%d/%s.pdf', $id, $rev, Str::uuid()),
                            'mime_type' => 'application/pdf',
                            'size' => random_int(80_000, 3_000_000),
                            'checksum' => hash('sha256', $id.'-'.$rev.'-'.Str::random(8)),
                            'uploaded_by' => $applicantId,
                            'created_at' => $createdAt,
                            'updated_at' => $createdAt,
                        ];
                    }
                }

                $logs[] = $this->log($id, $applicantId, LogAction::Created, null, null, 0, $createdAt);

                if ($submittedAt !== null) {
                    $logs[] = $this->log($id, $applicantId, LogAction::Submitted, ApplicationStatus::Draft, ApplicationStatus::Submitted, 0, $submittedAt);
                }

                if ($reviewerId !== null && $claimedAt !== null) {
                    $logs[] = $this->log($id, $reviewerId, LogAction::Claimed, ApplicationStatus::Submitted, ApplicationStatus::UnderReview, 0, $claimedAt);

                    $decision = $this->decisionFor($status);

                    if ($decision !== null) {
                        $at = $decidedAt ?? $claimedAt->copy()->addHours(random_int(1, 96));
                        $note = $notes[array_rand($notes)];

                        $reviews[] = [
                            'application_id' => $id,
                            'reviewer_id' => $reviewerId,
                            'revision_no' => max(0, $revision - 1),
                            'decision' => $decision->value,
                            'note' => $note,
                            'created_at' => $at,
                            'updated_at' => $at,
                        ];

                        $logs[] = $this->log($id, $reviewerId, $decision->toLogAction(), ApplicationStatus::UnderReview, $decision->toStatus(), $revision, $at, $note);
                    }
                }
            }

            DB::table('applications')->insert($applications);
            DB::table('application_documents')->insert($documents);

            if ($reviews !== []) {
                DB::table('application_reviews')->insert($reviews);
            }

            foreach (array_chunk($logs, 1000) as $logChunk) {
                DB::table('application_logs')->insert($logChunk);
            }
        }

        // Urutan id diisi manual, sehingga penghitung sekuensnya perlu
        // disetel ulang agar penyisipan berikutnya tidak bentrok.
        DB::statement("SELECT setval(pg_get_serial_sequence('applications', 'id'), (SELECT MAX(id) FROM applications))");
    }

    /**
     * Memindahkan sebagian permohonan kepada akun bawaan.
     *
     * Tanpa langkah ini, akun demo yang dicantumkan pada README justru
     * membuka halaman yang kosong, sementara seluruh data melekat pada
     * seribu akun buatan yang kata sandinya tidak dipublikasikan.
     */
    private function attachSampleToDefaultAccounts(): void
    {
        $this->command?->getOutput()->writeln('  Melekatkan sebagian data pada akun bawaan');

        $applicant = DB::table('users')->where('email', DefaultAccountSeeder::APPLICANT_EMAIL)->value('id');
        $reviewer = DB::table('users')->where('email', DefaultAccountSeeder::REVIEWER_EMAIL)->value('id');

        if ($applicant !== null) {
            $ids = DB::table('applications')->inRandomOrder()->limit(24)->pluck('id');

            DB::table('applications')->whereIn('id', $ids)->update(['applicant_id' => $applicant]);
            DB::table('application_documents')->whereIn('application_id', $ids)->update(['uploaded_by' => $applicant]);
            DB::table('application_logs')
                ->whereIn('application_id', $ids)
                ->whereIn('action', [LogAction::Created->value, LogAction::Submitted->value])
                ->update(['actor_id' => $applicant]);
        }

        if ($reviewer !== null) {
            $ids = DB::table('applications')->whereNotNull('reviewer_id')->inRandomOrder()->limit(30)->pluck('id');

            DB::table('applications')->whereIn('id', $ids)->update(['reviewer_id' => $reviewer]);
            DB::table('application_reviews')->whereIn('application_id', $ids)->update(['reviewer_id' => $reviewer]);
        }

        $this->seedNotificationsFor($applicant);
    }

    /**
     * Menanam beberapa pemberitahuan untuk akun bawaan.
     *
     * Dikirim langsung tanpa melewati antrean, sebab seeder tidak dijalankan
     * bersamaan dengan pekerja antrean. Bentuk pesannya tetap dihasilkan
     * kelas notifikasi yang sama dengan yang dipakai aplikasi.
     */
    private function seedNotificationsFor(?int $applicantId): void
    {
        if ($applicantId === null) {
            return;
        }

        $applicant = User::find($applicantId);

        if ($applicant === null) {
            return;
        }

        $applications = Application::query()
            ->where('applicant_id', $applicantId)
            ->whereIn('status', [
                ApplicationStatus::RevisionRequested->value,
                ApplicationStatus::Approved->value,
                ApplicationStatus::Rejected->value,
            ])
            ->latest('id')
            ->limit(4)
            ->get();

        foreach ($applications as $application) {
            Notification::sendNow(
                $applicant,
                new ApplicationStatusChanged($application, $application->status, 'Contoh catatan dari penilai.'),
            );
        }
    }

    private function decisionFor(ApplicationStatus $status): ?ReviewDecision
    {
        return match ($status) {
            ApplicationStatus::Approved => ReviewDecision::Approved,
            ApplicationStatus::Rejected => ReviewDecision::Rejected,
            ApplicationStatus::RevisionRequested => ReviewDecision::RevisionRequested,
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function log(
        int $applicationId,
        int $actorId,
        LogAction $action,
        ?ApplicationStatus $from,
        ?ApplicationStatus $to,
        int $revision,
        Carbon $at,
        ?string $note = null,
    ): array {
        return [
            'application_id' => $applicationId,
            'actor_id' => $actorId,
            'action' => $action->value,
            'from_status' => $from?->value,
            'to_status' => $to?->value,
            'revision_no' => $revision,
            'note' => $note,
            'created_at' => $at,
        ];
    }

    /**
     * Daftar status yang sudah dilipatgandakan sesuai bobotnya, supaya
     * pengundian cukup dengan array_rand.
     *
     * @return list<string>
     */
    private function weightedStatuses(): array
    {
        $pool = [];

        foreach (self::STATUS_WEIGHTS as $status => $weight) {
            $pool = [...$pool, ...array_fill(0, $weight, $status)];
        }

        return $pool;
    }

    private function personName(int $index): string
    {
        $first = ['Andi', 'Budi', 'Citra', 'Dewi', 'Eka', 'Fajar', 'Gita', 'Hadi', 'Indah', 'Joko', 'Kartika', 'Lestari', 'Mira', 'Nanda', 'Oki', 'Putri', 'Rizal', 'Sari', 'Tono', 'Wulan'];
        $last = ['Pratama', 'Wijaya', 'Nugroho', 'Santoso', 'Hidayat', 'Kusuma', 'Halim', 'Saputra', 'Maulana', 'Permana', 'Susanto', 'Rahayu'];

        return $first[$index % count($first)].' '.$last[intdiv($index, count($first)) % count($last)];
    }

    /**
     * @return list<string>
     */
    private function companyPool(): array
    {
        return [
            'PT Sinar Nusantara', 'PT Bumi Sejahtera', 'CV Karya Mandiri', 'PT Cahaya Abadi',
            'PT Graha Persada', 'CV Tirta Jaya', 'PT Anugerah Teknik', 'PT Mitra Sentosa',
            'CV Bina Karsa', 'PT Puspa Indah', 'PT Wana Lestari', 'CV Surya Kencana',
        ];
    }

    /**
     * @return list<string>
     */
    private function titlePool(): array
    {
        return [
            'Permohonan kelayakan operasi gudang penyimpanan',
            'Permohonan kelayakan bangunan kantor cabang',
            'Permohonan kelayakan instalasi pengolahan limbah',
            'Permohonan kelayakan peralatan produksi',
            'Permohonan kelayakan konstruksi gedung bertingkat',
            'Permohonan kelayakan fasilitas bongkar muat',
            'Permohonan kelayakan sarana penunjang produksi',
            'Permohonan kelayakan area penyimpanan bahan baku',
            'Permohonan kelayakan jaringan distribusi internal',
            'Permohonan kelayakan unit pendukung operasional',
        ];
    }

    /**
     * @return list<string>
     */
    private function notePool(): array
    {
        return [
            'Seluruh persyaratan administrasi telah terpenuhi.',
            'Dokumen teknis sesuai dengan ketentuan yang berlaku.',
            'Lampiran denah lokasi belum terbaca dengan jelas.',
            'Perlu melampirkan hasil pemeriksaan terakhir.',
            'Data pendukung tidak sesuai dengan berkas utama.',
            'Persyaratan dasar belum terpenuhi sehingga tidak dapat dilanjutkan.',
            'Berkas telah diperiksa dan dinyatakan memenuhi syarat.',
            'Mohon melengkapi surat pernyataan penanggung jawab.',
        ];
    }
}
