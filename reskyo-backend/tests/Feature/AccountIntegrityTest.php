<?php

namespace Tests\Feature;

use App\Livewire\Responders\Index as RespondersIndex;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\Resident;
use App\Models\User;
use App\Models\VolunteerResponder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Chapter II 2.2.2.3, 2.5.3.1, 2.5.4.1 and 2.6.2: contact details, approval,
 * deactivation and role/profile integrity.
 */
class AccountIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function registrationPayload(string $role = 'resident', string $phone = '09171234567'): array
    {
        return [
            'name' => 'Account Test',
            'email' => 'account-'.uniqid().'@reskyo.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => $role,
            'phone' => $phone,
        ];
    }

    public function test_registration_requires_a_phone_number(): void
    {
        $payload = $this->registrationPayload();
        unset($payload['phone']);

        $this->postJson('/api/auth/register', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone');
    }

    public function test_self_registered_volunteer_starts_pending_and_cannot_use_responder_api(): void
    {
        $payload = $this->registrationPayload('volunteer_responder');
        $response = $this->postJson('/api/auth/register', $payload)->assertCreated();

        $response->assertJsonPath('user.volunteer_responder.is_approved', false);

        $this->assertDatabaseHas('volunteer_responders', [
            'phone' => '09171234567',
            'is_approved' => false,
            'approved_at' => null,
        ]);

        $token = $response->json('token');

        // Pending accounts can still refresh their own session/profile...
        $this->withToken($token)->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('volunteer_responder.is_approved', false);

        // ...but every responder function is locked.
        $this->withToken($token)->getJson('/api/dispatches')
            ->assertForbidden()
            ->assertJsonPath('message', 'Your responder account is pending CDRRMO approval.');
    }

    public function test_approved_volunteer_can_use_responder_api(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_VOLUNTEER_RESPONDER]);
        VolunteerResponder::factory()->create(['user_id' => $user->id]);

        $this->withToken($user->createToken('test')->plainTextToken)
            ->getJson('/api/dispatches')
            ->assertOk()
            ->assertJsonCount(0, 'dispatches');
    }

    public function test_inactive_account_cannot_login_or_use_an_existing_token(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@reskyo.test',
            'is_active' => false,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'inactive@reskyo.test',
            'password' => 'password',
        ])->assertForbidden()
            ->assertJsonPath('message', 'This account has been deactivated. Contact the CDRRMO.');

        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/user')
            ->assertForbidden()
            ->assertJsonPath('message', 'This account has been deactivated. Contact the CDRRMO.');
    }

    public function test_deactivating_an_account_revokes_its_tokens(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_CDRRMO]);
        $target = User::factory()->create(['role' => User::ROLE_RESIDENT]);
        $target->createToken('test');

        $this->actingAs($admin);

        Livewire::test(UsersIndex::class)
            ->call('toggleActive', $target->id)
            ->assertHasNoErrors();

        $this->assertFalse($target->fresh()->is_active);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_created_accounts_get_the_matching_profile_row(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_CDRRMO]);
        $this->actingAs($admin);

        Livewire::test(UsersIndex::class)
            ->call('openCreate')
            ->set('name', 'New Resident')
            ->set('email', 'new-resident@reskyo.test')
            ->set('password', 'password')
            ->set('phone', '09170000001')
            ->set('roleForm', User::ROLE_RESIDENT)
            ->call('save')
            ->assertHasNoErrors();

        $residentUser = User::where('email', 'new-resident@reskyo.test')->firstOrFail();
        $this->assertDatabaseHas('residents', [
            'user_id' => $residentUser->id,
            'phone' => '09170000001',
        ]);

        Livewire::test(UsersIndex::class)
            ->call('openCreate')
            ->set('name', 'New Volunteer')
            ->set('email', 'new-volunteer@reskyo.test')
            ->set('password', 'password')
            ->set('phone', '09170000002')
            ->set('roleForm', User::ROLE_VOLUNTEER_RESPONDER)
            ->call('save')
            ->assertHasNoErrors();

        $volunteerUser = User::where('email', 'new-volunteer@reskyo.test')->firstOrFail();
        $this->assertDatabaseHas('volunteer_responders', [
            'user_id' => $volunteerUser->id,
            'phone' => '09170000002',
            'is_approved' => true,
        ]);
    }

    public function test_role_change_moves_the_profile_to_the_new_role(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_CDRRMO]);
        $residentUser = User::factory()->create(['role' => User::ROLE_RESIDENT]);
        Resident::create([
            'user_id' => $residentUser->id,
            'phone' => '09170000003',
        ]);

        $this->actingAs($admin);

        Livewire::test(UsersIndex::class)
            ->call('edit', $residentUser->id)
            ->set('roleForm', User::ROLE_VOLUNTEER_RESPONDER)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('residents', ['user_id' => $residentUser->id]);
        $this->assertDatabaseHas('volunteer_responders', [
            'user_id' => $residentUser->id,
            'phone' => '09170000003',
            'is_approved' => true,
        ]);
    }

    public function test_revoking_approval_blocks_the_api_and_revokes_tokens(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_CDRRMO]);
        $user = User::factory()->create(['role' => User::ROLE_VOLUNTEER_RESPONDER]);
        $responder = VolunteerResponder::factory()->create(['user_id' => $user->id]);
        $token = $user->createToken('test')->plainTextToken;

        $this->actingAs($admin);

        Livewire::test(RespondersIndex::class)
            ->call('revokeApproval', $responder->id)
            ->assertHasNoErrors();

        $responder->refresh();
        $this->assertFalse($responder->is_approved);
        $this->assertSame(VolunteerResponder::AVAILABILITY_UNAVAILABLE, $responder->availability_status);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Drop the dashboard session so the request is authenticated (or not)
        // solely by the revoked mobile token.
        auth()->logout();

        $this->withToken($token)->getJson('/api/dispatches')->assertUnauthorized();
    }
}
