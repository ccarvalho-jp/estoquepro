<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovementReversalTest extends TestCase
{
    use RefreshDatabase;

    private function token(string $role = 'operador'): string
    {
        return User::factory()->create(['role' => $role])->createToken('auth')->plainTextToken;
    }

    private function product(int $balance = 0, bool $active = true): Product
    {
        return Product::factory()->create(['stock_balance' => $balance, 'is_active' => $active, 'min_stock' => 1]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function createMovement(string $token, array $payload): array
    {
        return $this->withToken($token)
            ->postJson('/api/movements', $payload)
            ->assertCreated()
            ->json();
    }

    public function test_reversal_of_exit_creates_opposite_entry_and_keeps_original_intact(): void
    {
        $token = $this->token();
        $product = $this->product(10);

        $exit = $this->createMovement($token, [
            'product_id' => $product->id,
            'type' => 'saida',
            'quantity' => 4,
            'reason' => 'Venda registrada por engano',
        ])['movement'];

        $response = $this->withToken($token)
            ->postJson("/api/movements/{$exit['id']}/reversal", [
                'reason' => 'Estorno da venda incorreta',
            ])
            ->assertCreated()
            ->assertJsonPath('movement.type', 'entrada')
            ->assertJsonPath('movement.quantity', 4)
            ->assertJsonPath('movement.reversal_of_id', $exit['id'])
            ->assertJsonPath('movement.reversal_of.id', $exit['id'])
            ->assertJsonPath('movement.balance_after', 10)
            ->assertJsonPath('stock_balance', 10);

        $reversal = $response->json('movement');

        $original = StockMovement::findOrFail($exit['id']);
        $this->assertNull($original->reversal_of_id);
        $this->assertSame(4, $original->quantity);
        $this->assertSame(6, $original->balance_after);
        $this->assertSame('saida', $original->type->value);
        $this->assertSame($reversal['id'], $original->reversal->id);

        $this->assertSame(10, $product->fresh()->stock_balance);
    }

    public function test_reversal_user_comes_from_token(): void
    {
        $creator = User::factory()->create(['role' => 'admin']);
        $creatorToken = $creator->createToken('auth')->plainTextToken;
        $product = $this->product(0);

        $entry = $this->createMovement($creatorToken, [
            'product_id' => $product->id,
            'type' => 'entrada',
            'quantity' => 5,
        ])['movement'];

        $operator = User::factory()->create(['role' => 'operador']);
        $operatorToken = $operator->createToken('auth')->plainTextToken;

        $this->app['auth']->forgetGuards();

        $this->withToken($operatorToken)
            ->postJson("/api/movements/{$entry['id']}/reversal", ['reason' => 'Correção de lançamento'])
            ->assertCreated()
            ->assertJsonPath('movement.user_id', $operator->id)
            ->assertJsonPath('movement.type', 'saida')
            ->assertJsonPath('movement.balance_after', 0);
    }

    public function test_same_movement_cannot_be_reversed_twice(): void
    {
        $token = $this->token();
        $product = $this->product(0);

        $entry = $this->createMovement($token, [
            'product_id' => $product->id,
            'type' => 'entrada',
            'quantity' => 5,
        ])['movement'];

        $this->withToken($token)
            ->postJson("/api/movements/{$entry['id']}/reversal", ['reason' => 'Primeiro estorno'])
            ->assertCreated();

        $this->withToken($token)
            ->postJson("/api/movements/{$entry['id']}/reversal", ['reason' => 'Segundo estorno'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'MOVIMENTO_JA_ESTORNADO');

        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_reversal_of_a_reversal_is_blocked(): void
    {
        $token = $this->token();
        $product = $this->product(0);

        $entry = $this->createMovement($token, [
            'product_id' => $product->id,
            'type' => 'entrada',
            'quantity' => 5,
        ])['movement'];

        $reversal = $this->withToken($token)
            ->postJson("/api/movements/{$entry['id']}/reversal", ['reason' => 'Estorno original'])
            ->assertCreated()
            ->json('movement');

        $this->withToken($token)
            ->postJson("/api/movements/{$reversal['id']}/reversal", ['reason' => 'Estorno do estorno'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'ESTORNO_DE_ESTORNO');

        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_reversal_requires_reason(): void
    {
        $token = $this->token();
        $entry = $this->createMovement($token, [
            'product_id' => $this->product(0)->id,
            'type' => 'entrada',
            'quantity' => 2,
        ])['movement'];

        $this->withToken($token)
            ->postJson("/api/movements/{$entry['id']}/reversal", [])
            ->assertStatus(422)
            ->assertJsonPath('code', 'MOTIVO_OBRIGATORIO');

        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_reversing_entry_respects_available_balance(): void
    {
        $token = $this->token();
        $product = $this->product(0);

        $entry = $this->createMovement($token, [
            'product_id' => $product->id,
            'type' => 'entrada',
            'quantity' => 10,
        ])['movement'];

        $this->createMovement($token, [
            'product_id' => $product->id,
            'type' => 'saida',
            'quantity' => 9,
            'reason' => 'Saída que consome o saldo',
        ]);

        $this->withToken($token)
            ->postJson("/api/movements/{$entry['id']}/reversal", ['reason' => 'Estorno impossível'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'SALDO_INSUFICIENTE')
            ->assertJsonPath('details.stock_balance', 1)
            ->assertJsonPath('details.requested', 10);

        $this->assertSame(1, $product->fresh()->stock_balance);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertNull(StockMovement::findOrFail($entry['id'])->reversal_of_id);
    }

    public function test_reversal_is_allowed_for_inactive_product(): void
    {
        $token = $this->token();
        $product = $this->product(0);

        $entry = $this->createMovement($token, [
            'product_id' => $product->id,
            'type' => 'entrada',
            'quantity' => 5,
        ])['movement'];

        $product->update(['is_active' => false]);

        $this->withToken($token)
            ->postJson("/api/movements/{$entry['id']}/reversal", ['reason' => 'Correção após inativação'])
            ->assertCreated()
            ->assertJsonPath('movement.type', 'saida')
            ->assertJsonPath('movement.balance_after', 0);

        $this->assertSame(0, $product->fresh()->stock_balance);
    }
}
