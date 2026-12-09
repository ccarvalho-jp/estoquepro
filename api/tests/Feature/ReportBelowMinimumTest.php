<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportBelowMinimumTest extends TestCase
{
    use RefreshDatabase;

    private function token(): string
    {
        return User::factory()->create(['role' => 'operador'])->createToken('auth')->plainTextToken;
    }

    public function test_lists_only_active_products_at_or_below_minimum_ordered_by_deficit(): void
    {
        $category = Category::factory()->create(['name' => 'Geral']);

        Product::factory()->create(['name' => 'Zerado', 'sku' => 'ZERO-1', 'category_id' => $category->id, 'stock_balance' => 0, 'min_stock' => 4, 'is_active' => true]);
        Product::factory()->create(['name' => 'Igual', 'sku' => 'IGUAL-1', 'stock_balance' => 5, 'min_stock' => 5, 'is_active' => true]);
        Product::factory()->create(['name' => 'Critico', 'sku' => 'CRIT-1', 'stock_balance' => 1, 'min_stock' => 4, 'is_active' => true]);
        Product::factory()->create(['name' => 'Saudavel', 'sku' => 'SAUD-1', 'stock_balance' => 10, 'min_stock' => 2, 'is_active' => true]);
        Product::factory()->create(['name' => 'Inativo', 'sku' => 'INAT-1', 'stock_balance' => 0, 'min_stock' => 5, 'is_active' => false]);

        $data = $this->withToken($this->token())
            ->getJson('/api/reports/below-min')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 20)
            ->json('data');

        $this->assertSame(['Zerado', 'Critico', 'Igual'], array_column($data, 'name'));
        $this->assertSame([4, 3, 0], array_column($data, 'deficit'));
        $this->assertSame('Geral', $data[0]['category']['name']);
        $this->assertArrayHasKey('supplier', $data[0]);
        $this->assertArrayHasKey('stock_balance', $data[0]);
        $this->assertArrayHasKey('min_stock', $data[0]);
    }

    public function test_orders_by_deficit_desc_then_name_asc_on_ties(): void
    {
        Product::factory()->create(['name' => 'Bravo', 'stock_balance' => 1, 'min_stock' => 4]);
        Product::factory()->create(['name' => 'Alfa', 'stock_balance' => 1, 'min_stock' => 4]);
        Product::factory()->create(['name' => 'Maior', 'stock_balance' => 0, 'min_stock' => 9]);

        $names = $this->withToken($this->token())
            ->getJson('/api/reports/below-min')
            ->assertOk()
            ->json('data.*.name');

        $this->assertSame(['Maior', 'Alfa', 'Bravo'], $names);
    }

    public function test_paginates_twenty(): void
    {
        $token = $this->token();

        foreach (range(1, 21) as $i) {
            Product::factory()->create([
                'name' => 'Baixo '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'stock_balance' => 0,
                'min_stock' => $i,
                'is_active' => true,
            ]);
        }

        $this->withToken($token)
            ->getJson('/api/reports/below-min')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.total', 21);

        $this->withToken($token)
            ->getJson('/api/reports/below-min?page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
