<?php

declare(strict_types=1);

use App\Enums\ApplicationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table): void {
            $table->id();
            // Nomor permohonan yang dipakai pemohon dan penilai untuk saling
            // merujuk, mis. SKO-2026-000123.
            $table->string('code', 32)->unique();

            $table->foreignId('applicant_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('document_type_id')->constrained('document_types')->restrictOnDelete();

            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status', 32)->default(ApplicationStatus::Draft->value);

            // Bertambah setiap kali penilai meminta perbaikan. Nilai 0 berarti
            // berkas masih pengajuan awal.
            $table->unsignedSmallInteger('current_revision')->default(0);

            // Penilai yang sedang memegang berkas. Terisi saat permohonan
            // diambil dari antrean dan tetap melekat setelahnya, agar berkas
            // yang direvisi kembali kepada penilai yang sama.
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('claimed_at')->nullable();

            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            // Pola kueri yang paling sering dipakai: antrean penilai yang
            // diurutkan waktu, daftar milik pemohon, dan berkas yang sedang
            // dipegang seorang penilai.
            $table->index(['status', 'created_at']);
            $table->index(['applicant_id', 'status']);
            $table->index(['reviewer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
