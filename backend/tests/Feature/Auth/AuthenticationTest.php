<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_a_token_for_valid_credentials(): void
    {
        User::factory()->penilai()->create(['email' => 'budi@contoh.test']);

        $this->postJson('/api/auth/login', [
            'email' => 'budi@contoh.test',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('data.role', UserRole::Penilai->value)
            ->assertJsonStructure(['message', 'token', 'data']);
    }

    public function test_login_rejects_an_invalid_password(): void
    {
        User::factory()->pemohon()->create(['email' => 'sari@contoh.test']);

        $this->postJson('/api/auth/login', [
            'email' => 'sari@contoh.test',
            'password' => 'salah-sekali',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_login_rejects_an_unknown_email(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'tidak-ada@contoh.test',
            'password' => 'password',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_current_user_endpoint_requires_a_token(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_current_user_endpoint_exposes_the_role_and_permissions(): void
    {
        Sanctum::actingAs(User::factory()->penilai()->create());

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.role', UserRole::Penilai->value)
            ->assertJsonPath('data.role_label', UserRole::Penilai->label())
            ->assertJsonFragment([Permission::ApproveApplication->value]);
    }

    /**
     * Hak akses milik peran lain tidak boleh ikut terbawa.
     */
    public function test_applicant_does_not_receive_reviewer_permissions(): void
    {
        Sanctum::actingAs(User::factory()->pemohon()->create());

        $permissions = $this->getJson('/api/auth/me')->assertOk()->json('data.permissions');

        $this->assertContains(Permission::CreateApplication->value, $permissions);
        $this->assertNotContains(Permission::ApproveApplication->value, $permissions);
        $this->assertNotContains(Permission::ManageUser->value, $permissions);
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->pemohon()->create(['email' => 'sari@contoh.test']);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'sari@contoh.test',
            'password' => 'password',
        ])->json('token');

        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        $this->assertSame(0, $user->tokens()->count());

        // Guard menyimpan pengguna yang sudah dikenali selama satu proses
        // pengujian, sedangkan pada permintaan HTTP sungguhan setiap
        // permintaan selalu dimulai dari keadaan kosong.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }
}
