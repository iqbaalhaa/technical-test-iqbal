<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();

            // Revisi keberapa berkas ini diunggah. Berkas revisi terdahulu
            // tetap disimpan agar riwayat perbaikan dapat ditelusuri.
            $table->unsignedSmallInteger('revision_no')->default(0);

            $table->string('original_name');
            $table->string('path');
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('size');
            // Sidik jari isi berkas, dipakai memastikan berkas tidak berubah.
            $table->string('checksum', 64);

            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['application_id', 'revision_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_documents');
    }
};
