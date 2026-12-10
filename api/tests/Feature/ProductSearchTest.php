<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use RefreshDatabase;

    private function operatorToken(): string
    {
        return User::factory()->create(['role' => 'operador'])->createToken('auth')->plainTextToken;
    }

    public function test_finds_by_name_sku_and_category_case_insensitively_with_trim(): void
    {
        $token = $this->operatorToken();
        $limpeza = Category::factory()->create(['name' => 'Limpeza']);

        $sabao = Product::factory()->create([
            'name' => 'Sabão em Pó',
            'sku' => 'LIM-001',
            'category_id' => $limpeza->id,
        ]);
        $arroz = Product::factory()->create(['name' => 'Arroz Integral', 'sku' => 'ALI-001', 'category_id' => Category::factory()]);

        $this->withToken($token)
            ->getJson('/api/products?q=arroz')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $arroz->id);

        $this->withToken($token)
            ->getJson('/api/products?q=lim-001')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $sabao->id);

        $this->withToken($token)
            ->getJson('/api/products?q=limp')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $sabao->id);

        $this->withToken($token)
            ->getJson('/api/products?q=%20%20ARROZ%20%20')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $arroz->id);
    }

    public function test_pagination_is_fixed_at_20_and_ignores_client_per_page(): void
    {
        $token = $this->operatorToken();

        foreach (range(1, 21) as $i) {
            Product::factory()->create(['name' => 'Item '.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
        }

        $this->withToken($token)
            ->getJson('/api/products?page=1&per_page=5')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 21)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.current_page', 1);

        $this->withToken($token)
            ->getJson('/api/products?page=2&per_page=100')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_results_are_ordered_by_name_and_empty_search_is_ok(): void
    {
        $token = $this->operatorToken();

        Product::factory()->create(['name' => 'Cadeira']);
        Product::factory()->create(['name' => 'Alicate']);
        Product::factory()->create(['name' => 'Bacia']);

        $this->withToken($token)
            ->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Alicate')
            ->assertJsonPath('data.1.name', 'Bacia')
            ->assertJsonPath('data.2.name', 'Cadeira');

        $this->withToken($token)
            ->getJson('/api/products?q=inexistente-xyz')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_filters_by_category_id(): void
    {
        $token = $this->operatorToken();
        $bebidas = Category::factory()->create(['name' => 'Bebidas']);
        $outros = Category::factory()->create(['name' => 'Outros']);

        Product::factory()->create(['name' => 'Água', 'category_id' => $bebidas->id]);
        Product::factory()->create(['name' => 'Papel', 'category_id' => $outros->id]);

        $this->withToken($token)
            ->getJson("/api/products?category_id={$bebidas->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Água');
    }

    public function test_like_wildcards_are_treated_literally(): void
{
    $token = $this->operatorToken();
    Product::factory()->create(['name' => 'Desconto 10%', 'sku' => 'PCT-1']);
    Product::factory()->create(['name' => 'Normal', 'sku' => 'NOR-1']);

    $this->withToken($token)
        ->getJson('/api/products?q=%25')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.name', 'Desconto 10%');

    $this->withToken($token)
        ->getJson('/api/products?q=_')
        ->assertOk()
        ->assertJsonPath('meta.total', 0);
}

public function test_page_beyond_last_returns_empty_data_with_coherent_meta(): void
    {
        Product::factory()->count(3)->create();

        $this->withToken($this->operatorToken())
            ->getJson('/api/products?page=99')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.current_page', 99);
    }
}
