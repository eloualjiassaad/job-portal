<?php

namespace Tests\Feature\Admin;

use App\Models\Application;
use App\Models\Company;
use App\Models\JobOffer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_users(): void
    {
        $admin = User::factory()->admin()->create([
            'first_name' => 'Alice',
            'last_name' => 'Admin',
        ]);
        $candidate = User::factory()->candidate()->create([
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => 'jean.dupont@example.com',
        ]);
        $recruiter = User::factory()->recruiter()->create([
            'first_name' => 'Marie',
            'last_name' => 'Martin',
            'email' => 'marie.martin@example.com',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Jean Dupont')
            ->assertSee('jean.dupont@example.com')
            ->assertSee('Marie Martin')
            ->assertSee('marie.martin@example.com')
            ->assertSee('Candidat')
            ->assertSee('Recruteur');
    }

    public function test_admin_can_edit_a_users_basic_information_and_role(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->candidate()->create([
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => 'jean.dupont@example.com',
            'phone' => '0601020304',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.edit', $user))
            ->assertOk()
            ->assertSee('Jean')
            ->assertSee('jean.dupont@example.com');

        $response = $this->actingAs($admin)
            ->from(route('admin.users.edit', $user))
            ->patch(route('admin.users.update', $user), [
                'first_name' => 'Jeanne',
                'last_name' => 'Durand',
                'email' => 'jeanne.durand@example.com',
                'phone' => '0708091011',
                'role' => User::ROLE_RECRUITER,
            ]);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'first_name' => 'Jeanne',
            'last_name' => 'Durand',
            'email' => 'jeanne.durand@example.com',
            'phone' => '0708091011',
            'role' => User::ROLE_RECRUITER,
        ]);
    }

    public function test_admin_user_edition_is_validated_server_side(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->candidate()->create([
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => 'jean.dupont@example.com',
        ]);
        User::factory()->candidate()->create(['email' => 'autre@example.com']);

        $this->actingAs($admin)
            ->from(route('admin.users.edit', $user))
            ->patch(route('admin.users.update', $user), [
                'first_name' => '',
                'last_name' => 'Durand',
                'email' => 'autre@example.com',
                'phone' => '0601020304',
                'role' => 'superadmin',
            ])
            ->assertSessionHasErrors(['first_name', 'email', 'role']);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'first_name' => 'Jean',
            'email' => 'jean.dupont@example.com',
            'role' => User::ROLE_CANDIDATE,
        ]);

        // Keeping the same e-mail while editing remains allowed.
        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), [
                'first_name' => 'Jean',
                'last_name' => 'Dupont',
                'email' => 'jean.dupont@example.com',
                'phone' => null,
                'role' => User::ROLE_CANDIDATE,
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_admin_cannot_remove_their_own_admin_role(): void
    {
        $admin = User::factory()->admin()->create(['first_name' => 'Alice']);

        $this->actingAs($admin)
            ->from(route('admin.users.edit', $admin))
            ->patch(route('admin.users.update', $admin), [
                'first_name' => 'Alicia',
                'last_name' => $admin->last_name,
                'email' => $admin->email,
                'phone' => $admin->phone,
                'role' => User::ROLE_CANDIDATE,
            ])
            ->assertSessionHasErrors(['role']);

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'first_name' => 'Alice',
            'role' => User::ROLE_ADMIN,
        ]);

        // Editing their own basic information while keeping the admin role remains allowed.
        $this->actingAs($admin)
            ->patch(route('admin.users.update', $admin), [
                'first_name' => 'Alicia',
                'last_name' => $admin->last_name,
                'email' => $admin->email,
                'phone' => $admin->phone,
                'role' => User::ROLE_ADMIN,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'first_name' => 'Alicia',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_admin_can_deactivate_and_reactivate_a_user_account(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->candidate()->create([
            'email' => 'jean.dupont@example.com',
            'password' => 'password123',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.deactivate', $user))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => false]);

        // A deactivated user can no longer log in.
        $this->post('/deconnexion')->assertRedirect(route('home'));
        $this->post('/connexion', [
            'email' => 'jean.dupont@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors(['email']);
        $this->assertGuest();

        $this->actingAs($admin)
            ->patch(route('admin.users.activate', $user))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => true]);

        // A reactivated user can log in again.
        $this->post('/deconnexion');
        $this->post('/connexion', [
            'email' => 'jean.dupont@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_deactivated_user_cannot_access_authenticated_areas_with_an_existing_session(): void
    {
        $user = User::factory()->candidate()->inactive()->create();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->actingAs($user)
            ->get(route('candidate.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.deactivate', $admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_active' => true]);
        $this->assertAuthenticatedAs($admin);
    }

    public function test_activation_state_actions_report_already_active_or_deactivated_accounts(): void
    {
        $admin = User::factory()->admin()->create();
        $active = User::factory()->candidate()->create();
        $inactive = User::factory()->candidate()->inactive()->create();

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.activate', $active))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->patch(route('admin.users.deactivate', $inactive))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $active->id, 'is_active' => true]);
        $this->assertDatabaseHas('users', ['id' => $inactive->id, 'is_active' => false]);
    }

    public function test_admin_can_delete_a_user_account(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->candidate()->create([
            'email' => 'jean.dupont@example.com',
            'password' => 'password123',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $user))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);

        $this->post('/deconnexion');
        $this->post('/connexion', [
            'email' => 'jean.dupont@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_admin_cannot_delete_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_cannot_delete_a_recruiter_whose_offers_have_received_applications(): void
    {
        $admin = User::factory()->admin()->create();
        $recruiter = User::factory()->recruiter()->create();
        $company = Company::factory()->create(['user_id' => $recruiter->id]);
        $offer = JobOffer::factory()->create(['company_id' => $company->id]);
        Application::factory()->create(['job_offer_id' => $offer->id]);

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $recruiter))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $recruiter->id]);
    }

    public function test_non_admin_users_cannot_manage_users(): void
    {
        $user = User::factory()->candidate()->create();

        foreach ([User::factory()->candidate()->create(), User::factory()->recruiter()->create()] as $actor) {
            $this->actingAs($actor)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($actor)->get(route('admin.users.edit', $user))->assertForbidden();
            $this->actingAs($actor)->patch(route('admin.users.update', $user), [
                'first_name' => 'Hack',
                'last_name' => 'Er',
                'email' => 'hack@example.com',
                'role' => User::ROLE_ADMIN,
            ])->assertForbidden();
            $this->actingAs($actor)->patch(route('admin.users.activate', $user))->assertForbidden();
            $this->actingAs($actor)->patch(route('admin.users.deactivate', $user))->assertForbidden();
            $this->actingAs($actor)->delete(route('admin.users.destroy', $user))->assertForbidden();
        }

        $this->assertDatabaseHas('users', ['id' => $user->id, 'first_name' => $user->first_name]);
        $this->assertDatabaseMissing('users', ['email' => 'hack@example.com']);
    }

    public function test_guest_is_redirected_from_user_management(): void
    {
        $user = User::factory()->candidate()->create();

        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->get(route('admin.users.edit', $user))->assertRedirect(route('login'));
        $this->patch(route('admin.users.update', $user))->assertRedirect(route('login'));
        $this->patch(route('admin.users.activate', $user))->assertRedirect(route('login'));
        $this->patch(route('admin.users.deactivate', $user))->assertRedirect(route('login'));
        $this->delete(route('admin.users.destroy', $user))->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }
}
