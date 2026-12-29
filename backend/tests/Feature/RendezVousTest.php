<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\RendezVous;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RendezVousTest extends TestCase
{
    use RefreshDatabase;

    public function test_prise_de_rendez_vous_valide(): void
    {
        Mail::fake();

        $client = Client::create([
            'nom' => 'Fadoua',
            'email' => 'client@example.com',
            'password' => 'password123',
        ]);

        $response = $this->actingAs($client, 'api')->postJson('/api/rendezvous', [
            'nom' => 'Fadoua',
            'email' => 'client@example.com',
            'service' => 'Visite technique',
            'date' => '2026-12-30',
            'hour' => '09:00',
            'marque' => 'Renault',
            'year' => 2020,
            'matricule' => 'AB123CD',
        ]);

        $response->assertCreated()
            ->assertJsonPath('rendezvous.statut', 'en_attente');

        $this->assertDatabaseHas('rendez_vous', [
            'email' => 'client@example.com',
            'service' => 'Visite technique',
            'matricule' => 'AB123CD',
            'client_id' => $client->id,
        ]);
    }

    public function test_rendez_vous_avec_champs_manquants(): void
    {
        $client = Client::create([
            'nom' => 'Fadoua',
            'email' => 'client@example.com',
            'password' => 'password123',
        ]);

        $response = $this->actingAs($client, 'api')->postJson('/api/rendezvous', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['nom', 'email', 'service', 'date', 'hour']);
    }

    public function test_suivi_d_un_rendez_vous_par_matricule(): void
    {
        RendezVous::create([
            'nom' => 'Fadoua',
            'email' => 'client@example.com',
            'service' => 'Vidange',
            'date' => '2026-12-30 09:00:00',
            'hour' => '09:00',
            'marque' => 'Renault',
            'year' => '2020',
            'matricule' => 'AB123CD',
            'statut' => 'en_attente',
        ]);

        $response = $this->getJson('/api/tracker?matricule=AB123CD');

        $response->assertOk()
            ->assertJsonPath('matricule', 'AB123CD')
            ->assertJsonPath('service', 'Vidange')
            ->assertJsonPath('statut', 'en_attente');
    }
}
