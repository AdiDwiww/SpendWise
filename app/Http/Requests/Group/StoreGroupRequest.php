<?php

namespace App\Http\Requests\Group;

use App\Enums\DurationType;
use App\Enums\FinancialMode;
use App\Enums\GroupType;
use App\Enums\SplitMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif,bmp', 'max:5120'],
            'type' => ['required', Rule::enum(GroupType::class)],
            'financial_mode' => ['required', Rule::enum(FinancialMode::class)],
            'duration_type' => ['required', Rule::enum(DurationType::class)],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'opening_balance' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'cash_account_name' => ['nullable', 'string', 'max:100'],
            'privacy' => ['required', Rule::in(['private', 'invite_only'])],
            'allow_member_create_expense' => ['nullable', 'boolean'],
            'require_expense_approval' => ['nullable', 'boolean'],
            'allow_member_invite' => ['nullable', 'boolean'],
            'enable_split_bill' => ['nullable', 'boolean'],
            'enable_reimbursement' => ['nullable', 'boolean'],
            'enable_cash_management' => ['nullable', 'boolean'],
            'allow_negative_cash' => ['nullable', 'boolean'],
            'default_split_method' => ['nullable', Rule::enum(SplitMethod::class)],
        ];
    }
}
