<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\Permission;
use App\Enums\UserRole;
use PHPUnit\Framework\TestCase;

/**
 * Pemetaan peran ke hak akses adalah sumber kebenaran yang dipakai seeder
 * maupun rute, sehingga kesalahan di sini menyebar ke seluruh aplikasi.
 */
class UserRoleTest extends TestCase
{
    public function test_every_role_holds_at_least_one_permission(): void
    {
        foreach (UserRole::cases() as $role) {
            $this->assertNotEmpty($role->permissions(), "Peran {$role->value} tidak memiliki hak akses.");
        }
    }

    public function test_no_role_lists_the_same_permission_twice(): void
    {
        foreach (UserRole::cases() as $role) {
            $values = array_column($role->permissions(), 'value');

            $this->assertSame(array_unique($values), $values, "Peran {$role->value} memuat hak akses ganda.");
        }
    }

    public function test_master_data_permissions_belong_to_the_administrator_only(): void
    {
        $masterData = [Permission::ManageUser, Permission::ManageDocumentType];

        foreach ($masterData as $permission) {
            $this->assertContains($permission, UserRole::Admin->permissions());
            $this->assertNotContains($permission, UserRole::Pemohon->permissions());
            $this->assertNotContains($permission, UserRole::Penilai->permissions());
        }
    }

    public function test_decision_permissions_belong_to_the_reviewer_only(): void
    {
        $decisions = [
            Permission::ApproveApplication,
            Permission::RequestRevision,
            Permission::RejectApplication,
        ];

        foreach ($decisions as $permission) {
            $this->assertContains($permission, UserRole::Penilai->permissions());
            $this->assertNotContains($permission, UserRole::Pemohon->permissions());
            $this->assertNotContains($permission, UserRole::Admin->permissions());
        }
    }

    public function test_only_the_applicant_role_may_be_chosen_at_public_registration(): void
    {
        $this->assertSame(UserRole::Pemohon, UserRole::selfRegisterable());
    }

    public function test_every_role_has_a_readable_label(): void
    {
        foreach (UserRole::cases() as $role) {
            $this->assertNotSame('', $role->label());
        }
    }
}
