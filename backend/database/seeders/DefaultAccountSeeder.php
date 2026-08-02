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
     * Surel akun bawaan.
     *
     * Dijadikan konstanta publik karena dirujuk pula oleh
     * PerformanceDatasetSeeder saat melekatkan sebagian data uji kepada akun
     * ini. Sebelumnya surelnya ditulis ulang di sana, sehingga mengganti
     * salah satu saja diam-diam memutus hubungan keduanya.
     */
    public const ADMIN_EMAIL = 'admin@gmail.com';

    public const REVIEWER_EMAIL = 'penilai@gmail.com';

    public const APPLICANT_EMAIL = 'pemohon@gmail.com';

    /**
     * Kata sandi seragam untuk seluruh akun bawaan.
     */
    public const DEFAULT_PASSWORD = 'password123';

    /**
     * @var list<array{name: string, email: string, role: UserRole, institution: string|null}>
     */
    private const ACCOUNTS = [
        [
            'name' => 'Administrator Sistem',
            'email' => self::ADMIN_EMAIL,
            'role' => UserRole::Admin,
            'institution' => null,
        ],
        [
            'name' => 'Budi Penilai',
            'email' => self::REVIEWER_EMAIL,
            'role' => UserRole::Penilai,
            'institution' => null,
        ],
        [
            'name' => 'Sari Pemohon',
            'email' => self::APPLICANT_EMAIL,
            'role' => UserRole::Pemohon,
            'institution' => 'PT Sinar Nusantara',
        ],
    ];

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
