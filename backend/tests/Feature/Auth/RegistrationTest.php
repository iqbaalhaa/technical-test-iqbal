<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_an_applicant_account_and_returns_a_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Sari Pemohon',
            'email' => 'sari@contoh.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'institution' => 'PT Sinar Nusantara',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.email', 'sari@contoh.test')
            ->assertJsonPath('data.role', UserRole::Pemohon->value)
            ->assertJsonStructure(['message', 'token', 'data' => ['id', 'role', 'permissions']]);

        $this->assertTrue(User::whereEmail('sari@contoh.test')->sole()->hasRole(UserRole::Pemohon->value));
    }

    public function test_registration_rejects_a_duplicate_email(): void
    {
        User::factory()->pemohon()->create(['email' => 'sari@contoh.test']);

        $this->postJson('/api/auth/register', [
            'name' => 'Sari Kedua',
            'email' => 'sari@contoh.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_registration_rejects_an_unconfirmed_password(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Sari Pemohon',
            'email' => 'sari@contoh.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'berbeda123',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_registration_rejects_a_password_without_digits(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Sari Pemohon',
            'email' => 'sari@contoh.test',
            'password' => 'rahasiarahasia',
            'password_confirmation' => 'rahasiarahasia',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    /**
     * Registrasi publik tidak boleh menjadi jalan pintas memperoleh peran
     * internal, sehingga kolom role yang dikirim klien harus diabaikan.
     */
    public function test_registration_ignores_a_role_supplied_by_the_client(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Penyusup',
            'email' => 'penyusup@contoh.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => UserRole::Admin->value,
        ])->assertCreated()->assertJsonPath('data.role', UserRole::Pemohon->value);

        $this->assertFalse(User::whereEmail('penyusup@contoh.test')->sole()->hasRole(UserRole::Admin->value));
    }
}
