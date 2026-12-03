<?php

namespace App\Http\Requests\Cash;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCashAccountRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
            'account_type' => ['required', Rule::in(['cash', 'bank', 'ewallet', 'other'])],
            'opening_balance' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }
}
