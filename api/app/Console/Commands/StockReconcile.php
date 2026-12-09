<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StockReconcile extends Command
{
    protected $signature = 'stock:reconcile {--fix : Corrige o cache stock_balance divergente}';

    protected $description = 'Audita e reconcilia o cache de saldo dos produtos com as movimentações';

    public function handle(): int
    {
        $products = DB::table('products')
            ->leftJoin('stock_movements', 'products.id', '=', 'stock_movements.product_id')
            ->select('products.id', 'products.sku', 'products.name', 'products.stock_balance')
            ->selectRaw("COALESCE(SUM(CASE WHEN stock_movements.type = 'entrada' THEN stock_movements.quantity ELSE -stock_movements.quantity END), 0) AS expected_balance")
            ->groupBy('products.id', 'products.sku', 'products.name', 'products.stock_balance')
            ->havingRaw('products.stock_balance <> expected_balance')
            ->get()
            ->map(fn ($product) => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'cached' => (int) $product->stock_balance,
                'expected' => (int) $product->expected_balance,
                'diff' => (int) $product->expected_balance - (int) $product->stock_balance,
            ]);

        if ($products->isEmpty()) {
            $this->info('Nenhuma divergência encontrada.');
            return self::SUCCESS;
        }

        $this->table(['ID', 'SKU', 'Nome', 'Cache', 'Esperado', 'Diferença'], $products->all());

        if (! $this->option('fix')) {
            $this->warn($products->count().' divergência(s) encontrada(s).');
            return self::FAILURE;
        }

        $fixed = 0;

        DB::transaction(function () use ($products, &$fixed): void {
            foreach ($products as $divergence) {
                $product = DB::table('products')->where('id', $divergence['id'])->lockForUpdate()->first();
                if (! $product) {
                    continue;
                }

                // Recalcula com a linha travada: movimentações concorrentes não geram correção obsoleta.
                $expected = (int) DB::table('stock_movements')
                    ->where('product_id', $product->id)
                    ->selectRaw("COALESCE(SUM(CASE WHEN type = 'entrada' THEN quantity ELSE -quantity END), 0) AS expected")
                    ->value('expected');

                if ((int) $product->stock_balance === $expected) {
                    continue;
                }

                $oldBalance = (int) $product->stock_balance;
                DB::table('products')->where('id', $product->id)->update(['stock_balance' => $expected]);
                $fixed++;
                Log::info('Saldo de produto reconciliado.', [
                    'product_id' => $product->id,
                    'sku' => $product->sku,
                    'old' => $oldBalance,
                    'new' => $expected,
                ]);
            }
        });

        $this->info("{$fixed} produto(s) corrigido(s).");
        return self::SUCCESS;
    }
}
