<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarginTest extends TestCase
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
            'sku' => 'margem-1',
            'name' => 'Produto Margem',
            'category_id' => Category::factory()->create()->id,
            'cost_price_cents' => 1000,
            'sale_price_cents' => 1500,
            'min_stock' => 1,
        ], $overrides);
    }

    public function test_below_cost_without_confirmation_is_rejected_with_values(): void
    {
        $this->withToken($this->adminToken())
            ->postJson('/api/products', $this->payload([
                'cost_price_cents' => 2000,
                'sale_price_cents' => 1500,
            ]))
            ->assertStatus(422)
            ->assertJsonPath('code', 'MARGEM_ABAIXO_DO_CUSTO')
            ->assertJsonPath('details.cost_price_cents', 2000)
            ->assertJsonPath('details.sale_price_cents', 1500);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_below_cost_with_confirmation_is_accepted_and_recorded(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->withToken($admin->createToken('auth')->plainTextToken)
            ->postJson('/api/products', $this->payload([
                'cost_price_cents' => 2000,
                'sale_price_cents' => 1500,
                'confirm_below_cost' => true,
            ]))
            ->assertCreated()
            ->assertJsonPath('product.below_cost_confirmed_by', $admin->id)
            ->assertJsonPath('product.cost_price_cents', 2000)
            ->assertJsonPath('product.sale_price_cents', 1500);

        $this->assertNotNull(Product::first()->below_cost_confirmed_at);
    }

    public function test_raising_sale_price_clears_confirmation(): void
    {
        $token = $this->adminToken();
        $product = Product::factory()->create([
            'cost_price_cents' => 2000,
            'sale_price_cents' => 1500,
            'below_cost_confirmed_by' => User::factory()->create(['role' => 'admin'])->id,
            'below_cost_confirmed_at' => now(),
        ]);

        $this->withToken($token)
            ->putJson("/api/products/{$product->id}", [
                'cost_price_cents' => 2000,
                'sale_price_cents' => 2500,
            ])
            ->assertOk()
            ->assertJsonPath('product.below_cost_confirmed_by', null)
            ->assertJsonPath('product.below_cost_confirmed_at', null);

        $this->assertNull($product->fresh()->below_cost_confirmed_by);
        $this->assertNull($product->fresh()->below_cost_confirmed_at);
    }

    public function test_updating_only_the_name_preserves_existing_confirmation(): void
    {
        $confirmingAdmin = User::factory()->create(['role' => 'admin']);
        $product = Product::factory()->create([
            'cost_price_cents' => 2000,
            'sale_price_cents' => 1500,
            'below_cost_confirmed_by' => $confirmingAdmin->id,
            'below_cost_confirmed_at' => now()->subDay(),
        ]);
        $confirmedAt = $product->below_cost_confirmed_at->toIso8601String();

        $this->withToken($this->adminToken())
            ->putJson("/api/products/{$product->id}", ['name' => 'Outro Nome'])
            ->assertOk()
            ->assertJsonPath('product.name', 'Outro Nome')
            ->assertJsonPath('product.below_cost_confirmed_by', $confirmingAdmin->id)
            ->assertJsonPath('product.below_cost_confirmed_at', $confirmedAt);
    }

    public function test_changing_prices_below_cost_again_requires_new_confirmation(): void
    {
        $product = Product::factory()->create([
            'cost_price_cents' => 2000,
            'sale_price_cents' => 1500,
            'below_cost_confirmed_by' => User::factory()->create(['role' => 'admin'])->id,
            'below_cost_confirmed_at' => now(),
        ]);

        $this->withToken($this->adminToken())
            ->putJson("/api/products/{$product->id}", [
                'cost_price_cents' => 3000,
                'sale_price_cents' => 1500,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'MARGEM_ABAIXO_DO_CUSTO');
    }

    public function test_decimals_are_rejected_for_money_fields(): void
    {
        $this->withToken($this->adminToken())
            ->postJson('/api/products', $this->payload([
                'cost_price_cents' => 10.5,
                'sale_price_cents' => 20.99,
            ]))
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDACAO')
            ->assertJsonStructure(['errors' => ['cost_price_cents', 'sale_price_cents']]);
    }

    public function test_operator_cannot_create_or_update_products(): void
    {
        $operator = User::factory()->create(['role' => 'operador']);
        $token = $operator->createToken('auth')->plainTextToken;
        $product = Product::factory()->create(['name' => 'Original']);

        $this->withToken($token)
            ->postJson('/api/products', $this->payload(['sku' => 'op-1']))
            ->assertStatus(403)
            ->assertJsonPath('code', 'SEM_PERMISSAO');

        $this->withToken($token)
            ->putJson("/api/products/{$product->id}", ['name' => 'Alterado'])
            ->assertStatus(403)
            ->assertJsonPath('code', 'SEM_PERMISSAO');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Original']);
    }
}
