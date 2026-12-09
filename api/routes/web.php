<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'service' => 'EstoquePro API',
    'status' => 'ok',
    'health' => '/api/health',
]));
