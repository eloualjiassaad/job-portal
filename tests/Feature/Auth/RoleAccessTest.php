<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_can_access_candidate_area(): void
    {
        $user = User::factory()->candidate()->create();

        $response = $this->actingAs($user)->get('/espace-candidat');

        $response->assertOk();
    }

    public function test_recruiter_cannot_access_candidate_area(): void
    {
        $user = User::factory()->recruiter()->create();

        $response = $this->actingAs($user)->get('/espace-candidat');

        $response->assertForbidden();
    }

    public function test_recruiter_can_access_recruiter_area(): void
    {
        $user = User::factory()->recruiter()->create();

        $response = $this->actingAs($user)->get('/espace-recruteur');

        $response->assertOk();
    }

    public function test_candidate_cannot_access_recruiter_area(): void
    {
        $user = User::factory()->candidate()->create();

        $response = $this->actingAs($user)->get('/espace-recruteur');

        $response->assertForbidden();
    }

    public function test_admin_can_access_admin_area(): void
    {
        $user = User::factory()->admin()->create();

        $response = $this->actingAs($user)->get('/administration');

        $response->assertOk();
    }

    public function test_non_admin_cannot_access_admin_area(): void
    {
        $user = User::factory()->candidate()->create();

        $response = $this->actingAs($user)->get('/administration');

        $response->assertForbidden();
    }

    public function test_guest_is_redirected_from_role_protected_area(): void
    {
        $response = $this->get('/administration');

        $response->assertRedirect(route('login'));
    }
}
