<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccesAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_visiteur_ne_voit_pas_les_rendezvous(): void
    {
        $this->getJson('/api/rendezvous')->assertUnauthorized();
    }

    public function test_un_client_connecte_ne_voit_pas_les_rendezvous_admin(): void
    {
        $client = Client::create([
            'nom' => 'Fadoua',
            'email' => 'client@example.com',
            'password' => 'password123',
        ]);

        $this->actingAs($client, 'sanctum')
            ->getJson('/api/rendezvous')
            ->assertForbidden()
            ->assertJson(['message' => 'Accès refusé.']);
    }

    public function test_un_utilisateur_sans_role_admin_ne_voit_pas_les_rendezvous(): void
    {
        $user = User::create([
            'name' => 'Utilisateur Standard',
            'email' => 'user@example.com',
            'password' => 'password123',
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/rendezvous')
            ->assertForbidden()
            ->assertJson(['message' => 'Accès refusé.']);
    }
}
