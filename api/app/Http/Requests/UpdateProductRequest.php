<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('sku')) {
            $this->merge(['sku' => Str::upper(trim((string) $this->input('sku')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sku' => ['sometimes', 'required', 'string', 'min:2', 'max:64'],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'supplier_id' => ['sometimes', 'nullable', 'integer', 'exists:suppliers,id'],
            'cost_price_cents' => ['sometimes', 'required', 'integer', 'min:0'],
            'sale_price_cents' => ['sometimes', 'required', 'integer', 'min:0'],
            'min_stock' => ['sometimes', 'required', 'integer', 'min:0'],
            'confirm_below_cost' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sku.min' => 'O SKU deve ter ao menos 2 caracteres.',
            'sku.max' => 'O SKU deve ter no máximo 64 caracteres.',
            'category_id.exists' => 'A categoria informada não existe.',
            'supplier_id.exists' => 'O fornecedor informado não existe.',
            'cost_price_cents.integer' => 'O custo deve ser inteiro em centavos.',
            'sale_price_cents.integer' => 'O preço de venda deve ser inteiro em centavos.',
            'min_stock.integer' => 'O estoque mínimo deve ser um inteiro.',
        ];
    }
}
