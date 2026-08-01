<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Urutan seeder mengikuti ketergantungan datanya: peran dan hak akses
     * harus tersedia sebelum akun apa pun dapat diberi peran.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            DefaultAccountSeeder::class,
            DocumentTypeSeeder::class,
        ]);
    }
}
