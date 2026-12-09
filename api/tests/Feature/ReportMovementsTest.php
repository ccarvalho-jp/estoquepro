<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportMovementsTest extends TestCase
{
    use RefreshDatabase;

    private function token(string $role = 'admin'): string
    {
        return User::factory()->create(['role' => $role])->createToken('auth')->plainTextToken;
    }

    private function movement(array $overrides = []): StockMovement
    {
        return StockMovement::factory()->create(array_merge([
            'product_id' => Product::factory()->create(['name' => 'Produto Mov'])->id,
            'user_id' => User::factory()->create(['name' => 'Operador Mov'])->id,
            'type' => 'entrada',
            'quantity' => 5,
            'balance_after' => 5,
            'created_at' => '2026-03-10 12:00:00',
        ], $overrides));
    }

    public function test_period_is_inclusive_in_application_timezone(): void
    {
        $token = $this->token();

        $start = $this->movement(['created_at' => '2026-03-10 00:00:00']);
        $end = $this->movement(['created_at' => '2026-03-12 23:59:59', 'type' => 'saida', 'quantity' => 2, 'reason' => 'Fim do período']);
        $before = $this->movement(['created_at' => '2026-03-09 23:59:59']);
        $after = $this->movement(['created_at' => '2026-03-13 00:00:00']);
        $lateNight = $this->movement(['created_at' => '2026-03-11 23:30:00']);

        $ids = $this->withToken($token)
            ->getJson('/api/reports/movements?from=2026-03-10&to=2026-03-12')
            ->assertOk()
            ->json('data.*.id');

        $this->assertEqualsCanonicalizing(
            [$start->id, $end->id, $lateNight->id],
            $ids,
        );
        $this->assertNotContains($before->id, $ids);
        $this->assertNotContains($after->id, $ids);
    }

    public function test_totals_and_signed_delta(): void
    {
        $this->movement(['type' => 'entrada', 'quantity' => 5, 'created_at' => '2026-03-10 09:00:00']);
        $this->movement(['type' => 'entrada', 'quantity' => 2, 'created_at' => '2026-03-10 10:00:00']);
        $this->movement(['type' => 'saida', 'quantity' => 3, 'reason' => 'Venda', 'created_at' => '2026-03-10 11:00:00']);

        $response = $this->withToken($this->token())
            ->getJson('/api/reports/movements?from=2026-03-10&to=2026-03-10')
            ->assertOk()
            ->assertJsonPath('meta.entradas_qty', 7)
            ->assertJsonPath('meta.saidas_qty', 3)
            ->assertJsonPath('meta.entradas_count', 2)
            ->assertJsonPath('meta.saidas_count', 1)
            ->assertJsonPath('meta.saldo_liquido', 4)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 20);

        $data = collect($response->json('data'));

        $exit = $data->firstWhere('type', 'saida');
        $entry = $data->firstWhere('quantity', 5);

        $this->assertSame(-3, $exit['delta']);

        foreach ($data as $row) {
            $expected = $row['type'] === 'entrada' ? $row['quantity'] : -$row['quantity'];
            $this->assertSame($expected, $row['delta']);
        }

        $this->assertSame('entrada', $entry['type']);
        $this->assertSame(5, $entry['delta']);
        $this->assertSame('Produto Mov', $exit['product']['name']);
        $this->assertSame('Operador Mov', $exit['user']['name']);
        $this->assertSame('Venda', $exit['reason']);
        $this->assertArrayHasKey('reversal_of_id', $exit);
        $this->assertArrayHasKey('balance_after', $exit);
    }

    public function test_orders_desc_and_paginates_twenty(): void
    {
        $token = $this->token();
        $product = Product::factory()->create();
        $user = User::factory()->create();

        foreach (range(1, 21) as $i) {
            StockMovement::factory()->create([
                'product_id' => $product->id,
                'user_id' => $user->id,
                'type' => 'entrada',
                'quantity' => $i,
                'balance_after' => $i,
                'created_at' => "2026-03-10 10:00:{$i}",
            ]);
        }

        $this->withToken($token)
            ->getJson('/api/reports/movements?from=2026-03-10&to=2026-03-10')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.total', 21)
            ->assertJsonPath('data.0.quantity', 21);

        $this->withToken($token)
            ->getJson('/api/reports/movements?from=2026-03-10&to=2026-03-10&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.quantity', 1);
    }

    public function test_filters_by_product_type_and_user(): void
    {
        $token = $this->token();
        $productA = Product::factory()->create();
        $productB = Product::factory()->create();
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $this->movement(['product_id' => $productA->id, 'user_id' => $userA->id, 'type' => 'entrada']);
        $this->movement(['product_id' => $productA->id, 'user_id' => $userB->id, 'type' => 'saida', 'quantity' => 1, 'reason' => 'Filtro']);
        $this->movement(['product_id' => $productB->id, 'user_id' => $userA->id, 'type' => 'entrada']);

        $this->withToken($token)
            ->getJson("/api/reports/movements?from=2026-03-10&to=2026-03-10&product_id={$productA->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->withToken($token)
            ->getJson("/api/reports/movements?from=2026-03-10&to=2026-03-10&product_id={$productA->id}&type=saida")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.type', 'saida');

        $this->withToken($token)
            ->getJson("/api/reports/movements?from=2026-03-10&to=2026-03-10&user_id={$userB->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    public function test_requires_dates_and_rejects_inverted_range(): void
    {
        $token = $this->token();

        $this->withToken($token)
            ->getJson('/api/reports/movements')
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDACAO')
            ->assertJsonStructure(['errors' => ['from', 'to']]);

        $this->withToken($token)
            ->getJson('/api/reports/movements?from=2026-03-12&to=2026-03-10')
            ->assertStatus(422)
            ->assertJsonPath('code', 'DATA_INVALIDA');

        $this->withToken($token)
            ->getJson('/api/reports/movements?from=2026-03-10&to=2026-03-10&type=exotico')
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDACAO');
    }
}
