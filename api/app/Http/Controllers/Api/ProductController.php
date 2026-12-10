<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Requests\UpdateProductStatusRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    /**
     * Busca paginada (20 fixo) por nome/SKU/categoria, inativos ocultos por padrão.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Product::query()->with(['category', 'supplier']);

        if (! $request->boolean('include_inactive')) {
            $query->where('is_active', true);
        }

        $term = trim((string) $request->query('q', ''));

        if ($term !== '') {
            $escaped = $this->escapeLike($term);

            $query->where(function ($builder) use ($escaped) {
                $builder->where('name', 'like', "%{$escaped}%")
                    ->orWhere('sku', 'like', "%{$escaped}%")
                    ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$escaped}%"));
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        return ProductResource::collection(
            $query->orderBy('name')->paginate(20)
        );
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json([
            'product' => new ProductResource($product->load(['category', 'supplier'])),
        ]);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['sku'] = $this->ensureSkuAvailable($data['sku']);
        $data = $this->applyMargin($data, null, $request->user());
        $data['stock_balance'] = 0;
        $data['is_active'] = true;

        try {
            $product = Product::create($data);
        } catch (QueryException $exception) {
            $this->rethrowSkuViolation($exception);
        }

        return response()->json([
            'product' => new ProductResource($product->load(['category', 'supplier'])),
        ], 201);
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $data = $request->validated();

        if (array_key_exists('sku', $data)) {
            $data['sku'] = $this->ensureSkuAvailable($data['sku'], $product);
        }

        $data = $this->applyMargin($data, $product, $request->user());

        try {
            $product->update($data);
        } catch (QueryException $exception) {
            $this->rethrowSkuViolation($exception);
        }

        return response()->json([
            'product' => new ProductResource($product->fresh(['category', 'supplier'])),
        ]);
    }

    /**
     * Exclusão física apenas sem movimentações; com histórico, apenas inativação.
     */
    public function destroy(Product $product): Response
    {
        if ($product->movements()->exists()) {
            throw new DomainException(
                'Produto possui movimentações e não pode ser excluído. Inative-o.',
                'PRODUTO_COM_MOVIMENTACOES',
            );
        }

        try {
            $product->delete();
        } catch (QueryException $exception) {
            if ($this->isForeignKeyViolation($exception)) {
                throw new DomainException(
                    'Produto possui movimentações e não pode ser excluído. Inative-o.',
                    'PRODUTO_COM_MOVIMENTACOES',
                );
            }

            throw $exception;
        }

        return response()->noContent();
    }

    /**
     * Inativa/reativa o produto, preservando o histórico.
     */
    public function status(UpdateProductStatusRequest $request, Product $product): JsonResponse
    {
        $product->update(['is_active' => $request->validated('is_active')]);

        return response()->json([
            'product' => new ProductResource($product->fresh(['category', 'supplier'])),
        ]);
    }

    private function ensureSkuAvailable(string $sku, ?Product $current = null): string
    {
        $sku = mb_strtoupper(trim($sku));

        $exists = Product::query()
            ->where('sku', $sku)
            ->when($current, fn ($query) => $query->whereKeyNot($current->getKey()))
            ->exists();

        if ($exists) {
            throw new DomainException(
                'Já existe um produto com este SKU.',
                'SKU_DUPLICADO',
                ['sku' => $sku],
            );
        }

        return $sku;
    }

    /**
     * Aplica a regra de margem: venda abaixo do custo exige confirmação explícita.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function applyMargin(array $data, ?Product $product, ?\App\Models\User $user): array
    {
        $cost = (int) ($data['cost_price_cents'] ?? $product?->cost_price_cents ?? 0);
        $sale = (int) ($data['sale_price_cents'] ?? $product?->sale_price_cents ?? 0);
        $confirmed = (bool) ($data['confirm_below_cost'] ?? false);

        unset($data['confirm_below_cost']);

        if ($sale >= $cost) {
            $data['below_cost_confirmed_by'] = null;
            $data['below_cost_confirmed_at'] = null;

            return $data;
        }

        $pricesUnchanged = $product !== null
            && (int) $product->cost_price_cents === $cost
            && (int) $product->sale_price_cents === $sale
            && (int) $product->sale_price_cents < (int) $product->cost_price_cents;

        if ($pricesUnchanged) {
            return $data;
        }

        if (! $confirmed) {
            throw new DomainException(
                'Preço de venda abaixo do custo exige confirmação.',
                'MARGEM_ABAIXO_DO_CUSTO',
                ['cost_price_cents' => $cost, 'sale_price_cents' => $sale],
            );
        }

        $data['below_cost_confirmed_by'] = $user?->getKey();
        $data['below_cost_confirmed_at'] = now();

        return $data;
    }

    private function rethrowSkuViolation(QueryException $exception): never
    {
        if ($exception->getCode() === '23000' && str_contains($exception->getMessage(), 'products_sku_unique')) {
            throw new DomainException(
                'Já existe um produto com este SKU.',
                'SKU_DUPLICADO',
            );
        }

        throw $exception;
    }

    private function isForeignKeyViolation(QueryException $exception): bool
    {
        return ($exception->errorInfo[0] ?? $exception->getCode()) === '23000'
            && (int) ($exception->errorInfo[1] ?? 0) === 1451;
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
