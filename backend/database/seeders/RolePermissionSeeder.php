<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Permission;
use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menanam seluruh peran beserta hak aksesnya.
 *
 * Sumber kebenaran daftar hak akses adalah enum UserRole dan Permission,
 * bukan berkas seeder ini, sehingga penambahan hak akses cukup dilakukan
 * pada satu tempat.
 */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permission::cases() as $permission) {
            PermissionModel::findOrCreate($permission->value, 'web');
        }

        foreach (UserRole::cases() as $role) {
            $model = RoleModel::findOrCreate($role->value, 'web');
            $model->syncPermissions(array_column($role->permissions(), 'value'));
        }
    }
}
