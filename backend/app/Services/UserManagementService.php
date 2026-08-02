<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Pengelolaan akun pengguna oleh Administrator.
 *
 * Aturan pengamannya diletakkan di sini, bukan di controller, agar tidak
 * ada jalur lain yang bisa menghapus administrator terakhir dari sistem.
 */
class UserManagementService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User
    {
        $role = UserRole::from((string) $data['role']);

        $user = User::create(Arr::except($data, ['role']));
        $user->assignRole($role->value);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): User
    {
        $role = UserRole::from((string) $data['role']);

        if ($this->wouldRemoveLastAdmin($user, $role)) {
            throw ValidationException::withMessages([
                'role' => 'Peran administrator terakhir tidak dapat diubah. Angkat administrator lain terlebih dahulu.',
            ]);
        }

        // Kata sandi hanya diganti bila memang diisi, sehingga penyuntingan
        // data biasa tidak diam-diam mengubah kredensial pengguna.
        $attributes = Arr::except($data, ['role']);

        if (blank($attributes['password'] ?? null)) {
            unset($attributes['password']);
        }

        $user->update($attributes);
        $user->syncRoles($role->value);

        return $user->refresh();
    }

    public function delete(User $user, User $actor): void
    {
        if ($user->is($actor)) {
            throw ValidationException::withMessages([
                'user' => 'Anda tidak dapat menghapus akun Anda sendiri.',
            ]);
        }

        if ($this->wouldRemoveLastAdmin($user, null)) {
            throw ValidationException::withMessages([
                'user' => 'Administrator terakhir tidak dapat dihapus. Angkat administrator lain terlebih dahulu.',
            ]);
        }

        // Permohonan beserta riwayatnya adalah dokumen resmi yang harus tetap
        // dapat ditelusuri, sehingga pemiliknya tidak boleh ikut terhapus.
        if ($user->applications()->exists()) {
            throw ValidationException::withMessages([
                'user' => 'Pengguna ini masih memiliki permohonan sehingga tidak dapat dihapus.',
            ]);
        }

        $user->delete();
    }

    /**
     * Memeriksa apakah tindakan akan menyisakan sistem tanpa administrator.
     *
     * @param  UserRole|null  $nextRole  Peran baru pengguna, atau null bila akan dihapus.
     */
    private function wouldRemoveLastAdmin(User $user, ?UserRole $nextRole): bool
    {
        if (!$user->hasRole(UserRole::Admin->value)) {
            return false;
        }

        if ($nextRole === UserRole::Admin) {
            return false;
        }

        return User::role(UserRole::Admin->value)->count() <= 1;
    }
}
