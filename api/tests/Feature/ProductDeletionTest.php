<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function adminToken(): string
    {
        return User::factory()->create(['role' => 'admin'])->createToken('auth')->plainTextToken;
    }

    public function test_product_without_movements_is_physically_deleted(): void
    {
        $product = Product::factory()->create();

        $this->withToken($this->adminToken())
            ->deleteJson("/api/products/{$product->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_product_with_movements_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();
        StockMovement::factory()->create([
            'product_id' => $product->id,
            'user_id' => User::factory()->create()->id,
            'type' => 'entrada',
            'quantity' => 3,
            'balance_after' => 3,
        ]);

        $this->withToken($this->adminToken())
            ->deleteJson("/api/products/{$product->id}")
            ->assertStatus(422)
            ->assertJsonPath('code', 'PRODUTO_COM_MOVIMENTACOES');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_admin_can_inactivate_and_reactivate_product_preserving_history(): void
    {
        $token = $this->adminToken();
        $product = Product::factory()->create(['is_active' => true]);
        StockMovement::factory()->create([
            'product_id' => $product->id,
            'user_id' => User::factory()->create()->id,
            'type' => 'entrada',
            'quantity' => 2,
            'balance_after' => 2,
        ]);

        $this->withToken($token)
            ->patchJson("/api/products/{$product->id}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('product.is_active', false);

        $this->assertFalse($product->fresh()->is_active);
        $this->assertDatabaseCount('stock_movements', 1);

        $this->withToken($token)
            ->patchJson("/api/products/{$product->id}/status", ['is_active' => true])
            ->assertOk()
            ->assertJsonPath('product.is_active', true);
    }

    public function test_status_requires_boolean_value(): void
    {
        $product = Product::factory()->create();

        $this->withToken($this->adminToken())
            ->patchJson("/api/products/{$product->id}/status", ['is_active' => 'talvez'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDACAO')
            ->assertJsonStructure(['errors' => ['is_active']]);
    }

    public function test_inactive_products_are_hidden_by_default_and_visible_on_request(): void
    {
        $token = $this->adminToken();
        $active = Product::factory()->create(['name' => 'Ativo', 'is_active' => true]);
        $inactive = Product::factory()->create(['name' => 'Inativo', 'is_active' => false]);

        $this->withToken($token)
            ->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $active->id);

        $this->withToken($token)
            ->getJson('/api/products?include_inactive=true')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonFragment(['id' => $inactive->id, 'name' => 'Inativo']);
    }

    public function test_operator_cannot_delete_inactivate_or_reactivate(): void
    {
        $operatorToken = User::factory()->create(['role' => 'operador'])->createToken('auth')->plainTextToken;
        $product = Product::factory()->create();

        $this->withToken($operatorToken)
            ->deleteJson("/api/products/{$product->id}")
            ->assertStatus(403)
            ->assertJsonPath('code', 'SEM_PERMISSAO');

        $this->withToken($operatorToken)
            ->patchJson("/api/products/{$product->id}/status", ['is_active' => false])
            ->assertStatus(403)
            ->assertJsonPath('code', 'SEM_PERMISSAO');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => true]);
    }

    public function test_operator_can_read_products(): void
    {
        $operatorToken = User::factory()->create(['role' => 'operador'])->createToken('auth')->plainTextToken;
        $product = Product::factory()->create();

        $this->withToken($operatorToken)
            ->getJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('product.id', $product->id);
    }
}
