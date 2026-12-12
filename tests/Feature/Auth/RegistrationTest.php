<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_can_register_with_valid_data(): void
    {
        $response = $this->post('/inscription/candidat', [
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => 'jean.dupont@example.com',
            'phone' => '0601020304',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('home'));

        $this->assertAuthenticated();
        $user = User::query()->where('email', 'jean.dupont@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Jean', $user->first_name);
        $this->assertSame('Dupont', $user->last_name);
        $this->assertSame('0601020304', $user->phone);
        $this->assertSame('candidate', $user->role);
    }

    public function test_recruiter_can_register_with_valid_data(): void
    {
        $response = $this->post('/inscription/recruteur', [
            'first_name' => 'Marie',
            'last_name' => 'Martin',
            'email' => 'marie.martin@example.com',
            'phone' => null,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('company.edit'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'marie.martin@example.com')->firstOrFail();
        $this->assertSame('recruiter', $user->role);
        $this->assertNull($user->phone);
    }

    public function test_registration_requires_valid_fields(): void
    {
        $response = $this->from('/inscription/candidat')->post('/inscription/candidat', [
            'first_name' => '',
            'last_name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ]);

        $response->assertRedirect('/inscription/candidat');
        $response->assertSessionHasErrors(['first_name', 'last_name', 'email', 'password']);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'dup@example.com']);

        $response = $this->from('/inscription/candidat')->post('/inscription/candidat', [
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => 'dup@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/inscription/candidat');
        $response->assertSessionHasErrors(['email']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_role_cannot_be_self_assigned_during_registration(): void
    {
        $response = $this->post('/inscription/candidat', [
            'first_name' => 'Hacker',
            'last_name' => 'User',
            'email' => 'hacker@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('home'));
        $user = User::query()->where('email', 'hacker@example.com')->firstOrFail();
        $this->assertSame('candidate', $user->role);
    }
}
