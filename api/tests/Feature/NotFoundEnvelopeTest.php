<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotFoundEnvelopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_resources_return_json_404(): void
    {
        $token = User::factory()->create(['role' => 'admin'])->createToken('auth')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/products/999999')
            ->assertStatus(404)
            ->assertHeader('content-type', 'application/json');

        $this->withToken($token)
            ->postJson('/api/movements/999999/reversal', ['reason' => 'Estorno teste'])
            ->assertStatus(404)
            ->assertHeader('content-type', 'application/json');

        $this->withToken($token)
            ->putJson('/api/users/999999', [
                'name' => 'Ninguém',
                'email' => 'ninguem@estoquepro.local',
                'role' => 'operador',
            ])
            ->assertStatus(404)
            ->assertHeader('content-type', 'application/json');
    }
}