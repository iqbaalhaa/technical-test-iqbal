<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Menangani pendaftaran, pemeriksaan kredensial, dan penerbitan token.
 *
 * Controller sengaja tidak memuat logika ini agar aturan yang sama dapat
 * dipakai ulang dari perintah artisan maupun seeder tanpa duplikasi.
 */
class AuthService
{
    /**
     * Nama token yang diterbitkan untuk klien aplikasi.
     */
    private const TOKEN_NAME = 'api';

    /**
     * Mendaftarkan pemohon baru.
     *
     * Registrasi publik selalu menghasilkan akun berperan Pemohon. Akun
     * Penilai dan Administrator diterbitkan Administrator lewat master data,
     * sebab keduanya merupakan pihak internal instansi.
     *
     * @param  array{name: string, email: string, password: string, institution?: string|null, phone?: string|null}  $data
     */
    public function register(array $data): User
    {
        $user = User::create($data);
        $user->assignRole(UserRole::selfRegisterable()->value);

        return $user;
    }

    /**
     * Memeriksa kredensial dan mengembalikan pengguna yang cocok.
     *
     * @param  array{email: string, password: string}  $credentials
     *
     * @throws ValidationException bila kredensial tidak cocok
     */
    public function authenticate(array $credentials): User
    {
        $user = User::where('email', $credentials['email'])->first();

        if ($user === null || !Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        return $user;
    }

    /**
     * Menerbitkan token akses baru bagi pengguna.
     */
    public function issueToken(User $user): string
    {
        return $user->createToken(self::TOKEN_NAME)->plainTextToken;
    }

    /**
     * Mencabut token yang sedang dipakai pengguna.
     */
    public function revokeCurrentToken(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }
}
