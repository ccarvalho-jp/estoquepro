<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function adminToken(): string
    {
        return User::factory()->create(['role' => 'admin'])->createToken('auth')->plainTextToken;
    }

    public function test_admin_creates_admin_and_operator(): void
    {
        $token = $this->adminToken();

        $this->withToken($token)
            ->postJson('/api/users', [
                'name' => 'Maria Admin',
                'email' => 'maria@estoquepro.local',
                'password' => 'senha12345',
                'role' => 'admin',
            ])
            ->assertCreated()
            ->assertJsonPath('user.email', 'maria@estoquepro.local')
            ->assertJsonPath('user.role', 'admin')
            ->assertJsonMissingPath('user.password');

        $this->withToken($token)
            ->postJson('/api/users', [
                'name' => 'João Operador',
                'email' => 'joao@estoquepro.local',
                'password' => 'senha12345',
                'role' => 'operador',
            ])
            ->assertCreated()
            ->assertJsonPath('user.role', 'operador');

        $this->assertDatabaseHas('users', ['email' => 'maria@estoquepro.local', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'joao@estoquepro.local', 'role' => 'operador']);
        $this->assertTrue(Hash::check('senha12345', User::where('email', 'maria@estoquepro.local')->first()->password));
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'existente@estoquepro.local']);

        $this->withToken($this->adminToken())
            ->postJson('/api/users', [
                'name' => 'Duplicado',
                'email' => 'existente@estoquepro.local',
                'password' => 'senha12345',
                'role' => 'operador',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDACAO')
            ->assertJsonStructure(['message', 'code', 'errors' => ['email']]);

        $this->assertDatabaseCount('users', 2);
    }

    public function test_password_must_have_at_least_8_characters(): void
    {
        $this->withToken($this->adminToken())
            ->postJson('/api/users', [
                'name' => 'Curto',
                'email' => 'curto@estoquepro.local',
                'password' => '1234567',
                'role' => 'operador',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDACAO')
            ->assertJsonStructure(['errors' => ['password']]);
    }

    public function test_role_must_be_admin_or_operator(): void
    {
        $this->withToken($this->adminToken())
            ->postJson('/api/users', [
                'name' => 'Papel Inválido',
                'email' => 'papel@estoquepro.local',
                'password' => 'senha12345',
                'role' => 'superadmin',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['role']]);
    }

    public function test_index_paginates_20_users(): void
    {
        User::factory()->count(21)->create();

        $token = $this->adminToken();

        $this->withToken($token)
            ->getJson('/api/users?page=1')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 22);

        $this->withToken($token)
            ->getJson('/api/users?page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_show_returns_user_without_password(): void
    {
        $target = User::factory()->create(['role' => 'operador']);

        $this->withToken($this->adminToken())
            ->getJson("/api/users/{$target->id}")
            ->assertOk()
            ->assertJsonPath('user.id', $target->id)
            ->assertJsonMissingPath('user.password');
    }

    public function test_update_changes_role_and_keeps_password_when_omitted(): void
    {
        $target = User::factory()->create([
            'role' => 'operador',
            'password' => 'senha12345',
        ]);
        $originalHash = $target->password;

        $this->withToken($this->adminToken())
            ->putJson("/api/users/{$target->id}", [
                'name' => 'Novo Nome',
                'email' => 'novo-email@estoquepro.local',
                'role' => 'admin',
            ])
            ->assertOk()
            ->assertJsonPath('user.name', 'Novo Nome')
            ->assertJsonPath('user.email', 'novo-email@estoquepro.local')
            ->assertJsonPath('user.role', 'admin');

        $fresh = $target->fresh();
        $this->assertSame('admin', $fresh->role);
        $this->assertSame($originalHash, $fresh->password);
    }

    public function test_update_changes_password_when_provided(): void
    {
        $target = User::factory()->create(['password' => 'senha12345']);

        $this->withToken($this->adminToken())
            ->putJson("/api/users/{$target->id}", [
                'name' => $target->name,
                'email' => $target->email,
                'role' => $target->role,
                'password' => 'novaSenha123',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('novaSenha123', $target->fresh()->password));
    }

    public function test_update_ignores_own_email_on_unique_rule(): void
    {
        $target = User::factory()->create(['email' => 'mesmo@estoquepro.local']);

        $this->withToken($this->adminToken())
            ->putJson("/api/users/{$target->id}", [
                'name' => 'Mantém Email',
                'email' => 'mesmo@estoquepro.local',
                'role' => 'operador',
            ])
            ->assertOk()
            ->assertJsonPath('user.email', 'mesmo@estoquepro.local');
    }

    public function test_there_is_no_user_deletion_endpoint(): void
    {
        $target = User::factory()->create();

        $this->withToken($this->adminToken())
            ->deleteJson("/api/users/{$target->id}")
            ->assertStatus(405);

        $this->assertDatabaseHas('users', ['id' => $target->id]);
    }
}
