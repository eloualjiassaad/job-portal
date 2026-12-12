<?php

namespace Tests\Feature\Candidate;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CandidateProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_can_view_their_profile_with_identity_from_account(): void
    {
        $user = User::factory()->candidate()->create([
            'first_name' => 'Amina',
            'last_name' => 'Benali',
        ]);

        $response = $this->actingAs($user)->get(route('candidate.profile.edit'));

        $response->assertOk();
        $response->assertSee('Mon profil candidat');
        $response->assertSee('Amina');
        $response->assertSee('Benali');
        $this->assertDatabaseHas('candidate_profiles', ['user_id' => $user->id]);
    }

    public function test_candidate_can_reach_their_profile_from_the_candidate_area(): void
    {
        $user = User::factory()->candidate()->create();

        $this->actingAs($user)
            ->get(route('candidate.dashboard'))
            ->assertOk()
            ->assertSee('Mon profil candidat')
            ->assertSee(route('candidate.profile.edit'), false);
    }

    public function test_recruiter_and_admin_cannot_access_candidate_profile(): void
    {
        $this->actingAs(User::factory()->recruiter()->create())
            ->get(route('candidate.profile.edit'))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('candidate.profile.edit'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_from_candidate_profile(): void
    {
        $this->get(route('candidate.profile.edit'))
            ->assertRedirect(route('login'));
    }

    public function test_candidate_can_upload_a_photo_and_a_private_cv(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = User::factory()->candidate()->create();

        $response = $this->actingAs($user)->patch(route('candidate.profile.update'), [
            'photo' => UploadedFile::fake()->image('profil.jpg', 200, 200),
            'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('candidate.profile.edit'));
        $response->assertSessionHasNoErrors();

        $profile = $user->candidateProfile()->firstOrFail();

        $this->assertNotNull($profile->photo_path);
        $this->assertNotNull($profile->cv_path);
        Storage::disk('public')->assertExists($profile->photo_path);
        Storage::disk('local')->assertExists($profile->cv_path);
        Storage::disk('public')->assertMissing($profile->cv_path);
    }

    public function test_profile_page_displays_the_uploaded_photo_and_cv_download_link(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = User::factory()->candidate()->create();

        $this->actingAs($user)->patch(route('candidate.profile.update'), [
            'photo' => UploadedFile::fake()->image('profil.jpg', 200, 200),
            'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $profile = $user->candidateProfile()->firstOrFail();

        $this->actingAs($user)
            ->get(route('candidate.profile.edit'))
            ->assertOk()
            ->assertSee($profile->photo_path, false)
            ->assertSee('Télécharger mon CV')
            ->assertSee(route('candidate.profile.cv'), false);
    }

    public function test_replacing_photo_and_cv_removes_the_previous_files(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = User::factory()->candidate()->create();
        $profile = $user->candidateProfile()->create([
            'photo_path' => 'candidate-photos/ancienne-photo.jpg',
            'cv_path' => 'candidate-cvs/ancien-cv.pdf',
        ]);

        Storage::disk('public')->put($profile->photo_path, 'ancienne photo');
        Storage::disk('local')->put($profile->cv_path, 'ancien cv');

        $this->actingAs($user)->patch(route('candidate.profile.update'), [
            'photo' => UploadedFile::fake()->image('nouvelle-photo.png', 100, 100),
            'cv' => UploadedFile::fake()->create('nouveau-cv.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $profile->refresh();

        Storage::disk('public')->assertMissing('candidate-photos/ancienne-photo.jpg');
        Storage::disk('local')->assertMissing('candidate-cvs/ancien-cv.pdf');
        Storage::disk('public')->assertExists($profile->photo_path);
        Storage::disk('local')->assertExists($profile->cv_path);
    }

    public function test_photo_and_cv_uploads_are_validated(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = User::factory()->candidate()->create();

        $response = $this->actingAs($user)
            ->from(route('candidate.profile.edit'))
            ->patch(route('candidate.profile.update'), [
                'photo' => UploadedFile::fake()->create('photo.txt', 10, 'text/plain'),
                'cv' => UploadedFile::fake()->create('cv.exe', 10, 'application/x-msdownload'),
            ]);

        $response->assertRedirect(route('candidate.profile.edit'));
        $response->assertSessionHasErrors(['photo', 'cv']);

        $profile = $user->candidateProfile()->firstOrFail();
        $this->assertNull($profile->photo_path);
        $this->assertNull($profile->cv_path);
    }

    public function test_candidate_can_download_their_own_cv(): void
    {
        Storage::fake('local');

        $user = User::factory()->candidate()->create([
            'first_name' => 'Amina',
            'last_name' => 'Benali',
        ]);
        $profile = $user->candidateProfile()->create([
            'cv_path' => 'candidate-cvs/cv.pdf',
        ]);
        Storage::disk('local')->put($profile->cv_path, 'contenu du cv');

        $response = $this->actingAs($user)->get(route('candidate.profile.cv'));

        $response->assertOk();
        $response->assertDownload();
    }

    public function test_candidate_without_cv_gets_not_found(): void
    {
        $user = User::factory()->candidate()->create();

        $this->actingAs($user)
            ->get(route('candidate.profile.cv'))
            ->assertNotFound();
    }

    public function test_a_denied_cv_download_does_not_create_a_profile_for_the_requester(): void
    {
        Storage::fake('local');

        $owner = User::factory()->candidate()->create();
        $ownerProfile = $owner->candidateProfile()->create([
            'cv_path' => 'candidate-cvs/cv.pdf',
        ]);
        Storage::disk('local')->put($ownerProfile->cv_path, 'contenu du cv');

        $otherCandidate = User::factory()->candidate()->create();

        $this->actingAs($otherCandidate)
            ->get(route('candidate.profile.cv'))
            ->assertNotFound();

        $this->assertDatabaseMissing('candidate_profiles', ['user_id' => $otherCandidate->id]);
    }

    public function test_only_the_owning_candidate_can_download_the_profile_cv(): void
    {
        Storage::fake('local');

        $owner = User::factory()->candidate()->create();
        $ownerProfile = $owner->candidateProfile()->create([
            'cv_path' => 'candidate-cvs/cv.pdf',
        ]);
        Storage::disk('local')->put($ownerProfile->cv_path, 'contenu du cv');

        $otherCandidate = User::factory()->candidate()->create();

        $this->actingAs($otherCandidate)
            ->get(route('candidate.profile.cv'))
            ->assertNotFound();

        $this->actingAs(User::factory()->recruiter()->create())
            ->get(route('candidate.profile.cv'))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('candidate.profile.cv'))
            ->assertOk();
    }
}
