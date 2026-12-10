<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public const PER_PAGE = 20;

    /**
     * Relatório 1 — posição de estoque atual (RN2.9).
     */
    public function stockPosition(array $filters, bool $all = false): LengthAwarePaginator|\Generator
    {
        $query = $this->stockPositionQuery($filters);

        return $all ? $this->chunked($query) : $query->paginate(self::PER_PAGE);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function stockPositionQuery(array $filters): Builder
    {
        $query = Product::query()->with(['category:id,name', 'supplier:id,name']);

        if (! ($filters['include_inactive'] ?? false)) {
            $query->where('is_active', true);
        }

        $term = trim((string) ($filters['q'] ?? ''));

        if ($term !== '') {
            $escaped = $this->escapeLike($term);

            $query->where(function ($builder) use ($escaped): void {
                $builder->where('name', 'like', "%{$escaped}%")
                    ->orWhere('sku', 'like', "%{$escaped}%")
                    ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$escaped}%"));
            });
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        return $query->orderBy('name')->orderBy('id');
    }

    /**
     * Relatório 2 — movimentações por período com totais (RN2.9).
     *
     * @return array{rows: LengthAwarePaginator|\Generator, totals: array<string, int>}
     */
    public function movements(array $filters, bool $all = false): array
    {
        [$from, $to] = $this->period($filters['from'] ?? null, $filters['to'] ?? null);

        $base = StockMovement::query()->whereBetween('created_at', [$from, $to]);

        if (! empty($filters['product_id'])) {
            $base->where('product_id', (int) $filters['product_id']);
        }

        if (! empty($filters['type'])) {
            $base->where('type', $filters['type']);
        }

        if (! empty($filters['user_id'])) {
            $base->where('user_id', (int) $filters['user_id']);
        }

        $totalsRow = (clone $base)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'entrada' THEN quantity ELSE 0 END), 0) AS entradas_qty")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'saida' THEN quantity ELSE 0 END), 0) AS saidas_qty")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'entrada' THEN 1 ELSE 0 END), 0) AS entradas_count")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'saida' THEN 1 ELSE 0 END), 0) AS saidas_count")
            ->selectRaw('COUNT(*) AS total')
            ->first();

        $totals = [
            'entradas_qty' => (int) $totalsRow->entradas_qty,
            'saidas_qty' => (int) $totalsRow->saidas_qty,
            'entradas_count' => (int) $totalsRow->entradas_count,
            'saidas_count' => (int) $totalsRow->saidas_count,
            'saldo_liquido' => (int) $totalsRow->entradas_qty - (int) $totalsRow->saidas_qty,
            'total' => (int) $totalsRow->total,
        ];

        $query = $base
            ->with(['product:id,sku,name', 'user:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        return [
            'rows' => $all ? $this->chunked($query) : $query->paginate(self::PER_PAGE),
            'totals' => $totals,
        ];
    }

    /**
     * Relatório 3 — produtos ativos abaixo/igual ao mínimo (RN2.9).
     */
    public function belowMinimum(bool $all = false): LengthAwarePaginator|\Generator
    {
        $query = Product::query()
            ->belowMinimum()
            ->with(['category:id,name', 'supplier:id,name'])
            ->orderByRaw('(min_stock - stock_balance) DESC')
            ->orderBy('name')
            ->orderBy('id');

        return $all ? $this->chunked($query) : $query->paginate(self::PER_PAGE);
    }

    /**
     * Relatório 4 — produtos com mais saídas líquidas no mês (RN2.9).
     *
     * Líquido = saídas brutas - entradas que estornam saídas, no período.
     *
     * @return Collection<int, object>
     */
    public function topExits(?string $month, ?int $limit = 10): Collection
    {
        $month ??= Carbon::now(config('app.timezone'))->format('Y-m');

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            throw new DomainException('Mês inválido; use YYYY-MM.', 'DATA_INVALIDA', ['month' => $month]);
        }

        $start = Carbon::createFromFormat('Y-m-d', "{$month}-01", config('app.timezone'))->startOfMonth();
        $end = Carbon::createFromFormat('Y-m-d', "{$month}-01", config('app.timezone'))->endOfMonth();

        $query = DB::table('stock_movements as m')
            ->join('products as p', 'p.id', '=', 'm.product_id')
            ->leftJoin('stock_movements as orig', 'orig.id', '=', 'm.reversal_of_id')
            ->whereBetween('m.created_at', [$start, $end])
            ->groupBy('p.id', 'p.name', 'p.sku')
            ->select('p.id as product_id', 'p.name', 'p.sku')
            ->selectRaw("COALESCE(SUM(CASE WHEN m.type = 'saida' THEN m.quantity ELSE 0 END), 0) AS saidas_brutas")
            ->selectRaw("COALESCE(SUM(CASE WHEN m.type = 'entrada' AND orig.type = 'saida' THEN m.quantity ELSE 0 END), 0) AS estornos")
            ->selectRaw("COALESCE(SUM(CASE WHEN m.type = 'saida' THEN 1 ELSE 0 END), 0) AS num_saidas")
            ->selectRaw("COALESCE(SUM(CASE WHEN m.type = 'saida' THEN m.quantity ELSE 0 END), 0) - COALESCE(SUM(CASE WHEN m.type = 'entrada' AND orig.type = 'saida' THEN m.quantity ELSE 0 END), 0) AS saidas_liquidas")
            ->havingRaw('saidas_liquidas > 0')
            ->orderByRaw('saidas_liquidas DESC')
            ->orderBy('p.name');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get();
    }

    /**
     * Itera em chunks de 500 preservando a ordenação e o eager loading.
     *
     * @return \Generator<int, mixed>
     */
    private function chunked(Builder $query): \Generator
    {
        $page = 1;

        do {
            $rows = (clone $query)->forPage($page, 500)->get();

            foreach ($rows as $row) {
                yield $row;
            }

            $page++;
        } while ($rows->count() === 500);
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /**
     * @return array{0: Carbon, 1: Carbon} limites inclusivos no fuso da aplicação
     */
    private function period(?string $from, ?string $to): array
    {
        if ($from === null || $to === null) {
            throw new DomainException('Informe from e to no formato YYYY-MM-DD.', 'DATA_INVALIDA');
        }

        if ($from > $to) {
            throw new DomainException('Data inicial maior que a final.', 'DATA_INVALIDA');
        }

        $timezone = config('app.timezone');

        return [
            Carbon::createFromFormat('Y-m-d', $from, $timezone)->startOfDay(),
            Carbon::createFromFormat('Y-m-d', $to, $timezone)->endOfDay(),
        ];
    }
}
