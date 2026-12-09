<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MovementCreationTest extends TestCase
{
    use RefreshDatabase;

    private function token(string $role = 'operador'): string
    {
        return User::factory()->create(['role' => $role])->createToken('auth')->plainTextToken;
    }

    private function product(int $balance = 0, bool $active = true): Product
    {
        return Product::factory()->create([
            'stock_balance' => $balance,
            'is_active' => $active,
            'min_stock' => 1,
        ]);
    }

    public function test_entry_increments_balance_and_uses_server_metadata(): void
    {
        $user = User::factory()->create(['role' => 'operador']);
        $token = $user->createToken('auth')->plainTextToken;
        $product = $this->product();

        $response = $this->withToken($token)
            ->postJson('/api/movements', [
                'product_id' => $product->id,
                'type' => 'entrada',
                'quantity' => 7,
                'user_id' => 999999,
                'created_at' => '2000-01-01T00:00:00Z',
            ])
            ->assertCreated()
            ->assertJsonPath('movement.type', 'entrada')
            ->assertJsonPath('movement.quantity', 7)
            ->assertJsonPath('movement.balance_after', 7)
            ->assertJsonPath('stock_balance', 7)
            ->assertJsonPath('movement.user_id', $user->id)
            ->assertJsonPath('movement.reason', null);

        $this->assertSame(7, $product->fresh()->stock_balance);

        $movement = StockMovement::firstOrFail();
        $this->assertSame($user->id, $movement->user_id);
        $this->assertTrue($movement->created_at->isToday());
        $this->assertArrayNotHasKey('updated_at', $movement->getAttributes());
    }

    public function test_exit_decrements_balance(): void
    {
        $product = $this->product(10);

        $this->withToken($this->token())
            ->postJson('/api/movements', [
                'product_id' => $product->id,
                'type' => 'saida',
                'quantity' => 4,
                'reason' => 'Venda ao cliente',
            ])
            ->assertCreated()
            ->assertJsonPath('movement.type', 'saida')
            ->assertJsonPath('movement.balance_after', 6)
            ->assertJsonPath('stock_balance', 6);

        $this->assertSame(6, $product->fresh()->stock_balance);
    }

    public function test_exit_without_reason_is_rejected_and_nothing_is_written(): void
    {
        $product = $this->product(10);

        $this->withToken($this->token())
            ->postJson('/api/movements', [
                'product_id' => $product->id,
                'type' => 'saida',
                'quantity' => 2,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'MOTIVO_OBRIGATORIO');

        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertSame(10, $product->fresh()->stock_balance);
    }

    public function test_reason_between_3_and_500_characters_when_present(): void
    {
        $product = $this->product(10);
        $token = $this->token();

        $this->withToken($token)
            ->postJson('/api/movements', [
                'product_id' => $product->id,
                'type' => 'entrada',
                'quantity' => 1,
                'reason' => 'ab',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDACAO')
            ->assertJsonStructure(['errors' => ['reason']]);

        $this->withToken($token)
            ->postJson('/api/movements', [
                'product_id' => $product->id,
                'type' => 'entrada',
                'quantity' => 1,
                'reason' => str_repeat('a', 501),
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['reason']]);
    }

    public function test_invalid_quantities_are_rejected(): void
    {
        $product = $this->product(10);
        $token = $this->token();

        foreach ([0, -2, 1.5, 1_000_001] as $quantity) {
            $this->withToken($token)
                ->postJson('/api/movements', [
                    'product_id' => $product->id,
                    'type' => 'entrada',
                    'quantity' => $quantity,
                ])
                ->assertStatus(422)
                ->assertJsonStructure(['errors' => ['quantity']]);
        }

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_insufficient_balance_is_rejected_without_writes(): void
    {
        $product = $this->product(3);

        $this->withToken($this->token())
            ->postJson('/api/movements', [
                'product_id' => $product->id,
                'type' => 'saida',
                'quantity' => 5,
                'reason' => 'Tentativa acima do saldo',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'SALDO_INSUFICIENTE')
            ->assertJsonPath('details.stock_balance', 3)
            ->assertJsonPath('details.requested', 5);

        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertSame(3, $product->fresh()->stock_balance);
    }

    public function test_zero_balance_blocks_any_exit(): void
    {
        $product = $this->product(0);

        $this->withToken($this->token())
            ->postJson('/api/movements', [
                'product_id' => $product->id,
                'type' => 'saida',
                'quantity' => 1,
                'reason' => 'Saída com saldo zero',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'SALDO_INSUFICIENTE');
    }

    public function test_inactive_product_blocks_new_movements(): void
    {
        $product = $this->product(10, active: false);

        $this->withToken($this->token())
            ->postJson('/api/movements', [
                'product_id' => $product->id,
                'type' => 'entrada',
                'quantity' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'PRODUTO_INATIVO');

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_unknown_product_is_a_validation_error(): void
    {
        $this->withToken($this->token())
            ->postJson('/api/movements', [
                'product_id' => 987654,
                'type' => 'entrada',
                'quantity' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDACAO')
            ->assertJsonStructure(['errors' => ['product_id']]);
    }

    public function test_created_at_is_persisted_as_utc_and_uses_server_time(): void
    {
        $product = $this->product();

        $this->withToken($this->token())
            ->postJson('/api/movements', [
                'product_id' => $product->id,
                'type' => 'entrada',
                'quantity' => 1,
            ])
            ->assertCreated();

        $movement = StockMovement::firstOrFail();
        $raw = DB::selectOne('SELECT UNIX_TIMESTAMP(created_at) AS ts FROM stock_movements WHERE id = ?', [$movement->id]);

        $this->assertLessThan(5, abs((int) $raw->ts - now()->utc()->timestamp));
        $this->assertLessThan(5, abs($movement->created_at->utc()->timestamp - now()->utc()->timestamp));
    }

    public function test_admin_can_register_movements_too(): void
    {
        $product = $this->product();

        $this->withToken($this->token('admin'))
            ->postJson('/api/movements', [
                'product_id' => $product->id,
                'type' => 'entrada',
                'quantity' => 2,
            ])
            ->assertCreated();
    }
}
