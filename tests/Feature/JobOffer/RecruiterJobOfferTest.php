<?php

namespace Tests\Feature\JobOffer;

use App\Models\Application;
use App\Models\Company;
use App\Models\JobCategory;
use App\Models\JobOffer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecruiterJobOfferTest extends TestCase
{
    use RefreshDatabase;

    public function test_recruiter_can_create_an_offer_for_their_company(): void
    {
        $recruiter = $this->recruiterWithCompany();
        $category = JobCategory::factory()->create(['name' => 'Informatique']);

        $response = $this->actingAs($recruiter)
            ->from(route('recruiter.offers.create'))
            ->post(route('recruiter.offers.store'), $this->validPayload([
                'category_id' => $category->id,
            ]));

        $response->assertRedirect(route('recruiter.offers.index'));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('job_offers', [
            'company_id' => $recruiter->company->id,
            'category_id' => $category->id,
            'title' => 'Développeur web confirmé',
            'contract_type' => 'cdi',
            'salary' => '45 000 € brut annuel',
            'location' => 'Paris',
            'is_published' => true,
        ]);
    }

    public function test_application_deadline_must_be_today_or_later_on_creation(): void
    {
        $recruiter = $this->recruiterWithCompany();

        $this->actingAs($recruiter)
            ->from(route('recruiter.offers.create'))
            ->post(route('recruiter.offers.store'), $this->validPayload([
                'application_deadline' => now()->subDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('application_deadline');

        $this->assertDatabaseCount('job_offers', 0);

        $this->actingAs($recruiter)
            ->post(route('recruiter.offers.store'), $this->validPayload([
                'application_deadline' => now()->toDateString(),
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('job_offers', 1);
    }

    public function test_contract_type_must_be_one_of_the_supported_types(): void
    {
        $recruiter = $this->recruiterWithCompany();

        $this->actingAs($recruiter)
            ->from(route('recruiter.offers.create'))
            ->post(route('recruiter.offers.store'), $this->validPayload([
                'contract_type' => 'alternance',
            ]))
            ->assertSessionHasErrors('contract_type');

        $this->assertDatabaseCount('job_offers', 0);
    }

    public function test_category_is_optional_but_must_exist_when_provided(): void
    {
        $recruiter = $this->recruiterWithCompany();

        $this->actingAs($recruiter)
            ->from(route('recruiter.offers.create'))
            ->post(route('recruiter.offers.store'), $this->validPayload([
                'category_id' => '',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('job_offers', [
            'company_id' => $recruiter->company->id,
            'category_id' => null,
        ]);

        $this->actingAs($recruiter)
            ->from(route('recruiter.offers.create'))
            ->post(route('recruiter.offers.store'), $this->validPayload([
                'category_id' => 999999,
            ]))
            ->assertSessionHasErrors('category_id');

        $this->assertDatabaseCount('job_offers', 1);
    }

    public function test_recruiter_sees_only_their_own_offers_in_the_list(): void
    {
        $recruiter = $this->recruiterWithCompany();
        JobOffer::factory()->create([
            'company_id' => $recruiter->company->id,
            'title' => 'Mon offre visible',
        ]);

        $otherRecruiter = $this->recruiterWithCompany();
        JobOffer::factory()->create([
            'company_id' => $otherRecruiter->company->id,
            'title' => 'Offre de quelqu’un d’autre',
        ]);

        $this->actingAs($recruiter)
            ->get(route('recruiter.offers.index'))
            ->assertOk()
            ->assertSee('Mon offre visible')
            ->assertDontSee('Offre de quelqu’un d’autre');
    }

    public function test_recruiter_can_view_and_edit_their_own_offer(): void
    {
        $recruiter = $this->recruiterWithCompany(Company::STATUS_PENDING);
        $offer = JobOffer::factory()->create([
            'company_id' => $recruiter->company->id,
            'title' => 'Offre à modifier',
        ]);

        $this->actingAs($recruiter)
            ->get(route('recruiter.offers.show', $offer))
            ->assertOk()
            ->assertSee('Offre à modifier')
            ->assertSee('Non visible')
            ->assertSee('n’est pas visible par les candidats');

        $this->actingAs($recruiter)
            ->get(route('recruiter.offers.edit', $offer))
            ->assertOk()
            ->assertSee('Offre à modifier');

        $response = $this->actingAs($recruiter)
            ->patch(route('recruiter.offers.update', $offer), $this->validPayload([
                'title' => 'Offre modifiée',
                'contract_type' => 'stage',
            ]));

        $response->assertRedirect(route('recruiter.offers.index'));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('job_offers', [
            'id' => $offer->id,
            'title' => 'Offre modifiée',
            'contract_type' => 'stage',
        ]);
    }

    public function test_updating_an_expired_offer_with_a_past_deadline_is_allowed(): void
    {
        $recruiter = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->expired()->create([
            'company_id' => $recruiter->company->id,
        ]);

        // The >= today rule applies at creation only (specification 6.4).
        $this->actingAs($recruiter)
            ->patch(route('recruiter.offers.update', $offer), $this->validPayload([
                'title' => 'Offre expirée corrigée',
                'application_deadline' => now()->subDays(2)->toDateString(),
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('job_offers', [
            'id' => $offer->id,
            'title' => 'Offre expirée corrigée',
        ]);
    }

    public function test_recruiter_cannot_manage_another_companys_offer(): void
    {
        $owner = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create([
            'company_id' => $owner->company->id,
            'title' => 'Offre protégée',
        ]);

        $other = $this->recruiterWithCompany();

        $this->actingAs($other)->get(route('recruiter.offers.show', $offer))->assertNotFound();
        $this->actingAs($other)->get(route('recruiter.offers.edit', $offer))->assertNotFound();
        $this->actingAs($other)
            ->patch(route('recruiter.offers.update', $offer), $this->validPayload(['title' => 'Piratée']))
            ->assertNotFound();
        $this->actingAs($other)->delete(route('recruiter.offers.destroy', $offer))->assertNotFound();

        $this->assertDatabaseHas('job_offers', ['id' => $offer->id, 'title' => 'Offre protégée']);
    }

    public function test_recruiter_can_delete_their_offer_without_applications(): void
    {
        $recruiter = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create([
            'company_id' => $recruiter->company->id,
        ]);

        $this->actingAs($recruiter)
            ->from(route('recruiter.offers.index'))
            ->delete(route('recruiter.offers.destroy', $offer))
            ->assertRedirect(route('recruiter.offers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('job_offers', ['id' => $offer->id]);
    }

    public function test_deleting_an_offer_with_applications_is_blocked_for_the_recruiter(): void
    {
        $recruiter = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create([
            'company_id' => $recruiter->company->id,
        ]);
        Application::factory()->create(['job_offer_id' => $offer->id]);

        $this->actingAs($recruiter)
            ->from(route('recruiter.offers.index'))
            ->delete(route('recruiter.offers.destroy', $offer))
            ->assertRedirect(route('recruiter.offers.index'))
            ->assertSessionHas('error');

        $this->actingAs($recruiter)
            ->get(route('recruiter.offers.index'))
            ->assertSee('Cette offre a déjà reçu des candidatures et ne peut pas être supprimée.', false);

        $this->assertDatabaseHas('job_offers', ['id' => $offer->id]);
        $this->assertDatabaseHas('applications', ['job_offer_id' => $offer->id]);
    }

    public function test_recruiter_without_a_company_cannot_create_an_offer(): void
    {
        $recruiter = User::factory()->recruiter()->create();

        $this->actingAs($recruiter)
            ->get(route('recruiter.offers.create'))
            ->assertRedirect(route('company.edit'));

        $this->actingAs($recruiter)
            ->post(route('recruiter.offers.store'), $this->validPayload())
            ->assertRedirect(route('company.edit'));

        $this->assertDatabaseCount('job_offers', 0);
    }

    public function test_recruiter_cannot_control_publication_or_owner_through_the_form(): void
    {
        $recruiter = $this->recruiterWithCompany();
        $other = $this->recruiterWithCompany();

        $this->actingAs($recruiter)
            ->post(route('recruiter.offers.store'), $this->validPayload([
                'is_published' => false,
                'company_id' => $other->company->id,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('job_offers', [
            'company_id' => $recruiter->company->id,
            'is_published' => true,
        ]);
        $this->assertDatabaseMissing('job_offers', ['company_id' => $other->company->id]);

        $offer = JobOffer::factory()->unpublished()->create([
            'company_id' => $recruiter->company->id,
        ]);

        $this->actingAs($recruiter)
            ->patch(route('recruiter.offers.update', $offer), $this->validPayload([
                'is_published' => true,
                'company_id' => $other->company->id,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('job_offers', [
            'id' => $offer->id,
            'company_id' => $recruiter->company->id,
            'is_published' => false,
        ]);
    }

    public function test_non_recruiters_cannot_access_recruiter_offer_management(): void
    {
        $recruiter = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create([
            'company_id' => $recruiter->company->id,
        ]);

        foreach ([User::factory()->candidate()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get(route('recruiter.offers.index'))->assertForbidden();
            $this->actingAs($user)->get(route('recruiter.offers.create'))->assertForbidden();
            $this->actingAs($user)->post(route('recruiter.offers.store'), $this->validPayload())->assertForbidden();
            $this->actingAs($user)->get(route('recruiter.offers.show', $offer))->assertForbidden();
            $this->actingAs($user)->get(route('recruiter.offers.edit', $offer))->assertForbidden();
            $this->actingAs($user)->patch(route('recruiter.offers.update', $offer), $this->validPayload())->assertForbidden();
            $this->actingAs($user)->delete(route('recruiter.offers.destroy', $offer))->assertForbidden();
        }

        $this->assertDatabaseCount('job_offers', 1);
    }

    public function test_guest_is_redirected_from_recruiter_offer_management(): void
    {
        $recruiter = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create([
            'company_id' => $recruiter->company->id,
        ]);

        $this->get(route('recruiter.offers.index'))->assertRedirect(route('login'));
        $this->get(route('recruiter.offers.create'))->assertRedirect(route('login'));
        $this->post(route('recruiter.offers.store'), $this->validPayload())->assertRedirect(route('login'));
        $this->get(route('recruiter.offers.show', $offer))->assertRedirect(route('login'));
        $this->get(route('recruiter.offers.edit', $offer))->assertRedirect(route('login'));
        $this->patch(route('recruiter.offers.update', $offer), $this->validPayload())->assertRedirect(route('login'));
        $this->delete(route('recruiter.offers.destroy', $offer))->assertRedirect(route('login'));

        $this->assertDatabaseCount('job_offers', 1);
    }

    public function test_recruiter_can_reach_their_offers_from_the_recruiter_area(): void
    {
        $recruiter = $this->recruiterWithCompany();

        $this->actingAs($recruiter)
            ->get(route('recruiter.dashboard'))
            ->assertOk()
            ->assertSee('Mes offres d’emploi')
            ->assertSee(route('recruiter.offers.index'), false);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Développeur web confirmé',
            'description' => 'Nous recherchons un développeur web confirmé pour rejoindre notre équipe.',
            'required_skills' => 'PHP, Laravel, MySQL',
            'contract_type' => 'cdi',
            'salary' => '45 000 € brut annuel',
            'location' => 'Paris',
            'application_deadline' => now()->addDays(30)->toDateString(),
        ], $overrides);
    }

    private function recruiterWithCompany(string $validationStatus = Company::STATUS_APPROVED): User
    {
        $recruiter = User::factory()->recruiter()->create();
        $recruiter->company()->create([
            'name' => 'Acme SAS',
            'validation_status' => $validationStatus,
        ]);

        return $recruiter;
    }
}
