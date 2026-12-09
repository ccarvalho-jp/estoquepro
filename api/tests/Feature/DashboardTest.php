<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function token(string $role = 'operador'): string
    {
        return User::factory()->create(['role' => $role])->createToken('auth')->plainTextToken;
    }

    public function test_requires_authentication_and_accepts_both_roles(): void
    {
        $this->getJson('/api/dashboard')
            ->assertStatus(401)
            ->assertJsonPath('code', 'NAO_AUTENTICADO');

        $this->withToken($this->token('admin'))
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonStructure(['totals', 'below_min', 'recent_movements']);

        $this->app['auth']->forgetGuards();

        $this->withToken($this->token('operador'))
            ->getJson('/api/dashboard')
            ->assertOk();
    }

    public function test_below_min_list_uses_active_le_minimum_and_is_ordered_by_deficit(): void
    {
        $category = \App\Models\Category::factory()->create(['name' => 'Geral']);

        $atMinimum = Product::factory()->create([
            'name' => 'Cinco', 'category_id' => $category->id,
            'stock_balance' => 5, 'min_stock' => 5, 'is_active' => true,
        ]);
        $biggestDeficit = Product::factory()->create([
            'name' => 'Baixo', 'category_id' => $category->id,
            'stock_balance' => 1, 'min_stock' => 4, 'is_active' => true,
        ]);
        $healthy = Product::factory()->create([
            'name' => 'Saudável', 'stock_balance' => 7, 'min_stock' => 2, 'is_active' => true,
        ]);
        $inactive = Product::factory()->create([
            'name' => 'Inativo', 'stock_balance' => 0, 'min_stock' => 5, 'is_active' => false,
        ]);
        $zeroZero = Product::factory()->create([
            'name' => 'Zero', 'category_id' => $category->id,
            'stock_balance' => 0, 'min_stock' => 0, 'is_active' => true,
        ]);

        $response = $this->withToken($this->token())
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('totals.below_min_count', 3);

        $belowMin = collect($response->json('below_min'));

        $this->assertSame(
            [$biggestDeficit->id, $atMinimum->id, $zeroZero->id],
            $belowMin->pluck('product.id')->all(),
        );

        $this->assertSame([3, 0, 0], $belowMin->pluck('deficit')->all());

        $this->assertNotContains($healthy->id, $belowMin->pluck('product.id')->all());
        $this->assertNotContains($inactive->id, $belowMin->pluck('product.id')->all());

        $this->assertSame('Geral', $belowMin->first()['product']['category']['name']);
    }

    public function test_totals_aggregate_only_active_products(): void
    {
        Product::factory()->create(['cost_price_cents' => 100, 'stock_balance' => 5, 'min_stock' => 5, 'is_active' => true]);
        Product::factory()->create(['cost_price_cents' => 250, 'stock_balance' => 1, 'min_stock' => 4, 'is_active' => true]);
        Product::factory()->create(['cost_price_cents' => 1000, 'stock_balance' => 2, 'min_stock' => 0, 'is_active' => true]);
        Product::factory()->create(['cost_price_cents' => 999, 'stock_balance' => 0, 'min_stock' => 5, 'is_active' => false]);

        $this->withToken($this->token())
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('totals.active_products', 3)
            ->assertJsonPath('totals.stock_value_cents', 500 + 250 + 2000)
            ->assertJsonPath('totals.below_min_count', 2);
    }

    public function test_movements_today_respect_application_timezone(): void
    {
        $product = Product::factory()->create(['stock_balance' => 0, 'min_stock' => 0]);
        $user = User::factory()->create();

        StockMovement::factory()->create([
            'product_id' => $product->id, 'user_id' => $user->id,
            'type' => 'entrada', 'quantity' => 5, 'balance_after' => 5,
            'created_at' => now(),
        ]);
        StockMovement::factory()->create([
            'product_id' => $product->id, 'user_id' => $user->id,
            'type' => 'saida', 'quantity' => 2, 'balance_after' => 3,
            'reason' => 'Saída de hoje', 'created_at' => now(),
        ]);
        StockMovement::factory()->create([
            'product_id' => $product->id, 'user_id' => $user->id,
            'type' => 'entrada', 'quantity' => 9, 'balance_after' => 12,
            'created_at' => now()->subDay(),
        ]);

        $this->withToken($this->token())
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('totals.movements_today.entradas_qty', 5)
            ->assertJsonPath('totals.movements_today.saidas_qty', 2)
            ->assertJsonPath('totals.movements_today.entradas_count', 1)
            ->assertJsonPath('totals.movements_today.saidas_count', 1)
            ->assertJsonPath('totals.movements_today.total_count', 2);
    }

    public function test_movements_today_includes_early_morning_in_app_timezone(): void
    {
        $product = Product::factory()->create(['stock_balance' => 0, 'min_stock' => 0]);
        $user = User::factory()->create();
        $early = now()->startOfDay()->addMinutes(30);

        StockMovement::factory()->create([
            'product_id' => $product->id, 'user_id' => $user->id,
            'type' => 'entrada', 'quantity' => 4, 'balance_after' => 4,
            'created_at' => $early,
        ]);

        $this->withToken($this->token())
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('totals.movements_today.total_count', 1)
            ->assertJsonPath('totals.movements_today.entradas_qty', 4);
    }

    public function test_recent_movements_returns_latest_ten_with_relations(): void
    {
        $product = Product::factory()->create(['sku' => 'REC-10', 'name' => 'Recente']);
        $user = User::factory()->create(['name' => 'Operador Recente']);

        foreach (range(0, 11) as $i) {
            StockMovement::factory()->create([
                'product_id' => $product->id,
                'user_id' => $user->id,
                'type' => 'entrada',
                'quantity' => $i + 1,
                'balance_after' => $i + 1,
                'created_at' => now()->subMinutes($i),
            ]);
        }

        $recent = $this->withToken($this->token())
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonCount(10, 'recent_movements')
            ->json('recent_movements');

        $this->assertSame(1, $recent[0]['quantity']);
        $this->assertSame('REC-10', $recent[0]['product']['sku']);
        $this->assertSame('Operador Recente', $recent[0]['user']['name']);
        $this->assertSame(10, $recent[9]['quantity']);
        $this->assertNotNull($recent[0]['created_at']);
        $this->assertArrayHasKey('balance_after', $recent[0]);
    }

    public function test_dashboard_query_count_stays_constant_with_many_rows(): void
    {
        $product = Product::factory()->create(['stock_balance' => 0, 'min_stock' => 1]);
        $user = User::factory()->create();

        Product::factory()->count(5)->create(['stock_balance' => 0, 'min_stock' => 2]);
        StockMovement::factory()->count(10)->create([
            'product_id' => $product->id, 'user_id' => $user->id,
            'type' => 'entrada', 'quantity' => 1, 'balance_after' => 1,
        ]);

        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        $this->withToken($this->token())
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonCount(10, 'recent_movements');

        $this->assertLessThanOrEqual(12, $queries, "Dashboard executou {$queries} queries");
    }
}
