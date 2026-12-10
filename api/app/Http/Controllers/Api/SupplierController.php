<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class SupplierController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => SupplierResource::collection(Supplier::orderBy('name')->get())->resolve()]);
    }

    public function store(StoreSupplierRequest $request): JsonResponse
    {
        return response()->json(['supplier' => new SupplierResource(Supplier::create($request->validated()))], 201);
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): JsonResponse
    {
        $supplier->update($request->validated());
        return response()->json(['supplier' => new SupplierResource($supplier)]);
    }

    public function destroy(Supplier $supplier): Response
    {
        $count = $supplier->products()->count();
        if ($count > 0) {
            throw new DomainException('O fornecedor está em uso por produtos.', 'FORNECEDOR_EM_USO', ['products_count' => $count]);
        }
        try {
            $supplier->delete();
        } catch (QueryException $exception) {
            if ($this->isForeignKeyViolation($exception)) {
                throw new DomainException('O fornecedor está em uso por produtos.', 'FORNECEDOR_EM_USO', ['products_count' => $supplier->products()->count()]);
            }
            throw $exception;
        }
        return response()->noContent();
    }

    private function isForeignKeyViolation(QueryException $exception): bool
    {
        return ($exception->errorInfo[0] ?? $exception->getCode()) === '23000' && (int) ($exception->errorInfo[1] ?? 0) === 1451;
    }
}
