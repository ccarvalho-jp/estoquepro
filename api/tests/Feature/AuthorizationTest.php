<?php

namespace Tests\Feature;

use App\Exceptions\DomainException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(string $role): string
    {
        return User::factory()->create(['role' => $role])->createToken('auth')->plainTextToken;
    }

    public function test_users_endpoints_require_authentication(): void
    {
        $this->getJson('/api/users')
            ->assertStatus(401)
            ->assertJson([
                'message' => 'Não autenticado.',
                'code' => 'NAO_AUTENTICADO',
            ]);
    }

    public function test_operator_cannot_list_users(): void
    {
        $this->withToken($this->tokenFor('operador'))
            ->getJson('/api/users')
            ->assertStatus(403)
            ->assertJsonPath('code', 'SEM_PERMISSAO');
    }

    public function test_operator_cannot_create_user(): void
    {
        $this->withToken($this->tokenFor('operador'))
            ->postJson('/api/users', [
                'name' => 'Novo',
                'email' => 'novo@estoquepro.local',
                'password' => 'senha12345',
                'role' => 'operador',
            ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'SEM_PERMISSAO');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_operator_cannot_update_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'operador']);

        $this->withToken($this->tokenFor('operador'))
            ->putJson("/api/users/{$target->id}", [
                'name' => 'Alterado',
                'email' => $target->email,
                'role' => 'admin',
            ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'SEM_PERMISSAO');

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'name' => $target->name,
            'role' => 'operador',
        ]);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_can_list_users(): void
    {
        User::factory()->count(3)->create();

        $this->withToken($this->tokenFor('admin'))
            ->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('meta.total', 4);
    }

    public function test_domain_exception_uses_error_envelope(): void
    {
        Route::middleware('api')->get('/api/__domain-error', function () {
            throw new DomainException(
                'Saldo insuficiente para a saída solicitada.',
                'SALDO_INSUFICIENTE',
                ['stock_balance' => 3, 'requested' => 5],
            );
        });

        $this->getJson('/api/__domain-error')
            ->assertStatus(422)
            ->assertJson([
                'message' => 'Saldo insuficiente para a saída solicitada.',
                'code' => 'SALDO_INSUFICIENTE',
                'details' => ['stock_balance' => 3, 'requested' => 5],
            ]);
    }
}
