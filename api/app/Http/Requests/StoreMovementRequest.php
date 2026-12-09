<?php

namespace App\Http\Requests;

use App\Enums\MovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'min:1', 'exists:products,id'],
            'type' => ['required', Rule::enum(MovementType::class)],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'reason' => ['nullable', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.required' => 'O produto é obrigatório.',
            'product_id.exists' => 'O produto informado não existe.',
            'type.required' => 'O tipo é obrigatório.',
            'type.enum' => 'O tipo deve ser entrada ou saida.',
            'quantity.required' => 'A quantidade é obrigatória.',
            'quantity.integer' => 'A quantidade deve ser um inteiro.',
            'quantity.min' => 'A quantidade deve ser maior que zero.',
            'quantity.max' => 'A quantidade máxima por movimentação é 1.000.000.',
            'reason.min' => 'O motivo deve ter ao menos 3 caracteres.',
            'reason.max' => 'O motivo deve ter no máximo 500 caracteres.',
        ];
    }
}
