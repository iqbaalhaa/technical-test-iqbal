<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Notification;

/**
 * Pemberitahuan perubahan status permohonan.
 *
 * Diantrekan agar permintaan yang memicunya tidak ikut menunggu proses
 * pengiriman selesai. Isi pesannya disusun sesuai sudut pandang penerima:
 * pemohon perlu tahu apa yang harus dilakukan berikutnya, penilai perlu
 * tahu ada berkas yang kembali ke mejanya.
 *
 * Kontraknya ShouldQueueAfterCommit, bukan ShouldQueue biasa. Alasannya:
 * ApplicationStatusService::transition() memang sudah mengirim pemberitahuan
 * di luar transaksinya sendiri, tetapi pemanggilnya bisa saja membungkus
 * transisi itu dalam transaksi yang lebih luas. ApplicationReviewService
 * melakukan tepat hal itu. Bila transaksi luar tersebut dibatalkan, statusnya
 * kembali seperti semula namun pesannya terlanjur masuk ke antrean, sebab
 * Redis tidak ikut dibatalkan oleh rollback basis data. Penerimanya lalu
 * membaca kabar yang tidak pernah terjadi.
 *
 * Kontrak ini menunda penyerahan job ke antrean sampai transaksi paling luar
 * benar-benar tersimpan. Dipilih di sini, bukan lewat `after_commit` pada
 * config/queue.php, karena cakupannya sesempit mungkin: hanya notifikasi
 * inilah yang lahir dari dalam transaksi, sedangkan pekerjaan lain seperti
 * ekspor Excel justru dimulai di luar transaksi dan tidak perlu ditunda.
 */
class ApplicationStatusChanged extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(
        private readonly Application $application,
        private readonly ApplicationStatus $status,
        private readonly ?string $note = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'application_id' => $this->application->id,
            'application_code' => $this->application->code,
            'application_title' => $this->application->title,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'title' => $this->title(),
            'body' => $this->body(),
            'note' => $this->note,
        ];
    }

    private function title(): string
    {
        return match ($this->status) {
            ApplicationStatus::Submitted => 'Permohonan revisi telah dikirim ulang',
            ApplicationStatus::RevisionRequested => 'Permohonan Anda perlu diperbaiki',
            ApplicationStatus::Approved => 'Permohonan Anda disetujui',
            ApplicationStatus::Rejected => 'Permohonan Anda ditolak',
            default => 'Status permohonan berubah',
        };
    }

    private function body(): string
    {
        return match ($this->status) {
            ApplicationStatus::Submitted => sprintf(
                'Pemohon telah mengirim ulang perbaikan untuk permohonan %s.',
                $this->application->code,
            ),
            ApplicationStatus::RevisionRequested => sprintf(
                'Permohonan %s dikembalikan untuk diperbaiki. Silakan unggah dokumen perbaikan lalu kirim ulang.',
                $this->application->code,
            ),
            ApplicationStatus::Approved => sprintf(
                'Permohonan %s telah disetujui dan dokumennya diterbitkan.',
                $this->application->code,
            ),
            ApplicationStatus::Rejected => sprintf(
                'Permohonan %s ditolak. Anda dapat mengajukan permohonan baru.',
                $this->application->code,
            ),
            default => sprintf('Status permohonan %s telah berubah.', $this->application->code),
        };
    }
}
