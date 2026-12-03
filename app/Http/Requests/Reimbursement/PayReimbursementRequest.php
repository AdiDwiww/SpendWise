<?php

namespace App\Http\Requests\Reimbursement;

use App\Models\Group;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PayReimbursementRequest extends FormRequest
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
            'cash_account_id' => ['required', 'integer', 'exists:cash_accounts,id'],
            'payout_method' => ['required', Rule::in(['cash', 'bank_transfer', 'ewallet', 'other'])],
            'payout_notes' => ['nullable', 'string', 'max:500'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Group|null $group */
            $group = $this->route('group');

            if (! $group instanceof Group) {
                return;
            }

            $cashAccountId = (int) $this->input('cash_account_id');
            if (! $group->cashAccounts()->where('is_active', true)->whereKey($cashAccountId)->exists()) {
                $validator->errors()->add('cash_account_id', 'Akun kas harus berasal dari grup ini.');
            }
        });
    }
}
