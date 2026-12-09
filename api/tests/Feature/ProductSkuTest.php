<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSkuTest extends TestCase
{
    use RefreshDatabase;

    private function adminToken(): string
    {
        return User::factory()->create(['role' => 'admin'])->createToken('auth')->plainTextToken;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'sku' => 'sku-001',
            'name' => 'Produto Teste',
            'category_id' => Category::factory()->create()->id,
            'cost_price_cents' => 1000,
            'sale_price_cents' => 1500,
            'min_stock' => 2,
        ], $overrides);
    }

    public function test_sku_is_normalized_to_trimmed_uppercase(): void
    {
        $this->withToken($this->adminToken())
            ->postJson('/api/products', $this->payload(['sku' => '  abc-1  ']))
            ->assertCreated()
            ->assertJsonPath('product.sku', 'ABC-1');
    }

    public function test_duplicate_sku_returns_domain_error_and_keeps_total(): void
    {
        $token = $this->adminToken();

        $this->withToken($token)
            ->postJson('/api/products', $this->payload(['sku' => 'abc-1']))
            ->assertCreated();

        $this->withToken($token)
            ->postJson('/api/products', $this->payload(['sku' => 'ABC-1']))
            ->assertStatus(422)
            ->assertJsonPath('code', 'SKU_DUPLICADO');

        $this->assertDatabaseCount('products', 1);
    }

    public function test_duplicate_sku_against_inactive_product_is_blocked(): void
    {
        Product::factory()->create(['sku' => 'ABC-1', 'is_active' => false]);

        $this->withToken($this->adminToken())
            ->postJson('/api/products', $this->payload(['sku' => 'abc-1']))
            ->assertStatus(422)
            ->assertJsonPath('code', 'SKU_DUPLICADO');

        $this->assertDatabaseCount('products', 1);
    }

    public function test_update_keeping_own_sku_is_allowed_but_taking_another_is_blocked(): void
    {
        $token = $this->adminToken();
        $product = Product::factory()->create(['sku' => 'OWN-1']);
        $other = Product::factory()->create(['sku' => 'OTHER-1']);

        $this->withToken($token)
            ->putJson("/api/products/{$product->id}", [
                'sku' => 'own-1',
                'name' => 'Renomeado',
            ])
            ->assertOk()
            ->assertJsonPath('product.sku', 'OWN-1')
            ->assertJsonPath('product.name', 'Renomeado');

        $this->withToken($token)
            ->putJson("/api/products/{$product->id}", ['sku' => 'other-1'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'SKU_DUPLICADO');

        $this->assertDatabaseHas('products', ['id' => $other->id, 'sku' => 'OTHER-1']);
    }

    public function test_deleted_product_frees_the_sku_for_reuse(): void
    {
        $token = $this->adminToken();

        $created = $this->withToken($token)
            ->postJson('/api/products', $this->payload(['sku' => 'REC-1']))
            ->assertCreated()
            ->json('product');

        $this->withToken($token)
            ->deleteJson("/api/products/{$created['id']}")
            ->assertNoContent();

        $this->withToken($token)
            ->postJson('/api/products', $this->payload(['sku' => 'REC-1']))
            ->assertCreated()
            ->assertJsonPath('product.sku', 'REC-1');
    }

    public function test_payload_cannot_set_stock_balance_or_is_active(): void
    {
        $this->withToken($this->adminToken())
            ->postJson('/api/products', $this->payload([
                'stock_balance' => 99,
                'is_active' => false,
            ]))
            ->assertCreated()
            ->assertJsonPath('product.stock_balance', 0)
            ->assertJsonPath('product.is_active', true);
    }

    public function test_invalid_prices_and_quantities_are_rejected(): void
    {
        $token = $this->adminToken();

        $this->withToken($token)
            ->postJson('/api/products', $this->payload(['cost_price_cents' => 12.34]))
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDACAO')
            ->assertJsonStructure(['errors' => ['cost_price_cents']]);

        $this->withToken($token)
            ->postJson('/api/products', $this->payload(['sale_price_cents' => -1]))
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['sale_price_cents']]);

        $this->withToken($token)
            ->postJson('/api/products', $this->payload(['min_stock' => -3]))
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['min_stock']]);

        $this->withToken($token)
            ->postJson('/api/products', $this->payload(['category_id' => 999999]))
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['category_id']]);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_resource_exposes_category_supplier_and_computed_fields(): void
    {
        $category = Category::factory()->create(['name' => 'Bebidas']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'supplier_id' => null,
            'cost_price_cents' => 250,
            'stock_balance' => 4,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $this->withToken($this->adminToken())
            ->getJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('product.category.name', 'Bebidas')
            ->assertJsonPath('product.supplier', null)
            ->assertJsonPath('product.stock_value_cents', 1000)
            ->assertJsonPath('product.is_below_min', true);
    }
}
