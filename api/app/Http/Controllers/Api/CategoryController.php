<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => CategoryResource::collection(Category::orderBy('name')->get())->resolve()]);
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        return response()->json(['category' => new CategoryResource(Category::create($request->validated()))], 201);
    }

    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        $category->update($request->validated());
        return response()->json(['category' => new CategoryResource($category)]);
    }

    public function destroy(Category $category): Response
    {
        $count = $category->products()->count();
        if ($count > 0) {
            throw new DomainException('A categoria está em uso por produtos.', 'CATEGORIA_EM_USO', ['products_count' => $count]);
        }
        try {
            $category->delete();
        } catch (QueryException $exception) {
            if ($this->isForeignKeyViolation($exception)) {
                throw new DomainException('A categoria está em uso por produtos.', 'CATEGORIA_EM_USO', ['products_count' => $category->products()->count()]);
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
