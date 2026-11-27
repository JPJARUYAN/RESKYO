<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_invalid_credentials_returns_401(): void
    {
        User::factory()->create([
            'email' => 'existing@reskyo.test',
            'password' => 'password',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'existing@reskyo.test',
            'password' => 'wrong-password',
        ])->assertStatus(401)->assertJsonPath('message', 'Invalid credentials.');
    }

    public function test_login_requires_valid_payload(): void
    {
        $this->postJson('/api/auth/login', ['email' => 'not-an-email'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_registration_requires_a_valid_role(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Bad Role',
            'email' => 'badrole@reskyo.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ])->assertStatus(422)->assertJsonValidationErrors('role');
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'dup@reskyo.test']);

        $this->postJson('/api/auth/register', [
            'name' => 'Duplicate',
            'email' => 'dup@reskyo.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'resident',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_logout_requires_authentication(): void
    {
        $this->postJson('/api/auth/logout')->assertStatus(401);
    }
}
