<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\DocumentType;
use Illuminate\Database\Seeder;

/**
 * Master data jenis dokumen kelayakan yang dapat dimohonkan.
 */
class DocumentTypeSeeder extends Seeder
{
    /**
     * @var list<array{code: string, name: string, description: string}>
     */
    private const TYPES = [
        [
            'code' => 'SKO',
            'name' => 'Sertifikat Kelayakan Operasi',
            'description' => 'Pernyataan kelayakan sebuah instalasi atau fasilitas untuk mulai dioperasikan.',
        ],
        [
            'code' => 'SLF',
            'name' => 'Sertifikat Laik Fungsi Bangunan',
            'description' => 'Pernyataan bahwa bangunan telah memenuhi persyaratan teknis dan laik difungsikan.',
        ],
        [
            'code' => 'SKK',
            'name' => 'Sertifikat Kelayakan Konstruksi',
            'description' => 'Penilaian kelayakan struktur bangunan atau konstruksi yang telah diselesaikan.',
        ],
        [
            'code' => 'IPL',
            'name' => 'Izin Pengelolaan Limbah',
            'description' => 'Persetujuan atas tata cara pengelolaan limbah hasil kegiatan usaha.',
        ],
        [
            'code' => 'SKP',
            'name' => 'Sertifikat Kelayakan Peralatan',
            'description' => 'Pemeriksaan kelayakan peralatan dan mesin produksi sebelum digunakan.',
        ],
        [
            'code' => 'IPB',
            'name' => 'Izin Pemanfaatan Bangunan',
            'description' => 'Persetujuan pemanfaatan bangunan sesuai peruntukan yang diajukan.',
        ],
    ];

    public function run(): void
    {
        foreach (self::TYPES as $type) {
            DocumentType::firstOrCreate(['code' => $type['code']], $type);
        }
    }
}
