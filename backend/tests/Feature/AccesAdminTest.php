<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccesAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_visiteur_ne_voit_pas_les_rendezvous(): void
    {
        $this->getJson('/api/rendezvous')->assertUnauthorized();
    }
}
