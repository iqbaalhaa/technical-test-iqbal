<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ExportStatus;
use App\Exports\ApplicationsExport;
use App\Models\Export;
use App\Queries\ApplicationQuery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

/**
 * Membuat berkas ekspor di latar belakang.
 *
 * Daftar permohonan dapat mencapai puluhan ribu baris, sehingga pembuatannya
 * tidak dikerjakan di dalam permintaan HTTP yang menunggu balasan.
 */
class GenerateApplicationsExport implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 600;

    public function __construct(private readonly Export $export) {}

    public function handle(ApplicationQuery $query): void
    {
        $this->export->update(['status' => ExportStatus::Processing]);

        $viewer = $this->export->user;
        $filters = $this->export->filters ?? [];

        $fileName = sprintf('permohonan-%s.xlsx', $this->export->created_at->format('Ymd-His'));
        $path = sprintf('exports/%d/%d-%s', $viewer->id, $this->export->id, $fileName);

        Excel::store(new ApplicationsExport($viewer, $filters), $path, config('documents.disk'));

        $this->export->update([
            'status' => ExportStatus::Completed,
            'file_name' => $fileName,
            'file_path' => $path,
            'row_count' => $query->build($viewer, $filters)->count(),
            'completed_at' => now(),
        ]);
    }

    /**
     * Kegagalan dicatat pada baris permintaan, supaya pemintanya melihat
     * sebabnya alih-alih menunggu berkas yang tidak akan pernah selesai.
     */
    public function failed(?Throwable $exception): void
    {
        $this->export->update([
            'status' => ExportStatus::Failed,
            'error_message' => $exception?->getMessage(),
        ]);
    }
}
