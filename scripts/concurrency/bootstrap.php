<?php

declare(strict_types=1);

/**
 * Bootstrap mínimo do Laravel para os scripts do harness de concorrência.
 *
 * Uso: $app = require __DIR__.'/bootstrap.php';
 * O banco alvo é definido pela variável de ambiente DB_DATABASE do processo.
 */

$root = dirname(__DIR__, 2);

require $root.'/api/vendor/autoload.php';

/** @var \Illuminate\Foundation\Application $app */
$app = require $root.'/api/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

return $app;
