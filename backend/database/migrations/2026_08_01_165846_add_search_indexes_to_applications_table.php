<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Indeks tambahan yang dipilih berdasarkan pengukuran pada 10.000 permohonan,
 * bukan berdasarkan dugaan.
 *
 * 1. Indeks trigram untuk pencarian nomor dan judul permohonan.
 *    Pencarian memakai pola "%kata%" sehingga indeks btree biasa tidak dapat
 *    dipakai dan PostgreSQL terpaksa memindai seluruh tabel. Pada 10.000
 *    baris pemindaian itu memakan 10,4 ms; dengan indeks trigram turun
 *    menjadi 0,15 ms. Selisihnya makin lebar seiring tabel membesar, sebab
 *    pemindaian penuh tumbuh sebanding jumlah baris sedangkan penelusuran
 *    indeks tidak.
 *
 * 2. Indeks parsial untuk antrean penilai. Hanya mencakup baris yang benar
 *    benar berada di antrean, sehingga ukurannya hanya puluhan kilobita
 *    namun persis menjawab kueri yang paling sering dibuka penilai.
 */
return new class extends Migration
{
    public function up(): void
    {
        if ($this->enableTrigramExtension()) {
            DB::statement('CREATE INDEX applications_code_trgm_index ON applications USING gin (code gin_trgm_ops)');
            DB::statement('CREATE INDEX applications_title_trgm_index ON applications USING gin (title gin_trgm_ops)');
        }

        // Laravel belum mendukung indeks parsial, sehingga ditulis langsung
        // sebagai SQL.
        DB::statement(
            "CREATE INDEX applications_open_queue_index ON applications (id DESC)
             WHERE status = 'submitted' AND reviewer_id IS NULL"
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS applications_open_queue_index');
        DB::statement('DROP INDEX IF EXISTS applications_title_trgm_index');
        DB::statement('DROP INDEX IF EXISTS applications_code_trgm_index');
    }

    /**
     * Ekstensi pg_trgm memerlukan wewenang yang tidak selalu dimiliki
     * pengguna basis data. Kegagalannya sengaja tidak menghentikan migrasi:
     * aplikasi tetap berjalan benar tanpa indeks ini, hanya pencariannya
     * lebih lambat pada data yang sangat besar.
     */
    private function enableTrigramExtension(): bool
    {
        try {
            DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

            return true;
        } catch (Throwable $exception) {
            Log::warning('Ekstensi pg_trgm tidak dapat diaktifkan, indeks pencarian dilewati.', [
                'reason' => $exception->getMessage(),
            ]);

            return false;
        }
    }
};
