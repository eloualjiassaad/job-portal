<?php

namespace Tests\Feature\Company;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCompanyValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_companies_with_their_validation_status(): void
    {
        Company::factory()->create([
            'name' => 'Entreprise en attente',
            'description' => 'Description à examiner avant validation.',
            'validation_status' => Company::STATUS_PENDING,
        ]);
        Company::factory()->approved()->create([
            'name' => 'Entreprise approuvée',
        ]);
        Company::factory()->rejected()->create([
            'name' => 'Entreprise refusée',
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.companies.index'))
            ->assertOk()
            ->assertSee('Entreprise en attente')
            ->assertSee('Description à examiner avant validation.')
            ->assertSee('Entreprise approuvée')
            ->assertSee('Entreprise refusée')
            ->assertSee('En attente')
            ->assertSee('Approuvée')
            ->assertSee('Refusée');
    }

    public function test_admin_can_approve_a_pending_company(): void
    {
        $company = Company::factory()->create([
            'validation_status' => Company::STATUS_PENDING,
        ]);

        $response = $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.companies.index'))
            ->patch(route('admin.companies.approve', $company));

        $response->assertRedirect(route('admin.companies.index'));
        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'validation_status' => Company::STATUS_APPROVED,
        ]);
    }

    public function test_admin_can_reject_a_pending_company(): void
    {
        $company = Company::factory()->create([
            'validation_status' => Company::STATUS_PENDING,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.companies.index'))
            ->patch(route('admin.companies.reject', $company))
            ->assertRedirect(route('admin.companies.index'));

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'validation_status' => Company::STATUS_REJECTED,
        ]);
    }

    public function test_admin_can_revoke_the_validation_of_an_approved_company(): void
    {
        $company = Company::factory()->approved()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.companies.index'))
            ->patch(route('admin.companies.revoke', $company))
            ->assertRedirect(route('admin.companies.index'));

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'validation_status' => Company::STATUS_REJECTED,
        ]);
    }

    public function test_admin_can_approve_a_company_again_after_a_refusal(): void
    {
        $company = Company::factory()->rejected()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('admin.companies.approve', $company));

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'validation_status' => Company::STATUS_APPROVED,
        ]);
    }

    public function test_admin_cannot_reject_an_already_approved_company(): void
    {
        $company = Company::factory()->approved()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.companies.index'))
            ->patch(route('admin.companies.reject', $company))
            ->assertRedirect(route('admin.companies.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'validation_status' => Company::STATUS_APPROVED,
        ]);
    }

    public function test_admin_cannot_revoke_a_company_that_is_not_approved(): void
    {
        $company = Company::factory()->create([
            'validation_status' => Company::STATUS_PENDING,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.companies.index'))
            ->patch(route('admin.companies.revoke', $company))
            ->assertRedirect(route('admin.companies.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'validation_status' => Company::STATUS_PENDING,
        ]);
    }

    public function test_admin_cannot_approve_an_already_approved_company(): void
    {
        $company = Company::factory()->approved()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.companies.index'))
            ->patch(route('admin.companies.approve', $company))
            ->assertRedirect(route('admin.companies.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'validation_status' => Company::STATUS_APPROVED,
        ]);
    }

    public function test_non_admin_users_cannot_list_or_validate_companies(): void
    {
        $company = Company::factory()->create([
            'validation_status' => Company::STATUS_PENDING,
        ]);

        foreach ([User::factory()->candidate()->create(), User::factory()->recruiter()->create()] as $user) {
            $this->actingAs($user)
                ->get(route('admin.companies.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->patch(route('admin.companies.approve', $company))
                ->assertForbidden();

            $this->actingAs($user)
                ->patch(route('admin.companies.reject', $company))
                ->assertForbidden();

            $this->actingAs($user)
                ->patch(route('admin.companies.revoke', $company))
                ->assertForbidden();
        }

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'validation_status' => Company::STATUS_PENDING,
        ]);
    }

    public function test_guest_is_redirected_from_company_validation(): void
    {
        $this->get(route('admin.companies.index'))
            ->assertRedirect(route('login'));
    }

    public function test_only_approved_companies_are_treated_as_publicly_visible(): void
    {
        $pending = Company::factory()->create([
            'validation_status' => Company::STATUS_PENDING,
        ]);
        $approved = Company::factory()->approved()->create();
        $rejected = Company::factory()->rejected()->create();

        $visibleIds = Company::approved()->pluck('id')->all();

        $this->assertSame([$approved->id], $visibleIds);
        $this->assertTrue($approved->isApproved());
        $this->assertFalse($pending->isApproved());
        $this->assertFalse($rejected->isApproved());
    }
}
