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

    public function test_visiteur_non_authentifie_ne_peut_pas_creer_rendez_vous(): void
    {
        $this->postJson('/api/rendezvous', [
            'nom' => 'Visiteur',
            'email' => 'visiteur@example.com',
            'service' => 'Visite technique',
            'date' => '2026-12-30',
            'hour' => '10:00',
        ])->assertUnauthorized();
    }

    public function test_creneau_deja_reserve_est_refuse(): void
    {
        Mail::fake();

        $client = Client::create([
            'nom' => 'Fadoua',
            'email' => 'client@example.com',
            'password' => 'password123',
        ]);

        $payload = [
            'nom' => 'Fadoua',
            'email' => 'client@example.com',
            'service' => 'Visite technique',
            'date' => '2026-12-30',
            'hour' => '10:00',
            'marque' => 'Peugeot',
            'year' => 2021,
            'matricule' => 'EF456GH',
        ];

        $this->actingAs($client, 'api')
            ->postJson('/api/rendezvous', $payload)
            ->assertCreated();

        $this->actingAs($client, 'api')
            ->postJson('/api/rendezvous', $payload)
            ->assertUnprocessable();
    }

    public function test_suivi_sans_matricule_retourne_422(): void
    {
        $this->getJson('/api/tracker')
            ->assertUnprocessable();
    }

    public function test_suivi_matricule_introuvable_retourne_404(): void
    {
        $this->getJson('/api/tracker?matricule=INCONNU999')
            ->assertNotFound();
    }

    public function test_dates_disponibles_retourne_une_liste_json(): void
    {
        $response = $this->getJson('/api/available-dates');

        $response->assertOk();
        $this->assertIsArray($response->json());
        $this->assertNotEmpty($response->json());
    }

    public function test_heures_disponibles_sans_date_retourne_400(): void
    {
        $client = Client::create([
            'nom' => 'Fadoua',
            'email' => 'client@example.com',
            'password' => 'password123',
        ]);

        $this->actingAs($client, 'api')
            ->getJson('/api/available-hours')
            ->assertStatus(400);
    }

    public function test_heures_disponibles_excluent_creneau_reserve(): void
    {
        $client = Client::create([
            'nom' => 'Fadoua',
            'email' => 'client@example.com',
            'password' => 'password123',
        ]);

        RendezVous::create([
            'nom' => 'Fadoua',
            'email' => 'client@example.com',
            'service' => 'Vidange',
            'date' => '2026-12-30 00:00:00',
            'hour' => '09:00',
            'marque' => 'Renault',
            'year' => '2020',
            'matricule' => 'AB123CD',
            'statut' => 'en_attente',
        ]);

        $response = $this->actingAs($client, 'api')
            ->getJson('/api/available-hours?date=2026-12-30');

        $response->assertOk();
        $this->assertNotContains('09:00', $response->json());
        $this->assertContains('10:00', $response->json());
    }
}
