<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationLog;
use App\Models\ApplicationReview;
use Illuminate\Support\Collection;

/**
 * Penyusun riwayat sebuah permohonan.
 *
 * Seluruh pembacaan di sini dirancang dengan jumlah kueri tetap, tidak
 * bergantung pada banyaknya revisi, agar permohonan dengan riwayat panjang
 * tidak memicu ledakan kueri.
 */
class ApplicationHistoryService
{
    /**
     * Lini masa perubahan permohonan, terlama lebih dahulu.
     *
     * @return Collection<int, ApplicationLog>
     */
    public function timeline(Application $application): Collection
    {
        return $application->logs()
            ->with('actor:id,name')
            ->orderBy('id')
            ->get();
    }

    /**
     * Seluruh catatan dan keputusan penilaian atas permohonan.
     *
     * @return Collection<int, ApplicationReview>
     */
    public function reviews(Application $application): Collection
    {
        return $application->reviews()
            ->with('reviewer:id,name')
            ->orderBy('id')
            ->get();
    }

    /**
     * Riwayat revisi: dokumen dan catatan penilaian dikelompokkan per revisi.
     *
     * Pengelompokan dikerjakan di memori setelah dua kueri, bukan dengan
     * mengueri ulang untuk setiap revisi.
     *
     * @return Collection<int, array{revision_no: int, label: string, is_current: bool, documents: Collection<int, ApplicationDocument>, reviews: Collection<int, ApplicationReview>}>
     */
    public function revisions(Application $application): Collection
    {
        $documents = $application->documents()
            ->with('uploader:id,name')
            ->orderBy('id')
            ->get()
            ->groupBy('revision_no');

        $reviews = $application->reviews()
            ->with('reviewer:id,name')
            ->orderBy('id')
            ->get()
            ->groupBy('revision_no');

        return Collection::range(0, $application->current_revision)
            ->map(fn (int $revision): array => [
                'revision_no' => $revision,
                'label' => $revision === 0 ? 'Pengajuan awal' : sprintf('Revisi ke-%d', $revision),
                'is_current' => $revision === $application->current_revision,
                'documents' => $documents->get($revision, new Collection),
                'reviews' => $reviews->get($revision, new Collection),
            ]);
    }
}
