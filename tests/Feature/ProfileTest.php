<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_update_account_information(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Ancien',
            'last_name' => 'Nom',
            'email' => 'ancien@example.com',
            'phone' => '0102030405',
            'password' => 'old-password',
        ]);

        $response = $this->actingAs($user)->patch('/mon-compte', [
            'first_name' => 'Nouveau',
            'last_name' => 'Prénom',
            'email' => 'nouveau@example.com',
            'phone' => '0600000000',
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Nouveau', $user->first_name);
        $this->assertSame('Prénom', $user->last_name);
        $this->assertSame('nouveau@example.com', $user->email);
        $this->assertSame('0600000000', $user->phone);
        $this->assertTrue(Hash::check('new-password123', $user->password));
    }

    public function test_account_update_requires_valid_data(): void
    {
        $user = User::factory()->create(['email' => 'me@example.com']);
        User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->actingAs($user)
            ->from('/mon-compte')
            ->patch('/mon-compte', [
                'first_name' => '',
                'last_name' => '',
                'email' => 'taken@example.com',
                'password' => 'short',
                'password_confirmation' => 'nope',
            ]);

        $response->assertRedirect('/mon-compte');
        $response->assertSessionHasErrors(['first_name', 'last_name', 'email', 'password']);
    }

    public function test_user_cannot_change_their_role_via_profile_update(): void
    {
        $user = User::factory()->candidate()->create();

        $response = $this->actingAs($user)->patch('/mon-compte', [
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $this->assertSame(User::ROLE_CANDIDATE, $user->fresh()->role);
    }
}
