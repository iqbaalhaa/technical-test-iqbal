<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_types', function (Blueprint $table): void {
            $table->id();
            // Kode dipakai sebagai awalan nomor permohonan, mis. SKO-2026-000123.
            $table->string('code', 16)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            // Jenis dokumen yang tidak lagi dilayani cukup dinonaktifkan,
            // bukan dihapus, agar permohonan lama tetap dapat ditelusuri.
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_types');
    }
};
