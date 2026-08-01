<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();

            // Revisi keberapa yang dinilai, agar catatan lama tetap melekat
            // pada berkas versi yang bersangkutan.
            $table->unsignedSmallInteger('revision_no')->default(0);

            // Kosong berarti catatan biasa tanpa keputusan.
            $table->string('decision', 32)->nullable();
            $table->text('note');
            $table->timestamps();

            $table->index(['application_id', 'id']);
            $table->index(['reviewer_id', 'created_at']);
            $table->index(['decision', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_reviews');
    }
};
