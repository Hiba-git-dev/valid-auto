<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\RendezVous;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_visiteur_ne_peut_pas_acceder_au_dashboard(): void
    {
        $this->getJson('/api/dashboard/stats')->assertUnauthorized();
        $this->getJson('/api/dashboard/rendezvous')->assertUnauthorized();
        $this->getJson('/api/dashboard/profil')->assertUnauthorized();
    }

    public function test_client_voit_ses_stats_et_seulement_ses_rendezvous(): void
    {
        $client = Client::create([
            'nom' => 'Fadoua',
            'email' => 'fadoua.client@example.com',
            'password' => 'password123',
        ]);

        $autreClient = Client::create([
            'nom' => 'Autre',
            'email' => 'autre.client@example.com',
            'password' => 'password123',
        ]);

        RendezVous::create([
            'nom' => 'Fadoua',
            'email' => $client->email,
            'service' => 'Visite technique',
            'date' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'hour' => '10:00',
            'marque' => 'Renault',
            'year' => '2022',
            'matricule' => 'AA111BB',
            'client_id' => $client->id,
            'statut' => 'en_attente',
        ]);

        RendezVous::create([
            'nom' => 'Autre',
            'email' => $autreClient->email,
            'service' => 'Vidange',
            'date' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'hour' => '11:00',
            'marque' => 'Peugeot',
            'year' => '2021',
            'matricule' => 'CC222DD',
            'client_id' => $autreClient->id,
            'statut' => 'en_attente',
        ]);

        $this->actingAs($client, 'api')
            ->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertJson([
                'total_rdv' => 1,
                'upcoming_rdv' => 1,
                'past_rdv' => 0,
                'total_reports' => 0,
            ]);

        $rdvs = $this->actingAs($client, 'api')
            ->getJson('/api/dashboard/rendezvous')
            ->assertOk()
            ->json();

        $this->assertCount(1, $rdvs);
        $this->assertSame('AA111BB', $rdvs[0]['matricule']);
    }

    public function test_client_peut_annuler_son_rendez_vous_futur(): void
    {
        $client = Client::create([
            'nom' => 'Fadoua',
            'email' => 'fadoua.client@example.com',
            'password' => 'password123',
        ]);

        $rdv = RendezVous::create([
            'nom' => 'Fadoua',
            'email' => $client->email,
            'service' => 'Pneumatiques',
            'date' => now()->addDays(7)->format('Y-m-d H:i:s'),
            'hour' => '14:00',
            'marque' => 'Dacia',
            'year' => '2023',
            'matricule' => 'EE333FF',
            'client_id' => $client->id,
            'statut' => 'en_attente',
        ]);

        $this->actingAs($client, 'api')
            ->deleteJson("/api/dashboard/rendezvous/{$rdv->id}")
            ->assertOk();

        $this->assertDatabaseHas('rendez_vous', [
            'id' => $rdv->id,
            'statut' => 'annulé',
        ]);
    }

    public function test_client_ne_peut_pas_annuler_le_rendez_vous_d_un_autre_client(): void
    {
        $client = Client::create([
            'nom' => 'Fadoua',
            'email' => 'fadoua.client@example.com',
            'password' => 'password123',
        ]);

        $autreClient = Client::create([
            'nom' => 'Autre',
            'email' => 'autre.client@example.com',
            'password' => 'password123',
        ]);

        $rdvAutre = RendezVous::create([
            'nom' => 'Autre',
            'email' => $autreClient->email,
            'service' => 'Vidange',
            'date' => now()->addDays(7)->format('Y-m-d H:i:s'),
            'hour' => '15:00',
            'marque' => 'Citroen',
            'year' => '2019',
            'matricule' => 'GG444HH',
            'client_id' => $autreClient->id,
            'statut' => 'en_attente',
        ]);

        $this->actingAs($client, 'api')
            ->deleteJson("/api/dashboard/rendezvous/{$rdvAutre->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('rendez_vous', [
            'id' => $rdvAutre->id,
            'statut' => 'en_attente',
        ]);
    }

    public function test_client_peut_mettre_a_jour_son_profil(): void
    {
        $client = Client::create([
            'nom' => 'Fadoua',
            'email' => 'fadoua.client@example.com',
            'password' => 'password123',
        ]);

        $this->actingAs($client, 'api')
            ->putJson('/api/dashboard/profil', [
                'nom' => 'Fadoua Bouaicha',
                'telephone' => '0612345678',
            ])
            ->assertOk()
            ->assertJsonPath('user.nom', 'Fadoua Bouaicha')
            ->assertJsonPath('user.telephone', '0612345678');

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'nom' => 'Fadoua Bouaicha',
            'telephone' => '0612345678',
        ]);
    }

    public function test_changement_mot_de_passe_refuse_si_actuel_incorrect(): void
    {
        $client = Client::create([
            'nom' => 'Fadoua',
            'email' => 'fadoua.client@example.com',
            'password' => 'password123',
        ]);

        $this->actingAs($client, 'api')
            ->putJson('/api/dashboard/password', [
                'current_password' => 'mauvais',
                'password' => 'nouveau123',
                'password_confirmation' => 'nouveau123',
            ])
            ->assertUnprocessable();
    }
}
