<?php

namespace Tests\Feature;

use Tests\TestCase;

class FoundationTest extends TestCase
{
    public function test_home_page_is_served_in_french_with_bootstrap(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<html lang="fr">', false);
        $response->assertSee('Accueil');
        $response->assertSee('Bienvenue', false);
        $response->assertSee('https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css', false);
        $response->assertSee('https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js', false);
        $response->assertSee('integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX"', false);
        $response->assertSee('integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu"', false);
        $response->assertDontSee('tailwind', false);
        $response->assertDontSee('bunny', false);
    }

    public function test_application_locale_and_validation_messages_are_french(): void
    {
        $this->assertSame('fr', app()->getLocale());
        $this->assertSame(
            'Le champ email est obligatoire.',
            trans('validation.required', ['attribute' => 'email'])
        );
        $this->assertSame(
            'vendredi 11 décembre 2026',
            now()->setDate(2026, 12, 11)->translatedFormat('l d F Y')
        );
    }

    public function test_layout_displays_flash_messages(): void
    {
        $this->withSession(['success' => 'Opération réussie.'])
            ->get('/')
            ->assertSee('Opération réussie.');

        $this->withSession(['error' => 'Une erreur est survenue.'])
            ->get('/')
            ->assertSee('Une erreur est survenue.');
    }
}
