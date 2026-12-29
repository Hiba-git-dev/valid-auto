<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_inscription_reussie(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Fadoua',
            'email' => 'fadoua@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'token']);

        $this->assertDatabaseHas('users', ['email' => 'fadoua@example.com']);
    }

    public function test_inscription_avec_email_deja_pris(): void
    {
        User::create([
            'name' => 'Fadoua',
            'email' => 'fadoua@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/register', [
            'name' => 'Autre',
            'email' => 'fadoua@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_connexion_reussie(): void
    {
        Client::create([
            'nom' => 'Fadoua',
            'email' => 'client@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'client@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['user' => ['id', 'nom', 'email'], 'token']);
    }

    public function test_mauvais_mot_de_passe(): void
    {
        Client::create([
            'nom' => 'Fadoua',
            'email' => 'client@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'client@example.com',
            'password' => 'mauvais-mot-de-passe',
        ]);

        $response->assertUnauthorized()
            ->assertJson(['message' => 'Invalid credentials']);
    }
}
