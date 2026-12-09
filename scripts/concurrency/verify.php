<?php

declare(strict_types=1);

/**
 * Confere o resultado do harness: 1 sucesso, 1 SALDO_INSUFICIENTE, 1 saída e
 * saldo final 3 (nunca negativo).
 *
 * Uso: verify.php <barrierDir> <productId>
 * Sai com 0 se todos os checks passarem; 1 caso contrário.
 */

require __DIR__.'/bootstrap.php';

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

$barrierDir = (string) ($argv[1] ?? '');
$productId = (int) ($argv[2] ?? 0);

$database = DB::connection()->getDatabaseName();

if ($database !== 'estoquepro_concurrency') {
    fwrite(STDERR, "verify: banco inesperado '{$database}' (esperado estoquepro_concurrency)\n");
    exit(1);
}

if ($barrierDir === '' || $productId < 1) {
    fwrite(STDERR, "uso: verify.php <barrierDir> <productId>\n");
    exit(2);
}

$results = [];

for ($worker = 1; $worker <= 2; $worker++) {
    $path = $barrierDir.'/result-'.$worker.'.json';

    if (! is_file($path)) {
        fwrite(STDERR, "verify: resultado ausente: {$path}\n");
        exit(1);
    }

    $results[] = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
}

$successes = array_values(array_filter(
    $results,
    static fn (array $result): bool => ($result['status'] ?? null) === 'success',
));

$insufficient = array_values(array_filter(
    $results,
    static fn (array $result): bool => ($result['status'] ?? null) === 'error'
        && ($result['code'] ?? null) === 'SALDO_INSUFICIENTE',
));

$unexpected = array_values(array_filter(
    $results,
    static fn (array $result): bool => ! in_array($result['status'] ?? null, ['success', 'error'], true)
        || (($result['status'] ?? null) === 'error' && ($result['code'] ?? null) !== 'SALDO_INSUFICIENTE'),
));

$product = Product::query()->findOrFail($productId);
$saidas = StockMovement::query()
    ->where('product_id', $productId)
    ->where('type', 'saida')
    ->get();

$checks = [
    'dois_resultados' => count($results) === 2,
    'um_sucesso' => count($successes) === 1,
    'um_saldo_insuficiente' => count($insufficient) === 1,
    'sem_status_inesperado' => $unexpected === [],
    'uma_saida_registrada' => $saidas->count() === 1,
    'saldo_final_3' => (int) $product->stock_balance === 3,
    'balance_after_3' => $saidas->count() === 1 && (int) $saidas->first()->balance_after === 3,
    'saldo_nao_negativo' => (int) $product->stock_balance >= 0,
];

$ok = ! in_array(false, $checks, true);

echo json_encode([
    'ok' => $ok,
    'checks' => $checks,
    'results' => $results,
    'stock_movements_saida' => $saidas->count(),
    'final_stock_balance' => (int) $product->stock_balance,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;

exit($ok ? 0 : 1);
