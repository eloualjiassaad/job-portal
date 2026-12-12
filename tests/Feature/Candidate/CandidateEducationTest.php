<?php

namespace Tests\Feature\Candidate;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CandidateEducationTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_can_open_the_education_creation_form(): void
    {
        $user = User::factory()->candidate()->create();

        $this->actingAs($user)
            ->get(route('candidate.educations.create'))
            ->assertOk()
            ->assertSee('Ajouter une formation');
    }

    public function test_candidate_can_add_an_education(): void
    {
        $user = User::factory()->candidate()->create();

        $response = $this->actingAs($user)->post(route('candidate.educations.store'), [
            'diploma' => 'Master informatique',
            'institution' => 'Université de Paris',
            'start_date' => '2018-09-01',
            'end_date' => '2020-06-30',
            'description' => 'Spécialité génie logiciel.',
        ]);

        $response->assertRedirect(route('candidate.profile.edit'));
        $response->assertSessionHasNoErrors();

        $profile = $user->candidateProfile()->firstOrFail();
        $this->assertDatabaseHas('candidate_educations', [
            'candidate_profile_id' => $profile->id,
            'diploma' => 'Master informatique',
            'institution' => 'Université de Paris',
            'start_date' => '2018-09-01',
            'end_date' => '2020-06-30',
        ]);
    }

    public function test_an_education_without_end_date_is_displayed_without_an_end_date(): void
    {
        $user = User::factory()->candidate()->create();

        $this->actingAs($user)->post(route('candidate.educations.store'), [
            'diploma' => 'Licence informatique',
            'institution' => 'Université de Lyon',
            'start_date' => '2024-09-01',
        ])->assertSessionHasNoErrors();

        $profile = $user->candidateProfile()->firstOrFail();
        $this->assertNull($profile->educations()->firstOrFail()->end_date);

        $this->actingAs($user)
            ->get(route('candidate.profile.edit'))
            ->assertSee('Licence informatique')
            ->assertSee('01/09/2024')
            ->assertDontSee('En cours');
    }

    public function test_an_education_submitted_with_an_empty_end_date_has_no_end_date(): void
    {
        $user = User::factory()->candidate()->create();

        $this->actingAs($user)->post(route('candidate.educations.store'), [
            'diploma' => 'Licence informatique',
            'institution' => 'Université de Lyon',
            'start_date' => '2024-09-01',
            'end_date' => '',
            'description' => '',
        ])->assertSessionHasNoErrors();

        $profile = $user->candidateProfile()->firstOrFail();
        $this->assertNull($profile->educations()->firstOrFail()->end_date);
    }

    public function test_education_fields_are_validated(): void
    {
        $user = User::factory()->candidate()->create();

        $response = $this->actingAs($user)
            ->from(route('candidate.educations.create'))
            ->post(route('candidate.educations.store'), [
                'diploma' => '',
                'institution' => '',
                'start_date' => '',
                'end_date' => '2020-01-01',
            ]);

        $response->assertRedirect(route('candidate.educations.create'));
        $response->assertSessionHasErrors(['diploma', 'institution', 'start_date']);

        $response = $this->actingAs($user)
            ->from(route('candidate.educations.create'))
            ->post(route('candidate.educations.store'), [
                'diploma' => 'Master informatique',
                'institution' => 'Université de Paris',
                'start_date' => '2022-01-01',
                'end_date' => '2021-01-01',
            ]);

        $response->assertSessionHasErrors('end_date');
        $this->assertDatabaseCount('candidate_educations', 0);
    }

    public function test_candidate_can_edit_their_own_education(): void
    {
        $user = User::factory()->candidate()->create();
        $profile = $user->candidateProfile()->create();
        $education = $profile->educations()->create([
            'diploma' => 'Licence informatique',
            'institution' => 'Université de Lyon',
            'start_date' => '2020-09-01',
        ]);

        $this->actingAs($user)
            ->get(route('candidate.educations.edit', $education))
            ->assertOk()
            ->assertSee('Licence informatique')
            ->assertSee('Université de Lyon');

        $response = $this->actingAs($user)->patch(route('candidate.educations.update', $education), [
            'diploma' => 'Master informatique',
            'institution' => 'Université de Lyon',
            'start_date' => '2020-09-01',
            'end_date' => '2022-06-30',
            'description' => 'Spécialité génie logiciel.',
        ]);

        $response->assertRedirect(route('candidate.profile.edit'));
        $response->assertSessionHasNoErrors();

        $education->refresh();
        $this->assertSame('Master informatique', $education->diploma);
        $this->assertSame('2022-06-30', $education->end_date->toDateString());
    }

    public function test_candidate_can_remove_their_own_education(): void
    {
        $user = User::factory()->candidate()->create();
        $profile = $user->candidateProfile()->create();
        $education = $profile->educations()->create([
            'diploma' => 'Licence informatique',
            'institution' => 'Université de Lyon',
            'start_date' => '2020-09-01',
        ]);

        $response = $this->actingAs($user)->delete(route('candidate.educations.destroy', $education));

        $response->assertRedirect(route('candidate.profile.edit'));
        $this->assertDatabaseMissing('candidate_educations', ['id' => $education->id]);
    }

    public function test_candidate_cannot_manage_another_candidates_education(): void
    {
        $owner = User::factory()->candidate()->create();
        $ownerProfile = $owner->candidateProfile()->create();
        $education = $ownerProfile->educations()->create([
            'diploma' => 'Licence informatique',
            'institution' => 'Université de Lyon',
            'start_date' => '2020-09-01',
        ]);

        $otherCandidate = User::factory()->candidate()->create();

        $this->actingAs($otherCandidate)
            ->get(route('candidate.educations.edit', $education))
            ->assertNotFound();

        $this->actingAs($otherCandidate)
            ->patch(route('candidate.educations.update', $education), [
                'diploma' => 'Diplôme modifié',
                'institution' => 'Université de Lyon',
                'start_date' => '2020-09-01',
            ])
            ->assertNotFound();

        $this->actingAs($otherCandidate)
            ->delete(route('candidate.educations.destroy', $education))
            ->assertNotFound();

        $education->refresh();
        $this->assertSame('Licence informatique', $education->diploma);
    }

    public function test_recruiter_cannot_access_education_management(): void
    {
        $this->actingAs(User::factory()->recruiter()->create())
            ->get(route('candidate.educations.create'))
            ->assertForbidden();
    }
}
