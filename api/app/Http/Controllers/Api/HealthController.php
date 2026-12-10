<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class HealthController
{
    /**
     * Verifica a disponibilidade da API e do banco de dados.
     */
    public function __invoke(): JsonResponse
    {
        try {
            DB::connection()->select('SELECT 1');
        } catch (Throwable $exception) {
            Log::warning('Healthcheck do banco de dados falhou.', ['exception' => $exception]);

            return response()->json([
                'status' => 'error',
                'db' => 'down',
            ], 503);
        }

        return response()->json([
            'status' => 'ok',
            'db' => 'ok',
        ]);
    }
}
