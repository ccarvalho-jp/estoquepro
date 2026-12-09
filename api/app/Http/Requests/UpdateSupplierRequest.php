<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSupplierRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:150'], 'email' => ['nullable', 'email', 'max:190'], 'phone' => ['nullable', 'string', 'max:30']];
    }
}
