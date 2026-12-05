<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/orders')->assertRedirect('/login');
    }

    public function test_login_page_is_reachable(): void
    {
        $this->get('/login')->assertOk()->assertSee('Connexion');
    }

    public function test_user_can_login_and_is_redirected_to_intended_page(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'Password@123',
        ]);

        $this->get('/orders')->assertRedirect('/login');

        $response = $this->post('/login', [
            'email' => 'user@example.com',
            'password' => 'Password@123',
        ]);

        $response->assertRedirect('/orders');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'Password@123',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'user@example.com',
            'password' => 'mauvais',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create([
            'email' => 'inactif@example.com',
            'password' => 'Password@123',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'inactif@example.com',
            'password' => 'Password@123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_can_register_and_is_logged_in(): void
    {
        $response = $this->post('/register', [
            'name' => 'Nouveau Client',
            'email' => 'nouveau@example.com',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'nouveau@example.com')->firstOrFail();
        $this->assertSame(UserRole::User, $user->role);
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'reset@example.com',
            'password' => 'Ancien@123',
        ]);

        $token = Password::broker()->createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => 'Nouveau@123',
            'password_confirmation' => 'Nouveau@123',
        ]);

        $response->assertRedirect('/login');
        $this->assertTrue(Hash::check('Nouveau@123', $user->fresh()->password));
    }

    public function test_profile_can_be_updated(): void
    {
        $user = User::factory()->create([
            'name' => 'Ancien Nom',
            'email' => 'ancien@example.com',
        ]);

        $response = $this->actingAs($user)->patch('/profile', [
            'name' => 'Nouveau Nom',
            'email' => 'nouveau-nom@example.com',
        ]);

        $response->assertRedirect();
        $this->assertSame('Nouveau Nom', $user->fresh()->name);
        $this->assertSame('nouveau-nom@example.com', $user->fresh()->email);
    }

    public function test_password_can_be_updated_from_profile(): void
    {
        $user = User::factory()->create([
            'password' => 'Ancien@123',
        ]);

        $response = $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'Ancien@123',
            'password' => 'Nouveau@123',
            'password_confirmation' => 'Nouveau@123',
        ]);

        $response->assertRedirect();
        $this->assertTrue(Hash::check('Nouveau@123', $user->fresh()->password));
    }
}
