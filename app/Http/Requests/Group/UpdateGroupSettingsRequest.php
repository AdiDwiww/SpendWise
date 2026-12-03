<?php

namespace App\Http\Requests\Group;

use App\Enums\FinancialMode;
use App\Enums\SplitMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGroupSettingsRequest extends FormRequest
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
            'financial_mode' => ['required', Rule::enum(FinancialMode::class)],
            'allow_member_create_expense' => ['nullable', 'boolean'],
            'require_expense_approval' => ['nullable', 'boolean'],
            'allow_member_invite' => ['nullable', 'boolean'],
            'enable_split_bill' => ['nullable', 'boolean'],
            'enable_reimbursement' => ['nullable', 'boolean'],
            'enable_cash_management' => ['nullable', 'boolean'],
            'allow_negative_cash' => ['nullable', 'boolean'],
            'default_split_method' => ['required', Rule::enum(SplitMethod::class)],
        ];
    }
}
