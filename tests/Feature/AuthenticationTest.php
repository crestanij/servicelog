<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_registered_user_becomes_admin(): void
    {
        $response = $this->post('/register', [
            'name' => 'First Owner',
            'email' => 'Owner@Example.COM',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'owner@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->is_admin);
        $this->assertAuthenticatedAs($user);
    }

    public function test_subsequent_registration_is_blocked_in_invite_only_mode(): void
    {
        User::factory()->create([
            'email' => 'owner@example.com',
            'is_admin' => true,
        ]);

        $getResponse = $this->get('/register');
        $getResponse->assertRedirect(route('login'));
        $getResponse->assertSessionHas('status');

        $postResponse = $this->post('/register', [
            'name' => 'Second User',
            'email' => 'second@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $postResponse->assertStatus(403);
        $this->assertDatabaseMissing('users', ['email' => 'second@example.com']);
    }

    public function test_users_can_authenticate_with_mixed_case_email(): void
    {
        $user = User::factory()->create([
            'email' => 'driver@example.com',
            'password' => Hash::make('MyGaragePass99!'),
            'is_admin' => false,
        ]);

        $response = $this->post('/login', [
            'email' => 'Driver@Example.COM',
            'password' => 'MyGaragePass99!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('login_attempts', [
            'user_id' => $user->id,
            'email' => 'driver@example.com',
            'status' => 'success',
            'auth_method' => 'password',
        ]);
    }

    public function test_admin_can_create_user_and_non_admin_is_blocked_with_403(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'is_admin' => true,
        ]);

        $createResponse = $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Partner Driver',
            'email' => 'Partner@Example.COM',
            'password' => 'PartnerPass123!',
            'is_admin' => false,
        ]);

        $createResponse->assertRedirect();
        $partner = User::query()->where('email', 'partner@example.com')->first();
        $this->assertNotNull($partner);
        $this->assertFalse($partner->is_admin);

        $this->actingAs($partner)->get('/admin/users')->assertStatus(403);
        $this->actingAs($partner)->post('/admin/users', [
            'name' => 'Blocked User',
            'email' => 'blocked@example.com',
            'password' => 'BlockedPass123!',
        ])->assertStatus(403);

        $this->assertDatabaseMissing('users', ['email' => 'blocked@example.com']);
    }
}
