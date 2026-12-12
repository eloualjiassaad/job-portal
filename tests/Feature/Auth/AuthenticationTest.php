<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'jean.dupont@example.com',
            'password' => 'password123',
        ]);

        $response = $this->post('/connexion', [
            'email' => 'jean.dupont@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'jean.dupont@example.com',
            'password' => 'password123',
        ]);

        $response = $this->from('/connexion')->post('/connexion', [
            'email' => 'jean.dupont@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/connexion');
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/deconnexion');

        $response->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_guest_is_redirected_away_from_protected_page(): void
    {
        $response = $this->get('/mon-compte');

        $response->assertRedirect(route('login'));
    }
}
