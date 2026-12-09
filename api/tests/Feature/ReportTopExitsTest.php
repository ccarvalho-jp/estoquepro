<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTopExitsTest extends TestCase
{
    use RefreshDatabase;

    private function token(): string
    {
        return User::factory()->create(['role' => 'admin'])->createToken('auth')->plainTextToken;
    }

    private function movement(Product $product, string $type, int $quantity, string $createdAt, ?int $reversalOf = null): StockMovement
    {
        return StockMovement::factory()->create([
            'product_id' => $product->id,
            'user_id' => User::factory()->create()->id,
            'type' => $type,
            'quantity' => $quantity,
            'reason' => $type === 'saida' ? 'Saída de teste' : 'Entrada de teste',
            'balance_after' => 0,
            'created_at' => $createdAt,
            'reversal_of_id' => $reversalOf,
        ]);
    }

    public function test_net_exits_discount_reversals_and_filter_zero(): void
    {
        $token = $this->token();
        $productA = Product::factory()->create(['name' => 'A', 'sku' => 'A-1']);
        $productB = Product::factory()->create(['name' => 'B', 'sku' => 'B-1']);
        $productC = Product::factory()->create(['name' => 'C', 'sku' => 'C-1']);
        $productD = Product::factory()->create(['name' => 'D', 'sku' => 'D-1']);

        $exitA1 = $this->movement($productA, 'saida', 10, '2026-04-05 10:00:00');
        $this->movement($productA, 'saida', 5, '2026-04-06 10:00:00');
        $this->movement($productA, 'entrada', 3, '2026-04-07 10:00:00', $exitA1->id);
        $this->movement($productA, 'entrada', 100, '2026-04-08 10:00:00'); // entrada normal, não estorna

        $exitB = $this->movement($productB, 'saida', 4, '2026-04-05 12:00:00');
        $this->movement($productB, 'entrada', 4, '2026-04-09 12:00:00', $exitB->id);

        $this->movement($productC, 'saida', 1, '2026-03-31 23:00:00'); // fora do mês

        $this->movement($productD, 'saida', 2, '2026-04-20 09:00:00');

        $data = $this->withToken($token)
            ->getJson('/api/reports/top-exits?month=2026-04')
            ->assertOk()
            ->assertJsonPath('meta.month', '2026-04')
            ->assertJsonPath('meta.total', 2)
            ->json('data');

        $this->assertSame(['A', 'D'], array_column($data, 'product'));
        $this->assertSame(15, $data[0]['saidas_brutas']);
        $this->assertSame(3, $data[0]['estornos']);
        $this->assertSame(12, $data[0]['saidas_liquidas']);
        $this->assertSame(2, $data[0]['num_saidas']);
        $this->assertSame(2, $data[1]['saidas_liquidas']);
    }

    public function test_current_month_is_default_and_limit_applies(): void
    {
        $token = $this->token();

        foreach ([5, 4, 3] as $i => $quantity) {
            $product = Product::factory()->create(['name' => 'Prod '.$i]);
            $this->movement($product, 'saida', $quantity, now()->toDateTimeString());
        }

        $default = $this->withToken($token)
            ->getJson('/api/reports/top-exits')
            ->assertOk()
            ->assertJsonPath('meta.month', now()->format('Y-m'))
            ->json('data');

        $this->assertCount(3, $default);

        $limited = $this->withToken($token)
            ->getJson('/api/reports/top-exits?limit=2')
            ->assertOk()
            ->json('data');

        $this->assertCount(2, $limited);
        $this->assertSame(5, $limited[0]['saidas_liquidas']);
    }

    public function test_invalid_month_and_limit(): void
    {
        $token = $this->token();

        $this->withToken($token)
            ->getJson('/api/reports/top-exits?month=2026-13')
            ->assertStatus(422)
            ->assertJsonPath('code', 'DATA_INVALIDA');

        $this->withToken($token)
            ->getJson('/api/reports/top-exits?month=abc')
            ->assertStatus(422)
            ->assertJsonPath('code', 'DATA_INVALIDA');

        $this->withToken($token)
            ->getJson('/api/reports/top-exits?limit=51')
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDACAO');
    }
}
