<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_login_page(): void
    {
        $this->get('/login')->assertOk()->assertSee('RESKYO');
    }

    public function test_cdrrmo_can_login_and_reach_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_CDRRMO,
            'email' => 'admin@reskyo.test',
            'is_active' => true,
        ]);

        $this->post('/login', ['email' => 'admin@reskyo.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_resident_cannot_login_to_dashboard(): void
    {
        User::factory()->create(['role' => User::ROLE_RESIDENT, 'email' => 'r@reskyo.test']);

        $this->post('/login', ['email' => 'r@reskyo.test', 'password' => 'password'])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_cdrrmo_cannot_login(): void
    {
        User::factory()->create([
            'role' => User::ROLE_CDRRMO,
            'email' => 'off@reskyo.test',
            'is_active' => false,
        ]);

        $this->post('/login', ['email' => 'off@reskyo.test', 'password' => 'password'])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_guest_is_redirected_from_dashboard_routes(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/incidents')->assertRedirect('/login');
        $this->get('/reports/pdf')->assertRedirect('/login');
    }

    public function test_non_cdrrmo_authenticated_user_is_forbidden(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_RESIDENT]);

        $this->actingAs($user)->get('/dashboard')->assertForbidden();
    }

    public function test_logout_ends_session(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_CDRRMO]);

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();

        $this->get('/dashboard')->assertRedirect('/login');
    }
}
