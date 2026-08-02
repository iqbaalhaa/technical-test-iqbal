<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LogAction;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Penyimpanan berkas dokumen permohonan.
 *
 * Berkas disimpan pada disk privat dengan nama acak, sedangkan nama asli
 * hanya dicatat di basis data. Ini mencegah nama berkas kiriman pengguna
 * ikut menentukan lokasi penyimpanan di server.
 */
class DocumentStorageService
{
    public function __construct(private readonly ApplicationAuditLogger $logger) {}

    public function store(Application $application, UploadedFile $file, User $uploader): ApplicationDocument
    {
        $revision = $application->current_revision;
        $directory = sprintf('applications/%d/rev-%d', $application->id, $revision);
        $filename = Str::uuid()->toString().'.'.$file->extension();

        $path = $file->storeAs($directory, $filename, ['disk' => $this->diskName()]);

        $displayName = $this->safeDisplayName($file);

        return DB::transaction(function () use ($application, $file, $uploader, $revision, $path, $displayName): ApplicationDocument {
            $document = $application->documents()->create([
                'revision_no' => $revision,
                'original_name' => $displayName,
                'path' => $path,
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size' => $file->getSize(),
                'checksum' => hash_file('sha256', $file->getRealPath()),
                'uploaded_by' => $uploader->id,
            ]);

            $this->logger->record(
                application: $application,
                actor: $uploader,
                action: LogAction::DocumentUploaded,
                note: $document->original_name,
            );

            return $document;
        });
    }

    public function delete(ApplicationDocument $document, User $actor): void
    {
        DB::transaction(function () use ($document, $actor): void {
            $this->logger->record(
                application: $document->application,
                actor: $actor,
                action: LogAction::DocumentRemoved,
                note: $document->original_name,
            );

            $this->disk()->delete($document->path);
            $document->delete();
        });
    }

    /**
     * Menghapus seluruh berkas milik sebuah permohonan.
     */
    public function deleteAllFor(Application $application): void
    {
        $this->disk()->deleteDirectory(sprintf('applications/%d', $application->id));
    }

    public function disk(): Filesystem
    {
        return Storage::disk($this->diskName());
    }

    /**
     * Menyusun nama tampilan berkas yang aman.
     *
     * Validasi menerima berkas berdasarkan isinya, sehingga isi PDF yang
     * dinamai "laporan.exe" tetap lolos. Nama tampilannya diselaraskan
     * dengan jenis isi yang sebenarnya agar berkas tidak pernah terunduh
     * memakai ekstensi yang menyesatkan.
     */
    private function safeDisplayName(UploadedFile $file): string
    {
        $extension = Str::lower($file->extension() ?: 'bin');
        $base = pathinfo(basename($file->getClientOriginalName()), PATHINFO_FILENAME);

        // Sisakan karakter yang lazim pada nama berkas saja.
        $base = trim((string) preg_replace('/[^\p{L}\p{N} ._-]+/u', '', $base));
        $base = $base === '' ? 'dokumen' : Str::limit($base, 120, '');

        return $base.'.'.$extension;
    }

    private function diskName(): string
    {
        return (string) config('documents.disk');
    }
}
