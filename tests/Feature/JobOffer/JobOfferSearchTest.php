<?php

namespace Tests\Feature\JobOffer;

use App\Models\Company;
use App\Models\JobOffer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobOfferSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_search_page_presents_the_search_filters(): void
    {
        $this->get(route('offers.index'))
            ->assertOk()
            ->assertSee('Mot-clé')
            ->assertSee('Localisation')
            ->assertSee('Type de contrat')
            ->assertSee('Entreprise')
            ->assertSee('Secteur d’activité')
            ->assertSee('name="keyword"', false)
            ->assertSee('name="location"', false)
            ->assertSee('name="contract_type"', false)
            ->assertSee('name="company"', false)
            ->assertSee('name="sector"', false)
            ->assertSee('Rechercher');
    }

    public function test_keyword_search_matches_the_title_description_or_required_skills(): void
    {
        $company = Company::factory()->approved()->create();

        JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Développeur Laravel confirmé',
            'description' => 'Poste en équipe produit.',
            'required_skills' => 'PHP, Git',
        ]);
        JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Développeur backend',
            'description' => 'Expérience de Symfony souhaitée.',
            'required_skills' => 'PHP, Git',
        ]);
        JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Administrateur systèmes',
            'description' => 'Maintenance des serveurs.',
            'required_skills' => 'Docker, Kubernetes',
        ]);

        $this->get(route('offers.index', ['keyword' => 'Laravel']))
            ->assertOk()
            ->assertSee('Développeur Laravel confirmé')
            ->assertDontSee('Développeur backend')
            ->assertDontSee('Administrateur systèmes');

        $this->get(route('offers.index', ['keyword' => 'Symfony']))
            ->assertOk()
            ->assertDontSee('Développeur Laravel confirmé')
            ->assertSee('Développeur backend')
            ->assertDontSee('Administrateur systèmes');

        $this->get(route('offers.index', ['keyword' => 'Docker']))
            ->assertOk()
            ->assertDontSee('Développeur Laravel confirmé')
            ->assertDontSee('Développeur backend')
            ->assertSee('Administrateur systèmes');
    }

    public function test_keyword_search_is_case_insensitive(): void
    {
        $company = Company::factory()->approved()->create();
        JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Développeur Laravel confirmé',
        ]);

        $this->get(route('offers.index', ['keyword' => 'laravel']))
            ->assertOk()
            ->assertSee('Développeur Laravel confirmé');
    }

    public function test_search_can_filter_by_location(): void
    {
        $company = Company::factory()->approved()->create();
        JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Offre à Lyon',
            'location' => 'Lyon',
        ]);
        JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Offre à Paris',
            'location' => 'Paris',
        ]);

        $this->get(route('offers.index', ['location' => 'lyon']))
            ->assertOk()
            ->assertSee('Offre à Lyon')
            ->assertDontSee('Offre à Paris');
    }

    public function test_search_can_filter_by_contract_type(): void
    {
        $company = Company::factory()->approved()->create();
        JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Offre en CDI',
            'contract_type' => JobOffer::CONTRACT_CDI,
        ]);
        JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Offre en CDD',
            'contract_type' => JobOffer::CONTRACT_CDD,
        ]);
        JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Offre en stage',
            'contract_type' => JobOffer::CONTRACT_STAGE,
        ]);

        $this->get(route('offers.index', ['contract_type' => JobOffer::CONTRACT_CDI]))
            ->assertOk()
            ->assertSee('Offre en CDI')
            ->assertDontSee('Offre en CDD')
            ->assertDontSee('Offre en stage');
    }

    public function test_an_invalid_contract_type_is_rejected(): void
    {
        $company = Company::factory()->approved()->create();
        JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Offre en CDI',
            'contract_type' => JobOffer::CONTRACT_CDI,
        ]);

        $this->get(route('offers.index', ['contract_type' => 'temps_plein']))
            ->assertRedirect()
            ->assertSessionHasErrors('contract_type');
    }

    public function test_non_string_search_criteria_are_rejected(): void
    {
        $this->get(route('offers.index', ['keyword' => ['Laravel']]))
            ->assertRedirect()
            ->assertSessionHasErrors('keyword');
    }

    public function test_too_long_search_criteria_are_rejected(): void
    {
        $this->get(route('offers.index', ['keyword' => str_repeat('a', 256)]))
            ->assertRedirect()
            ->assertSessionHasErrors('keyword');
    }

    public function test_search_can_filter_by_company_name(): void
    {
        $acme = Company::factory()->approved()->create(['name' => 'Acme SAS']);
        JobOffer::factory()->create([
            'company_id' => $acme->id,
            'title' => 'Offre chez Acme',
        ]);

        $globex = Company::factory()->approved()->create(['name' => 'Globex SARL']);
        JobOffer::factory()->create([
            'company_id' => $globex->id,
            'title' => 'Offre chez Globex',
        ]);

        $this->get(route('offers.index', ['company' => 'acme']))
            ->assertOk()
            ->assertSee('Offre chez Acme')
            ->assertDontSee('Offre chez Globex');
    }

    public function test_search_can_filter_by_activity_sector(): void
    {
        $techCompany = Company::factory()->approved()->create([
            'name' => 'TechnoPlus',
            'sector' => 'Informatique',
        ]);
        JobOffer::factory()->create([
            'company_id' => $techCompany->id,
            'title' => 'Offre dans l’informatique',
        ]);

        $healthCompany = Company::factory()->approved()->create([
            'name' => 'SantéConseil',
            'sector' => 'Santé',
        ]);
        JobOffer::factory()->create([
            'company_id' => $healthCompany->id,
            'title' => 'Offre dans la santé',
        ]);

        $this->get(route('offers.index', ['sector' => 'infor']))
            ->assertOk()
            ->assertSee('Offre dans l’informatique')
            ->assertDontSee('Offre dans la santé');
    }

    public function test_a_candidate_can_use_the_search(): void
    {
        $company = Company::factory()->approved()->create();
        JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Offre recherchée par un candidat',
            'location' => 'Nantes',
        ]);
        JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Autre offre',
            'location' => 'Lille',
        ]);

        $this->actingAs(User::factory()->candidate()->create())
            ->get(route('offers.index', ['location' => 'Nantes']))
            ->assertOk()
            ->assertSee('Offre recherchée par un candidat')
            ->assertDontSee('Autre offre');
    }

    public function test_filters_can_be_combined(): void
    {
        $acme = Company::factory()->approved()->create([
            'name' => 'Acme SAS',
            'sector' => 'Informatique',
        ]);
        $globex = Company::factory()->approved()->create([
            'name' => 'Globex SARL',
            'sector' => 'Santé',
        ]);

        JobOffer::factory()->create([
            'company_id' => $acme->id,
            'title' => 'Poste Laravel correspondant',
            'location' => 'Lyon',
            'contract_type' => JobOffer::CONTRACT_CDI,
        ]);
        JobOffer::factory()->create([
            'company_id' => $acme->id,
            'title' => 'Poste Laravel à Paris',
            'location' => 'Paris',
            'contract_type' => JobOffer::CONTRACT_CDI,
        ]);
        JobOffer::factory()->create([
            'company_id' => $acme->id,
            'title' => 'Poste Laravel junior',
            'location' => 'Lyon',
            'contract_type' => JobOffer::CONTRACT_CDD,
        ]);
        JobOffer::factory()->create([
            'company_id' => $globex->id,
            'title' => 'Poste Laravel chez Globex',
            'location' => 'Lyon',
            'contract_type' => JobOffer::CONTRACT_CDI,
        ]);
        JobOffer::factory()->create([
            'company_id' => $acme->id,
            'title' => 'Poste de comptable',
            'location' => 'Lyon',
            'contract_type' => JobOffer::CONTRACT_CDI,
        ]);

        $this->get(route('offers.index', [
            'keyword' => 'Laravel',
            'location' => 'Lyon',
            'contract_type' => JobOffer::CONTRACT_CDI,
            'company' => 'Acme',
            'sector' => 'Informatique',
        ]))
            ->assertOk()
            ->assertSee('Poste Laravel correspondant')
            ->assertDontSee('Poste Laravel à Paris')
            ->assertDontSee('Poste Laravel junior')
            ->assertDontSee('Poste Laravel chez Globex')
            ->assertDontSee('Poste de comptable');
    }

    public function test_search_returns_only_visible_offers(): void
    {
        $approvedCompany = Company::factory()->approved()->create();
        JobOffer::factory()->create([
            'company_id' => $approvedCompany->id,
            'title' => 'Offre visible Laravel',
        ]);
        JobOffer::factory()->unpublished()->create([
            'company_id' => $approvedCompany->id,
            'title' => 'Offre dépubliée Laravel',
        ]);

        $pendingCompany = Company::factory()->create();
        JobOffer::factory()->create([
            'company_id' => $pendingCompany->id,
            'title' => 'Offre en attente Laravel',
        ]);

        $rejectedCompany = Company::factory()->rejected()->create();
        JobOffer::factory()->create([
            'company_id' => $rejectedCompany->id,
            'title' => 'Offre refusée Laravel',
        ]);

        $this->get(route('offers.index', ['keyword' => 'Laravel']))
            ->assertOk()
            ->assertSee('Offre visible Laravel')
            ->assertDontSee('Offre dépubliée Laravel')
            ->assertDontSee('Offre en attente Laravel')
            ->assertDontSee('Offre refusée Laravel');
    }

    public function test_a_clear_empty_state_is_shown_when_no_offer_matches_the_search(): void
    {
        $company = Company::factory()->approved()->create();
        JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Offre existante',
            'location' => 'Lyon',
        ]);

        $this->get(route('offers.index', ['location' => 'Zzzville']))
            ->assertOk()
            ->assertSee('Aucune offre ne correspond à vos critères de recherche.')
            ->assertDontSee('Aucune offre disponible pour le moment.')
            ->assertDontSee('Offre existante')
            ->assertSee('0 offres trouvées')
            ->assertSee('Réinitialiser');
    }

    public function test_the_search_values_are_preserved_after_a_search(): void
    {
        $company = Company::factory()->approved()->create(['name' => 'Acme SAS', 'sector' => 'Informatique']);
        JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Développeur Laravel confirmé',
            'location' => 'Lyon',
            'contract_type' => JobOffer::CONTRACT_CDI,
        ]);

        $this->get(route('offers.index', [
            'keyword' => 'Laravel',
            'location' => 'Lyon',
            'contract_type' => JobOffer::CONTRACT_CDI,
            'company' => 'Acme',
            'sector' => 'Informatique',
        ]))
            ->assertOk()
            ->assertSee('value="Laravel"', false)
            ->assertSee('value="Lyon"', false)
            ->assertSee('value="Acme"', false)
            ->assertSee('value="Informatique"', false)
            ->assertSee('value="cdi" selected', false);
    }

    public function test_search_results_are_paginated_and_keep_the_filters(): void
    {
        $company = Company::factory()->approved()->create();

        for ($i = 1; $i <= 12; $i++) {
            JobOffer::factory()->create([
                'company_id' => $company->id,
                'title' => sprintf('Offre paginée %02d', $i),
                'created_at' => now()->addMinutes($i),
            ]);
        }
        JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Offre hors recherche',
        ]);

        $this->get(route('offers.index', ['keyword' => 'paginée']))
            ->assertOk()
            ->assertSee('12 offres trouvées')
            ->assertSee('Offre paginée 12')
            ->assertSee('Offre paginée 03')
            ->assertDontSee('Offre paginée 02')
            ->assertDontSee('Offre paginée 01')
            ->assertDontSee('Offre hors recherche')
            ->assertSee('keyword=pagin%C3%A9e', false);

        $this->get(route('offers.index', ['keyword' => 'paginée', 'page' => 2]))
            ->assertOk()
            ->assertSee('Offre paginée 02')
            ->assertSee('Offre paginée 01')
            ->assertDontSee('Offre paginée 12');
    }
}
