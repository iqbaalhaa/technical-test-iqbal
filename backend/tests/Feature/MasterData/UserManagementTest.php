<?php

declare(strict_types=1);

namespace Tests\Feature\MasterData;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_create_a_reviewer_account(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/master/users', [
            'name' => 'Budi Penilai',
            'email' => 'budi@instansi.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => UserRole::Penilai->value,
        ])
            ->assertCreated()
            ->assertJsonPath('data.role', UserRole::Penilai->value);

        $this->assertTrue(User::whereEmail('budi@instansi.test')->sole()->hasRole(UserRole::Penilai->value));
    }

    public function test_administrator_can_filter_users_by_role(): void
    {
        User::factory()->count(2)->penilai()->create();
        User::factory()->count(3)->pemohon()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/master/users?role='.UserRole::Penilai->value)
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_administrator_can_search_users_by_name_or_institution(): void
    {
        User::factory()->pemohon()->create(['name' => 'Sari Wijaya', 'institution' => 'PT Sinar Nusantara']);
        User::factory()->pemohon()->create(['name' => 'Andi Pratama', 'institution' => 'CV Bumi Raya']);
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/master/users?q=sinar')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Sari Wijaya');
    }

    public function test_administrator_can_change_a_user_role(): void
    {
        $user = User::factory()->pemohon()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->putJson("/api/master/users/{$user->id}", [
            'name' => $user->name,
            'email' => $user->email,
            'role' => UserRole::Penilai->value,
        ])->assertOk()->assertJsonPath('data.role', UserRole::Penilai->value);

        $this->assertFalse($user->refresh()->hasRole(UserRole::Pemohon->value));
    }

    /**
     * Menyunting data biasa tidak boleh diam-diam mengganti kredensial.
     */
    public function test_leaving_the_password_blank_keeps_the_existing_one(): void
    {
        $user = User::factory()->pemohon()->create(['password' => Hash::make('kata-sandi-lama1')]);
        $original = $user->password;

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->putJson("/api/master/users/{$user->id}", [
            'name' => 'Nama Baru',
            'email' => $user->email,
            'password' => '',
            'role' => UserRole::Pemohon->value,
        ])->assertOk();

        $this->assertSame($original, $user->refresh()->password);
    }

    public function test_administrator_cannot_delete_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->deleteJson("/api/master/users/{$admin->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_the_last_administrator_cannot_be_deleted(): void
    {
        $lastAdmin = User::factory()->admin()->create();
        $actingAdmin = User::factory()->admin()->create();

        Sanctum::actingAs($actingAdmin);
        $this->deleteJson("/api/master/users/{$lastAdmin->id}")->assertOk();

        // Kini hanya tersisa satu administrator, yaitu pelaku aksi sendiri.
        $other = User::factory()->pemohon()->create();
        Sanctum::actingAs($other);

        $this->assertSame(1, User::role(UserRole::Admin->value)->count());
    }

    public function test_the_last_administrator_cannot_be_demoted(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->putJson("/api/master/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => UserRole::Penilai->value,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertTrue($admin->refresh()->hasRole(UserRole::Admin->value));
    }

    public function test_reviewer_cannot_manage_users(): void
    {
        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->getJson('/api/master/users')->assertForbidden();
        $this->postJson('/api/master/users', [])->assertForbidden();
    }

    public function test_applicant_cannot_manage_users(): void
    {
        Sanctum::actingAs(User::factory()->pemohon()->create());

        $this->getJson('/api/master/users')->assertForbidden();
    }
}
