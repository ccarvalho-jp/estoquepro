<?php

declare(strict_types=1);

/**
 * Um dos dois processos concorrentes do harness.
 *
 * Cada processo bootstrapa o Laravel de forma independente (conexão MySQL
 * própria), avisa que está pronto, espera a barreira de arquivo e só então
 * chama App\Actions\CreateMovement com uma saída de 7.
 *
 * Uso: movement-worker.php <workerId> <barrierDir> <productId> <userId> [quantity]
 */

require __DIR__.'/bootstrap.php';

use App\Actions\CreateMovement;
use App\Enums\MovementType;
use App\Exceptions\DomainException;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

$workerId = (int) ($argv[1] ?? 0);
$barrierDir = (string) ($argv[2] ?? '');
$productId = (int) ($argv[3] ?? 0);
$userId = (int) ($argv[4] ?? 0);
$quantity = (int) ($argv[5] ?? 7);

if ($workerId < 1 || $barrierDir === '' || $productId < 1 || $userId < 1) {
    fwrite(STDERR, "uso: movement-worker.php <workerId> <barrierDir> <productId> <userId> [qty]\n");
    exit(2);
}

$database = DB::connection()->getDatabaseName();

if ($database !== 'estoquepro_concurrency') {
    fwrite(STDERR, "worker {$workerId}: banco inesperado '{$database}' (esperado estoquepro_concurrency)\n");
    exit(1);
}

$product = Product::query()->findOrFail($productId);
$user = User::query()->findOrFail($userId);

// Barreira: avisa que este processo está pronto e espera o sinal do orquestrador.
touch($barrierDir.'/ready-'.$workerId);
$goFile = $barrierDir.'/go';
$deadline = microtime(true) + 30.0;

while (! is_file($goFile)) {
    if (microtime(true) > $deadline) {
        fwrite(STDERR, "worker {$workerId}: timeout esperando a barreira\n");
        exit(1);
    }

    usleep(1_000);
}

// O orquestrador grava o instante-alvo; os dois processos começam no mesmo tick.
$startAt = (float) trim((string) file_get_contents($goFile));

while (microtime(true) < $startAt) {
    usleep(200);
}

$startedAt = hrtime(true);

try {
    $movement = (new CreateMovement())->execute(
        $product,
        $user,
        MovementType::Saida,
        $quantity,
        'Saída concorrente do harness',
    );

    $result = [
        'worker' => $workerId,
        'status' => 'success',
        'movement_id' => $movement->id,
        'balance_after' => (int) $movement->balance_after,
    ];
} catch (DomainException $e) {
    $result = [
        'worker' => $workerId,
        'status' => 'error',
        'code' => $e->errorCode,
        'message' => $e->getMessage(),
    ];
} catch (Throwable $e) {
    $result = [
        'worker' => $workerId,
        'status' => 'unexpected',
        'class' => $e::class,
        'message' => $e->getMessage(),
    ];
}

$result['elapsed_ms'] = round((hrtime(true) - $startedAt) / 1_000_000, 3);
$result['pid'] = getmypid();

file_put_contents(
    $barrierDir.'/result-'.$workerId.'.json',
    json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL,
);

echo json_encode($result, JSON_UNESCAPED_UNICODE), PHP_EOL;

exit($result['status'] === 'unexpected' ? 1 : 0);
