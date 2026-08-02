<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Menanam satu akun bawaan untuk tiap peran.
 *
 * Akun-akun inilah yang dicantumkan pada README agar penguji dapat langsung
 * mencoba seluruh alur tanpa perlu membuat data sendiri.
 */
class DefaultAccountSeeder extends Seeder
{
    /**
     * @var list<array{name: string, email: string, role: UserRole, institution: string|null}>
     */
    private const ACCOUNTS = [
        [
            'name' => 'Administrator Sistem',
            'email' => 'admin@persetujuan-dokumen.test',
            'role' => UserRole::Admin,
            'institution' => null,
        ],
        [
            'name' => 'Budi Penilai',
            'email' => 'penilai@persetujuan-dokumen.test',
            'role' => UserRole::Penilai,
            'institution' => null,
        ],
        [
            'name' => 'Sari Pemohon',
            'email' => 'pemohon@persetujuan-dokumen.test',
            'role' => UserRole::Pemohon,
            'institution' => 'PT Sinar Nusantara',
        ],
    ];

    /**
     * Kata sandi seragam untuk seluruh akun bawaan.
     */
    public const DEFAULT_PASSWORD = 'password123';

    public function run(): void
    {
        foreach (self::ACCOUNTS as $account) {
            $user = User::firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => self::DEFAULT_PASSWORD,
                    'institution' => $account['institution'],
                ],
            );

            $user->syncRoles($account['role']->value);
        }
    }
}
