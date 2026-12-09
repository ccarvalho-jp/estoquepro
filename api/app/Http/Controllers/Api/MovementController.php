<?php

namespace App\Http\Controllers\Api;

use App\Actions\CreateMovement;
use App\Actions\ReverseMovement;
use App\Enums\MovementType;
use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReverseMovementRequest;
use App\Http\Requests\StoreMovementRequest;
use App\Http\Resources\MovementResource;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class MovementController extends Controller
{
    private const RELATIONS = ['product', 'user', 'reversalOf', 'reversal'];

    /**
     * Lista movimentações com filtros e paginação de 20.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'product_id' => ['nullable', 'integer', 'min:1'],
            'type' => ['nullable', Rule::enum(MovementType::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = StockMovement::query()->with(self::RELATIONS);

        if (! empty($data['product_id'])) {
            $query->where('product_id', $data['product_id']);
        }

        if (! empty($data['type'])) {
            $query->where('type', $data['type']);
        }

        $from = $data['from'] ?? null;
        $to = $data['to'] ?? null;

        if ($from !== null && $to !== null && $from > $to) {
            throw new DomainException('Data inicial maior que a final.', 'DATA_INVALIDA');
        }

        $timezone = config('app.timezone');

        if ($from !== null) {
            $query->where('created_at', '>=', Carbon::createFromFormat('Y-m-d', $from, $timezone)->startOfDay());
        }

        if ($to !== null) {
            $query->where('created_at', '<=', Carbon::createFromFormat('Y-m-d', $to, $timezone)->endOfDay());
        }

        return MovementResource::collection(
            $query->orderByDesc('created_at')->orderByDesc('id')->paginate(20)
        );
    }

    /**
     * Movimentações de um produto (histórico), paginadas de 20 em 20.
     */
    public function byProduct(Product $product): AnonymousResourceCollection
    {
        return MovementResource::collection(
            $product->movements()
                ->with(self::RELATIONS)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(20)
        );
    }

    /**
     * Registra entrada/saída; usuário e data vêm sempre do servidor.
     */
    public function store(StoreMovementRequest $request, CreateMovement $action): JsonResponse
    {
        $product = Product::findOrFail($request->integer('product_id'));

        $movement = $action->execute(
            $product,
            $request->user(),
            MovementType::from($request->string('type')->toString()),
            $request->integer('quantity'),
            $request->input('reason'),
        );

        return response()->json([
            'movement' => new MovementResource($movement->load(self::RELATIONS)),
            'stock_balance' => (int) $movement->balance_after,
        ], 201);
    }

    /**
     * Estorno integral de uma movimentação.
     */
    public function reverse(
        ReverseMovementRequest $request,
        StockMovement $movement,
        ReverseMovement $action,
    ): JsonResponse {
        $reversal = $action->execute($movement, $request->user(), $request->input('reason'));

        return response()->json([
            'movement' => new MovementResource($reversal->load(self::RELATIONS)),
            'stock_balance' => (int) $reversal->balance_after,
        ], 201);
    }
}
