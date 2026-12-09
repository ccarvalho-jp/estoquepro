<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MovementResource;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    /**
     * KPIs, alertas de mínimo e movimentações recentes (RN2.5).
     *
     * Alerta é sempre calculado por query — sem flag persistida.
     */
    public function __invoke(): JsonResponse
    {
        $aggregate = Product::query()
            ->where('is_active', true)
            ->selectRaw('COUNT(*) AS active_products')
            ->selectRaw('COALESCE(SUM(stock_balance * cost_price_cents), 0) AS stock_value_cents')
            ->selectRaw('COALESCE(SUM(CASE WHEN stock_balance <= min_stock THEN 1 ELSE 0 END), 0) AS below_min_count')
            ->first();

        $today = $this->todayMovements();

        $belowMin = Product::query()
            ->belowMinimum()
            ->with('category:id,name')
            ->orderByRaw('(min_stock - stock_balance) DESC')
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product) => [
                'product' => [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'min_stock' => (int) $product->min_stock,
                    'stock_balance' => (int) $product->stock_balance,
                    'category' => $product->category ? [
                        'id' => $product->category->id,
                        'name' => $product->category->name,
                    ] : null,
                ],
                'deficit' => (int) $product->min_stock - (int) $product->stock_balance,
            ])
            ->values();

        $recent = StockMovement::query()
            ->with(['product:id,sku,name', 'user:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return response()->json([
            'totals' => [
                'active_products' => (int) $aggregate->active_products,
                'stock_value_cents' => (int) $aggregate->stock_value_cents,
                'below_min_count' => (int) $aggregate->below_min_count,
                'movements_today' => $today,
            ],
            'below_min' => $belowMin,
            'recent_movements' => MovementResource::collection($recent)->resolve(),
        ]);
    }

    /**
     * Movimentos do dia corrente no fuso da aplicação (armazenados em UTC).
     *
     * @return array<string, int>
     */
    private function todayMovements(): array
    {
        $timezone = config('app.timezone');
        $start = Carbon::now($timezone)->startOfDay();
        $end = Carbon::now($timezone)->endOfDay();

        $row = StockMovement::query()
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'entrada' THEN quantity ELSE 0 END), 0) AS entradas_qty")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'saida' THEN quantity ELSE 0 END), 0) AS saidas_qty")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'entrada' THEN 1 ELSE 0 END), 0) AS entradas_count")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'saida' THEN 1 ELSE 0 END), 0) AS saidas_count")
            ->selectRaw('COUNT(*) AS total_count')
            ->first();

        return [
            'entradas_qty' => (int) $row->entradas_qty,
            'saidas_qty' => (int) $row->saidas_qty,
            'entradas_count' => (int) $row->entradas_count,
            'saidas_count' => (int) $row->saidas_count,
            'total_count' => (int) $row->total_count,
        ];
    }
}
