<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LogAction;
use App\Models\Application;
use App\Models\DocumentType;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Penyusunan permohonan oleh pemohon: pembuatan draf, penyuntingan, dan
 * penghapusan. Perubahan status ditangani ApplicationStatusService.
 */
class ApplicationService
{
    public function __construct(
        private readonly ApplicationAuditLogger $logger,
        private readonly DocumentStorageService $documents,
    ) {}

    /**
     * @param  array{document_type_id: int, title: string, description?: string|null}  $data
     */
    public function create(User $applicant, array $data): Application
    {
        return DB::transaction(function () use ($applicant, $data): Application {
            $application = Application::create([
                ...$data,
                'applicant_id' => $applicant->id,
                // Nomor sementara; diganti nomor pasti setelah id terbit.
                'code' => 'TMP-'.uniqid(),
            ]);

            $application->update(['code' => $this->buildCode($application)]);

            $this->logger->record(
                application: $application,
                actor: $applicant,
                action: LogAction::Created,
            );

            return $application;
        });
    }

    /**
     * @param  array{document_type_id?: int, title?: string, description?: string|null}  $data
     */
    public function update(Application $application, array $data, User $actor): Application
    {
        return DB::transaction(function () use ($application, $data, $actor): Application {
            $application->update($data);

            $this->logger->record(
                application: $application,
                actor: $actor,
                action: LogAction::Updated,
            );

            return $application;
        });
    }

    /**
     * Menghapus draf beserta seluruh berkas yang menyertainya.
     */
    public function delete(Application $application): void
    {
        DB::transaction(function () use ($application): void {
            $this->documents->deleteAllFor($application);
            $application->delete();
        });
    }

    /**
     * Menyusun nomor permohonan, mis. SKO-2026-000123.
     *
     * Nomor urut diambil dari id baris sehingga tidak mungkin bentrok
     * walaupun banyak permohonan dibuat pada saat bersamaan.
     */
    private function buildCode(Application $application): string
    {
        $type = $application->documentType ?? DocumentType::findOrFail($application->document_type_id);

        return sprintf('%s-%s-%06d', $type->code, $application->created_at->format('Y'), $application->id);
    }
}
