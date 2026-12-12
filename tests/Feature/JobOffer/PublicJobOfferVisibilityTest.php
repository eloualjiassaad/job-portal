<?php

namespace Tests\Feature\JobOffer;

use App\Models\Company;
use App\Models\JobOffer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicJobOfferVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_browse_visible_offers_only(): void
    {
        $approvedCompany = Company::factory()->approved()->create(['name' => 'Acme SAS']);
        JobOffer::factory()->create([
            'company_id' => $approvedCompany->id,
            'title' => 'Offre visible au public',
        ]);
        JobOffer::factory()->unpublished()->create([
            'company_id' => $approvedCompany->id,
            'title' => 'Offre dépubliée par l’administration',
        ]);

        $pendingCompany = Company::factory()->create(['name' => 'Entreprise en attente']);
        JobOffer::factory()->create([
            'company_id' => $pendingCompany->id,
            'title' => 'Offre d’une entreprise en attente',
        ]);

        $rejectedCompany = Company::factory()->rejected()->create(['name' => 'Entreprise refusée']);
        JobOffer::factory()->create([
            'company_id' => $rejectedCompany->id,
            'title' => 'Offre d’une entreprise refusée',
        ]);

        $this->get(route('offers.index'))
            ->assertOk()
            ->assertSee('Offre visible au public')
            ->assertSee('Acme SAS')
            ->assertDontSee('Offre dépubliée par l’administration')
            ->assertDontSee('Offre d’une entreprise en attente')
            ->assertDontSee('Offre d’une entreprise refusée');
    }

    public function test_candidate_can_browse_visible_offers(): void
    {
        $company = Company::factory()->approved()->create();
        JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Offre pour les candidats',
        ]);

        $this->actingAs(User::factory()->candidate()->create())
            ->get(route('offers.index'))
            ->assertOk()
            ->assertSee('Offre pour les candidats');
    }

    public function test_guest_can_view_a_visible_offer_detail(): void
    {
        $company = Company::factory()->approved()->create(['name' => 'Acme SAS']);
        $offer = JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Développeur web confirmé',
            'description' => 'Description détaillée du poste.',
            'contract_type' => JobOffer::CONTRACT_CDI,
            'location' => 'Lyon',
        ]);

        $this->get(route('offers.show', $offer))
            ->assertOk()
            ->assertSee('Développeur web confirmé')
            ->assertSee('Description détaillée du poste.')
            ->assertSee('Acme SAS')
            ->assertSee('CDI')
            ->assertSee('Lyon');
    }

    public function test_non_visible_offers_are_not_accessible_as_public_detail_pages(): void
    {
        $approvedCompany = Company::factory()->approved()->create();
        $unpublished = JobOffer::factory()->unpublished()->create(['company_id' => $approvedCompany->id]);

        $pendingCompany = Company::factory()->create();
        $pendingOffer = JobOffer::factory()->create(['company_id' => $pendingCompany->id]);

        $rejectedCompany = Company::factory()->rejected()->create();
        $rejectedOffer = JobOffer::factory()->create(['company_id' => $rejectedCompany->id]);

        foreach ([$unpublished, $pendingOffer, $rejectedOffer] as $offer) {
            $this->get(route('offers.show', $offer))->assertNotFound();

            $this->actingAs(User::factory()->candidate()->create())
                ->get(route('offers.show', $offer))
                ->assertNotFound();
        }
    }

    public function test_expired_offers_remain_consultable_but_are_marked_as_no_longer_accepting_applications(): void
    {
        $company = Company::factory()->approved()->create();
        $expired = JobOffer::factory()->expired()->create([
            'company_id' => $company->id,
            'title' => 'Offre expirée consultable',
        ]);

        $this->get(route('offers.index'))
            ->assertOk()
            ->assertSee('Offre expirée consultable')
            ->assertSee('Expirée');

        $this->get(route('offers.show', $expired))
            ->assertOk()
            ->assertSee('Offre expirée consultable')
            ->assertSee('ne peut plus recevoir de candidature')
            ->assertSee('Expirée');
    }

    public function test_public_can_view_the_published_offers_of_an_approved_company(): void
    {
        $company = Company::factory()->approved()->create([
            'name' => 'Acme SAS',
            'sector' => 'Informatique',
        ]);
        JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Offre publiée de l’entreprise',
        ]);
        JobOffer::factory()->unpublished()->create([
            'company_id' => $company->id,
            'title' => 'Offre dépubliée de l’entreprise',
        ]);

        $otherCompany = Company::factory()->approved()->create();
        JobOffer::factory()->create([
            'company_id' => $otherCompany->id,
            'title' => 'Offre d’une autre entreprise',
        ]);

        $this->get(route('companies.show', $company))
            ->assertOk()
            ->assertSee('Acme SAS')
            ->assertSee('Informatique')
            ->assertSee('Offre publiée de l’entreprise')
            ->assertDontSee('Offre dépubliée de l’entreprise')
            ->assertDontSee('Offre d’une autre entreprise');
    }

    public function test_a_non_approved_company_has_no_public_page(): void
    {
        $pendingCompany = Company::factory()->create();
        $rejectedCompany = Company::factory()->rejected()->create();

        $this->get(route('companies.show', $pendingCompany))->assertNotFound();
        $this->get(route('companies.show', $rejectedCompany))->assertNotFound();
    }

    public function test_an_empty_state_is_shown_when_no_offer_is_visible(): void
    {
        $company = Company::factory()->approved()->create();
        JobOffer::factory()->unpublished()->create(['company_id' => $company->id]);

        $this->get(route('offers.index'))
            ->assertOk()
            ->assertSee('Aucune offre disponible pour le moment.');
    }

    public function test_offers_are_reachable_from_the_public_navigation(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Offres d’emploi')
            ->assertSee(route('offers.index'), false);
    }
}
