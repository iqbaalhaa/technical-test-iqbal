<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\Permission;
use App\Models\Application;
use App\Models\User;

/**
 * Penghitung angka penanda pada menu samping.
 *
 * Yang dihitung selalu berkas yang menunggu tindakan pengguna yang sedang
 * masuk, bukan jumlah seluruh baris pada halaman tujuan. Dengan begitu angka
 * di menu terbaca sebagai "sebanyak ini yang perlu Anda kerjakan", bukan
 * pengulangan isi tabel yang sudah terlihat begitu menunya dibuka.
 *
 * Angkanya tidak disimpan pada cache. Nilainya berubah persis sesudah
 * pengguna mengambil atau mengirim berkas, dan penanda yang tertinggal sesaat
 * lebih membingungkan daripada dua kueri COUNT yang keduanya bersandar pada
 * indeks kolom status.
 */
class NavigationCounterService
{
    /**
     * Menu yang tidak relevan bagi peran pengguna tidak disertakan sama
     * sekali, sehingga frontend cukup menampilkan apa yang dikirim.
     *
     * @return array<string, array{total: int, label: string}>
     */
    public function forUser(User $user): array
    {
        return array_filter([
            'applications' => $this->applicationCounter($user),
            'review_queue' => $this->reviewQueueCounter($user),
        ]);
    }

    /**
     * Penanda untuk menu daftar permohonan.
     *
     * Maknanya berbeda menurut kewenangan, sebab "yang perlu dikerjakan"
     * memang berbeda bagi tiap peran: pemohon menyelesaikan berkasnya
     * sendiri, penilai memutuskan berkas yang sudah diambilnya, sedangkan
     * administrator mengawasi berkas yang belum tersentuh penilai mana pun.
     *
     * @return array{total: int, label: string}|null
     */
    private function applicationCounter(User $user): ?array
    {
        if (!$user->can(Permission::ViewAnyApplication->value)) {
            if (!$user->can(Permission::ViewOwnApplication->value)) {
                return null;
            }

            return $this->counter(
                Application::query()
                    ->ownedBy($user)
                    ->withStatus([ApplicationStatus::Draft, ApplicationStatus::RevisionRequested])
                    ->count(),
                'Menunggu tindakan Anda',
            );
        }

        if ($user->can(Permission::ClaimReview->value)) {
            return $this->counter(
                Application::query()
                    ->assignedTo($user)
                    ->withStatus([ApplicationStatus::UnderReview])
                    ->count(),
                'Sedang Anda nilai',
            );
        }

        return $this->counter(
            Application::query()
                ->withStatus([ApplicationStatus::Submitted])
                ->count(),
            'Belum diperiksa penilai',
        );
    }

    /**
     * Penanda untuk menu antrean penilaian, yaitu berkas yang masih bebas
     * diambil siapa pun. Hanya berarti bagi pemegang hak mengambil berkas.
     *
     * @return array{total: int, label: string}|null
     */
    private function reviewQueueCounter(User $user): ?array
    {
        if (!$user->can(Permission::ClaimReview->value)) {
            return null;
        }

        return $this->counter(
            Application::query()->openQueue()->count(),
            'Belum dipegang penilai mana pun',
        );
    }

    /**
     * @return array{total: int, label: string}
     */
    private function counter(int $total, string $label): array
    {
        return ['total' => $total, 'label' => $label];
    }
}
