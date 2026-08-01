<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\Permission;
use App\Models\Application;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Penyusun kueri daftar permohonan.
 *
 * Dipakai bersama oleh endpoint daftar dan proses ekspor. Kalau aturan
 * penyaringan maupun batas keterlihatan ditulis dua kali, berkas ekspor
 * cepat atau lambat akan memuat baris yang tidak boleh dilihat pemintanya.
 */
class ApplicationQuery
{
    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Application>
     */
    public function build(User $viewer, array $filters = []): Builder
    {
        return Application::query()
            ->unless(
                $viewer->can(Permission::ViewAnyApplication->value),
                // Pemohon hanya boleh melihat berkasnya sendiri.
                fn (Builder $query) => $query->ownedBy($viewer),
            )
            ->when($this->value($filters, 'status'), fn (Builder $query, $status) => $query->where('status', $status))
            ->when($this->value($filters, 'document_type_id'), fn (Builder $query, $type) => $query->where('document_type_id', $type))
            ->when($this->value($filters, 'reviewer_id'), fn (Builder $query, $reviewer) => $query->where('reviewer_id', $reviewer))
            ->when($this->value($filters, 'from'), fn (Builder $query, $from) => $query->whereDate('created_at', '>=', $from))
            ->when($this->value($filters, 'to'), fn (Builder $query, $to) => $query->whereDate('created_at', '<=', $to))
            ->when($this->value($filters, 'q'), function (Builder $query, string $keyword): void {
                $like = '%'.$keyword.'%';
                $query->where(fn (Builder $inner) => $inner->where('title', 'ilike', $like)->orWhere('code', 'ilike', $like));
            })
            ->when($this->value($filters, 'queue') === 'open', fn (Builder $query) => $query->openQueue())
            ->when($this->value($filters, 'queue') === 'mine', fn (Builder $query) => $query->assignedTo($viewer));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function value(array $filters, string $key): mixed
    {
        $value = $filters[$key] ?? null;

        return $value === '' ? null : $value;
    }
}
