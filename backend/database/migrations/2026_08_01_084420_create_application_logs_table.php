<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();

            // Pelaku dibiarkan kosong bila akunnya kelak dihapus; barisnya
            // sendiri tidak boleh ikut hilang karena bersifat catatan audit.
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('action', 32);
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32)->nullable();
            $table->unsignedSmallInteger('revision_no')->default(0);
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            // Tabel ini yang tumbuh paling cepat. Indeks disusun mengikuti dua
            // pembacaan utamanya: lini masa satu permohonan, dan histori
            // seluruh penilaian yang diurutkan waktu.
            $table->index(['application_id', 'id']);
            $table->index(['action', 'created_at']);
            $table->index(['actor_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_logs');
    }
};
