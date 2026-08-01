<?php

declare(strict_types=1);

namespace App\Exports;

use App\Models\Application;
use App\Models\User;
use App\Queries\ApplicationQuery;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Ekspor daftar permohonan ke berkas Excel.
 *
 * Memakai FromQuery, bukan FromCollection, agar baris dibaca bertahap dari
 * basis data. Dengan begitu ekspor puluhan ribu baris tidak perlu memuat
 * seluruh datanya ke memori sekaligus.
 */
class ApplicationsExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    use Exportable;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        private readonly User $viewer,
        private readonly array $filters = [],
    ) {}

    /**
     * @return Builder<Application>
     */
    public function query(): Builder
    {
        return app(ApplicationQuery::class)
            ->build($this->viewer, $this->filters)
            ->with(['documentType:id,code,name', 'applicant:id,name,institution', 'reviewer:id,name'])
            ->orderBy('id');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Nomor Permohonan',
            'Judul',
            'Jenis Dokumen',
            'Pemohon',
            'Instansi',
            'Status',
            'Revisi',
            'Penilai',
            'Tanggal Dibuat',
            'Tanggal Dikirim',
            'Tanggal Keputusan',
        ];
    }

    /**
     * @param  Application  $row
     * @return list<string|int|null>
     */
    public function map($row): array
    {
        return [
            $row->code,
            $row->title,
            $row->documentType?->name,
            $row->applicant?->name,
            $row->applicant?->institution,
            $row->status->label(),
            $row->current_revision === 0 ? 'Pengajuan awal' : 'Revisi ke-'.$row->current_revision,
            $row->reviewer?->name,
            $row->created_at?->format('d/m/Y H:i'),
            $row->submitted_at?->format('d/m/Y H:i'),
            $row->decided_at?->format('d/m/Y H:i'),
        ];
    }
}
