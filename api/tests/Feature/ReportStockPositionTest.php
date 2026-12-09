<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportStockPositionTest extends TestCase
{
    use RefreshDatabase;

    private function token(): string
    {
        return User::factory()->create(['role' => 'operador'])->createToken('auth')->plainTextToken;
    }

    public function test_position_columns_value_and_status(): void
    {
        $category = Category::factory()->create(['name' => 'Bebidas']);
        $supplier = \App\Models\Supplier::factory()->create(['name' => 'Fornecedor X']);

        Product::factory()->create([
            'sku' => 'AGU-1', 'name' => 'Água', 'category_id' => $category->id, 'supplier_id' => $supplier->id,
            'cost_price_cents' => 250, 'sale_price_cents' => 400,
            'stock_balance' => 3, 'min_stock' => 3, 'is_active' => true,
        ]);
        Product::factory()->create([
            'sku' => 'SUCO-1', 'name' => 'Suco', 'stock_balance' => 10, 'min_stock' => 2, 'is_active' => true,
            'cost_price_cents' => 100,
        ]);

        $data = $this->withToken($this->token())
            ->getJson('/api/reports/stock-position')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 20)
            ->json('data');

        $this->assertSame('AGU-1', $data[0]['sku']);
        $this->assertSame('BAIXO', $data[0]['status']);
        $this->assertSame(750, $data[0]['stock_value_cents']);
        $this->assertSame('Fornecedor X', $data[0]['supplier']['name']);
        $this->assertSame('Bebidas', $data[0]['category']['name']);
        $this->assertSame('OK', $data[1]['status']);
    }

    public function test_inactive_products_are_hidden_by_default_and_can_be_included(): void
    {
        $token = $this->token();
        $active = Product::factory()->create(['name' => 'Ativo', 'is_active' => true]);
        $inactive = Product::factory()->create(['name' => 'Inativo', 'is_active' => false, 'stock_balance' => 0, 'min_stock' => 5]);

        $this->withToken($token)
            ->getJson('/api/reports/stock-position')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Ativo');

        $this->withToken($token)
            ->getJson('/api/reports/stock-position?include_inactive=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonFragment(['name' => 'Inativo', 'status' => 'OK']);
    }

    public function test_filters_by_name_sku_category_and_category_id(): void
    {
        $token = $this->token();
        $bebidas = Category::factory()->create(['name' => 'Bebidas']);
        $limpeza = Category::factory()->create(['name' => 'Limpeza']);

        Product::factory()->create(['name' => 'Água Mineral', 'sku' => 'AGU-9', 'category_id' => $bebidas->id]);
        Product::factory()->create(['name' => 'Sabão', 'sku' => 'SAB-9', 'category_id' => $limpeza->id]);

        $this->withToken($token)
            ->getJson('/api/reports/stock-position?q=agu')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.sku', 'AGU-9');

        $this->withToken($token)
            ->getJson('/api/reports/stock-position?q=Bebidas')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.sku', 'AGU-9');

        $this->withToken($token)
            ->getJson("/api/reports/stock-position?category_id={$limpeza->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.sku', 'SAB-9');
    }

    public function test_position_paginates_twenty_and_orders_by_name(): void
    {
        $token = $this->token();

        foreach (range(1, 21) as $i) {
            Product::factory()->create(['name' => 'Item '.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
        }

        $first = $this->withToken($token)
            ->getJson('/api/reports/stock-position')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.total', 21)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.name', 'Item 01')
            ->json('data');

        $this->assertSame('Item 20', $first[19]['name']);

        $this->withToken($token)
            ->getJson('/api/reports/stock-position?page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Item 21');
    }
}
