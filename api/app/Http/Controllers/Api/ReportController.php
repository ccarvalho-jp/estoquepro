<?php

namespace App\Http\Controllers\Api;

use App\Enums\MovementType;
use App\Http\Controllers\Controller;
use App\Http\Resources\BelowMinimumResource;
use App\Http\Resources\ReportMovementResource;
use App\Http\Resources\StockPositionResource;
use App\Services\CsvExporter;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly CsvExporter $csv,
    ) {}

    /**
     * Relatório 1 — posição de estoque atual.
     */
    public function stockPosition(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'include_inactive' => ['nullable'],
            'page' => ['nullable', 'integer', 'min:1'],
            'format' => ['nullable', Rule::in(['json', 'csv'])],
        ]);

        $csv = ($data['format'] ?? 'json') === 'csv';

        $rows = $this->reports->stockPosition([
            'q' => $data['q'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'include_inactive' => $request->boolean('include_inactive'),
        ], $csv);

        if ($csv) {
            return $this->csv->stream(
                $this->filename('posicao-estoque'),
                ['SKU', 'Nome', 'Categoria', 'Fornecedor', 'Custo', 'Venda', 'Mínimo', 'Saldo', 'Valor em estoque', 'Status', 'Atualizado em'],
                $this->stockPositionRows($rows),
            );
        }

        return StockPositionResource::collection($rows);
    }

    /**
     * Relatório 2 — movimentações por período.
     */
    public function movements(Request $request)
    {
        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d'],
            'product_id' => ['nullable', 'integer', 'min:1'],
            'type' => ['nullable', Rule::enum(MovementType::class)],
            'user_id' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
            'format' => ['nullable', Rule::in(['json', 'csv'])],
        ]);

        $csv = ($data['format'] ?? 'json') === 'csv';

        $result = $this->reports->movements([
            'from' => $data['from'],
            'to' => $data['to'],
            'product_id' => $data['product_id'] ?? null,
            'type' => $data['type'] ?? null,
            'user_id' => $data['user_id'] ?? null,
        ], $csv);

        if ($csv) {
            return $this->csv->stream(
                $this->filename('movimentacoes'),
                ['Data/Hora', 'Produto', 'SKU', 'Tipo', 'Quantidade', 'Delta', 'Usuário', 'Motivo', 'Estorno de', 'Saldo após'],
                $this->movementRows($result['rows']),
            );
        }

        $payload = ReportMovementResource::collection($result['rows'])
            ->response($request)
            ->getData(true);

        $payload['meta'] = array_merge($payload['meta'] ?? [], $result['totals']);

        return response()->json($payload);
    }

    /**
     * Relatório 3 — produtos abaixo/igual ao mínimo.
     */
    public function belowMinimum(Request $request)
    {
        $data = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'format' => ['nullable', Rule::in(['json', 'csv'])],
        ]);

        $csv = ($data['format'] ?? 'json') === 'csv';
        $rows = $this->reports->belowMinimum($csv);

        if ($csv) {
            return $this->csv->stream(
                $this->filename('abaixo-do-minimo'),
                ['SKU', 'Nome', 'Categoria', 'Fornecedor', 'Saldo', 'Mínimo', 'Déficit'],
                $this->belowMinimumRows($rows),
            );
        }

        return BelowMinimumResource::collection($rows);
    }

    /**
     * Relatório 4 — produtos com mais saídas líquidas no mês.
     */
    public function topExits(Request $request)
    {
        $data = $request->validate([
            'month' => ['nullable', 'string', 'max:7'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            'format' => ['nullable', Rule::in(['json', 'csv'])],
        ]);

        $month = $data['month'] ?? Carbon::now(config('app.timezone'))->format('Y-m');
        $csv = ($data['format'] ?? 'json') === 'csv';
        $limit = $csv ? null : (int) ($data['limit'] ?? 10);

        $rows = $this->reports->topExits($month, $limit);

        if ($csv) {
            return $this->csv->stream(
                $this->filename('mais-saidas'),
                ['Produto', 'SKU', 'Saídas brutas', 'Estornos', 'Saídas líquidas', 'Nº de saídas'],
                $this->topExitRows($rows),
            );
        }

        $items = $rows->map(fn ($row) => [
            'product_id' => (int) $row->product_id,
            'product' => $row->name,
            'sku' => $row->sku,
            'saidas_brutas' => (int) $row->saidas_brutas,
            'estornos' => (int) $row->estornos,
            'saidas_liquidas' => (int) $row->saidas_liquidas,
            'num_saidas' => (int) $row->num_saidas,
        ])->values();

        return response()->json([
            'data' => $items,
            'meta' => [
                'month' => $month,
                'limit' => $limit,
                'total' => $items->count(),
            ],
        ]);
    }

    private function filename(string $base): string
    {
        return $base.'-'.Carbon::now(config('app.timezone'))->format('Y-m-d').'.csv';
    }

    /**
     * @param  iterable<object|null>  $rows
     * @return \Generator<int, array<int, mixed>>
     */
    private function stockPositionRows(iterable $rows): \Generator
    {
        foreach ($rows as $product) {
            $balance = (int) $product->stock_balance;
            $minimum = (int) $product->min_stock;
            $cost = (int) $product->cost_price_cents;

            yield [
                $product->sku,
                $product->name,
                $product->category?->name ?? '',
                $product->supplier?->name ?? '',
                $this->money($cost),
                $this->money((int) $product->sale_price_cents),
                $minimum,
                $balance,
                $this->money($balance * $cost),
                $product->is_active && $balance <= $minimum ? 'BAIXO' : 'OK',
                $this->dateTime($product->updated_at),
            ];
        }
    }

    /**
     * @param  iterable<object>  $rows
     * @return \Generator<int, array<int, mixed>>
     */
    private function movementRows(iterable $rows): \Generator
    {
        foreach ($rows as $movement) {
            $quantity = (int) $movement->quantity;
            $entry = $movement->type === MovementType::Entrada;

            yield [
                $this->dateTime($movement->created_at),
                $movement->product->name,
                $movement->product->sku,
                $movement->type->label(),
                $quantity,
                $entry ? $quantity : -$quantity,
                $movement->user->name,
                $movement->reason ?? '',
                $movement->reversal_of_id ?? '',
                (int) $movement->balance_after,
            ];
        }
    }

    /**
     * @param  iterable<object>  $rows
     * @return \Generator<int, array<int, mixed>>
     */
    private function belowMinimumRows(iterable $rows): \Generator
    {
        foreach ($rows as $product) {
            yield [
                $product->sku,
                $product->name,
                $product->category?->name ?? '',
                $product->supplier?->name ?? '',
                (int) $product->stock_balance,
                (int) $product->min_stock,
                (int) $product->min_stock - (int) $product->stock_balance,
            ];
        }
    }

    /**
     * @param  iterable<object>  $rows
     * @return \Generator<int, array<int, mixed>>
     */
    private function topExitRows(iterable $rows): \Generator
    {
        foreach ($rows as $row) {
            yield [
                $row->name,
                $row->sku,
                (int) $row->saidas_brutas,
                (int) $row->estornos,
                (int) $row->saidas_liquidas,
                (int) $row->num_saidas,
            ];
        }
    }

    private function money(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign.intdiv($absolute, 100).','.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    private function dateTime(?Carbon $value): string
    {
        return $value === null
            ? ''
            : $value->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i');
    }
}
