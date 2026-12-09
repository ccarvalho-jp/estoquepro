<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_token_and_user(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@estoquepro.local',
            'password' => 'senha12345',
            'role' => 'admin',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'admin@estoquepro.local',
            'password' => 'senha12345',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']])
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', 'admin@estoquepro.local')
            ->assertJsonPath('user.role', 'admin')
            ->assertJsonMissingPath('user.password');

        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
        ]);
    }

    public function test_login_with_invalid_credentials_returns_422_without_token(): void
    {
        User::factory()->create([
            'email' => 'admin@estoquepro.local',
            'password' => 'senha12345',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'admin@estoquepro.local',
            'password' => 'senha-errada',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('code', 'VALIDACAO')
            ->assertJsonPath('errors.email.0', 'Credenciais inválidas.')
            ->assertJsonMissingPath('token');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->postJson('/api/login', [])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDACAO')
            ->assertJsonStructure(['message', 'code', 'errors' => ['email', 'password']]);
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/me')
            ->assertStatus(401)
            ->assertJson([
                'message' => 'Não autenticado.',
                'code' => 'NAO_AUTENTICADO',
            ]);
    }

    public function test_unauthenticated_request_without_json_accept_header_still_returns_401(): void
    {
        $this->get('/api/me')
            ->assertStatus(401)
            ->assertJson([
                'message' => 'Não autenticado.',
                'code' => 'NAO_AUTENTICADO',
            ]);
    }

    public function test_me_returns_authenticated_user(): void
    {
        $user = User::factory()->create(['role' => 'operador']);
        $token = $user->createToken('auth')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.role', 'operador')
            ->assertJsonMissingPath('user.password');
    }

    public function test_logout_revokes_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('auth')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertStatus(401);
    }
}
