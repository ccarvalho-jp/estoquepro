<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportCsvTest extends TestCase
{
    use RefreshDatabase;

    private function token(): string
    {
        return User::factory()->create(['role' => 'admin'])->createToken('auth')->plainTextToken;
    }

    private function csv(string $url, string $token): string
    {
        return $this->withToken($token)
            ->get($url)
            ->assertOk()
            ->streamedContent();
    }

    /**
     * @return list<string>
     */
    private function lines(string $content): array
    {
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $body = substr($content, 3);

        return explode("\r\n", rtrim($body, "\r\n"));
    }

    public function test_stock_position_csv_has_bom_semicolon_crlf_money_and_all_rows(): void
    {
        $token = $this->token();

        foreach (range(1, 21) as $i) {
            Product::factory()->create([
                'name' => 'Produto '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'cost_price_cents' => 1234,
                'sale_price_cents' => 2000,
                'stock_balance' => 2,
                'min_stock' => 5,
                'is_active' => true,
            ]);
        }

        $response = $this->withToken($token)->get('/api/reports/stock-position?format=csv')->assertOk();

        $this->assertSame('text/csv; charset=UTF-8', $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment; filename="posicao-estoque-', $response->headers->get('content-disposition'));

        $content = $response->streamedContent();
        $lines = $this->lines($content);

        $this->assertCount(22, $lines); // cabeçalho + 21 produtos (CSV não pagina)
        $this->assertSame('SKU;Nome;Categoria;Fornecedor;Custo;Venda;Mínimo;Saldo;Valor em estoque;Status;Atualizado em', $lines[0]);
        $this->assertStringContainsString('12,34', $lines[1]);
        $this->assertStringContainsString('BAIXO', $lines[1]);
        $this->assertSame(21, substr_count($content, "\r\n") - 1);

        $jsonPage = $this->withToken($token)
            ->getJson('/api/reports/stock-position')
            ->assertOk()
            ->assertJsonCount(20, 'data');

        $this->assertNotNull($jsonPage);
    }

    public function test_movements_csv_formats_dates_money_delta_and_sanitizes_text(): void
    {
        $token = $this->token();
        $user = User::factory()->create(['name' => 'Operador CSV']);
        $product = Product::factory()->create(['name' => '=PRODUTO', 'sku' => 'INJ-1']);

        StockMovement::factory()->create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => 'saida',
            'quantity' => 5,
            'reason' => '=cmd;x',
            'balance_after' => 3,
            'created_at' => '2026-12-09 10:30:00',
        ]);

        $content = $this->csv('/api/reports/movements?from=2026-12-09&to=2026-12-09&format=csv', $token);
        $lines = $this->lines($content);

        $this->assertSame('Data/Hora;Produto;SKU;Tipo;Quantidade;Delta;Usuário;Motivo;Estorno de;Saldo após', $lines[0]);

        $row = $lines[1];
        $this->assertStringContainsString('09/12/2026 10:30', $row);
        $this->assertStringContainsString("'=PRODUTO", $row);
        $this->assertStringContainsString("\"'=cmd;x\"", $row);
        $this->assertStringContainsString(';-5;', $row);
        $this->assertStringNotContainsString(';-5"', $row);
        $this->assertStringContainsString('Saída', $row);
        $this->assertStringContainsString('Operador CSV', $row);
    }

    public function test_below_minimum_csv_exports_all_rows(): void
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

        $response = $this->withToken($token)->get('/api/reports/below-min?format=csv')->assertOk();
        $content = $response->streamedContent();
        $lines = $this->lines($content);

        $this->assertStringContainsString('abaixo-do-minimo-', $response->headers->get('content-disposition'));
        $this->assertCount(22, $lines);
        $this->assertSame('SKU;Nome;Categoria;Fornecedor;Saldo;Mínimo;Déficit', $lines[0]);
        $this->assertSame(21, substr_count($content, "\r\n") - 1);
    }

    public function test_top_exits_csv_ignores_limit(): void
    {
        $token = $this->token();

        foreach ([9, 4] as $i => $quantity) {
            $product = Product::factory()->create(['name' => 'Top '.$i]);
            StockMovement::factory()->create([
                'product_id' => $product->id,
                'user_id' => User::factory()->create()->id,
                'type' => 'saida',
                'quantity' => $quantity,
                'reason' => 'Venda',
                'balance_after' => 0,
                'created_at' => now()->toDateTimeString(),
            ]);
        }

        $response = $this->withToken($token)
            ->get('/api/reports/top-exits?limit=1&format=csv')
            ->assertOk();

        $lines = $this->lines($response->streamedContent());

        $this->assertStringContainsString('mais-saidas-', $response->headers->get('content-disposition'));
        $this->assertCount(3, $lines); // cabeçalho + 2 produtos (limit ignorado)
        $this->assertSame('Produto;SKU;Saídas brutas;Estornos;Saídas líquidas;Nº de saídas', $lines[0]);
        $this->assertStringContainsString('Top 0', $lines[1]);
        $this->assertStringContainsString(';9;0;9;1', $lines[1]);
    }
}
