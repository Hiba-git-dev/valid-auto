<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactTest extends TestCase
{
    public function test_formulaire_contact_valide_retourne_succes(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/contact', [
            'nom' => 'Fadoua',
            'email' => 'fadoua@example.com',
            'telephone' => '0612345678',
            'message' => 'Bonjour, je souhaite un renseignement.',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
            ]);
    }

    public function test_formulaire_contact_avec_champs_manquants_retourne_422(): void
    {
        $this->postJson('/api/contact', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nom', 'email', 'message']);
    }
}
