<?php

namespace App\Http\Requests\Transaction;

use App\Enums\FundingSource;
use App\Enums\SplitMethod;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Group;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTransactionRequest extends FormRequest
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
            'type' => ['required', Rule::in([
                TransactionType::Income->value,
                TransactionType::Expense->value,
                TransactionType::Contribution->value,
                TransactionType::Adjustment->value,
            ])],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1500'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'cash_account_id' => ['nullable', 'integer', 'exists:cash_accounts,id'],
            'paid_by' => ['nullable', 'integer', 'exists:users,id'],
            'funding_source' => ['nullable', Rule::enum(FundingSource::class)],
            'split_method' => ['nullable', Rule::enum(SplitMethod::class)],
            'transaction_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'adjustment_direction' => ['nullable', Rule::in(['in', 'out'])],
            'request_reimbursement' => ['nullable', 'boolean'],
            'split_participants' => ['nullable', 'array'],
            'split_participants.*.selected' => ['nullable', 'boolean'],
            'split_participants.*.user_id' => ['required_with:split_participants', 'integer', 'exists:users,id'],
            'split_participants.*.value' => ['nullable', 'numeric', 'min:0'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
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

            if ($this->input('type') === TransactionType::Adjustment->value && trim((string) $this->input('notes')) === '') {
                $validator->errors()->add('notes', 'Penyesuaian saldo wajib disertai alasan audit.');
            }

            $categoryId = $this->input('category_id');
            if ($categoryId !== null && $categoryId !== '') {
                $validCategory = Category::query()
                    ->availableForGroup($group->id)
                    ->whereKey((int) $categoryId)
                    ->exists();

                if (! $validCategory) {
                    $validator->errors()->add('category_id', 'Kategori tidak tersedia untuk grup ini.');
                }
            }

            $cashAccountId = $this->input('cash_account_id');
            if ($cashAccountId !== null && $cashAccountId !== '') {
                $validAccount = $group->cashAccounts()->whereKey((int) $cashAccountId)->exists();

                if (! $validAccount) {
                    $validator->errors()->add('cash_account_id', 'Akun kas tidak valid untuk grup ini.');
                }
            }

            $activeUserIds = $group->users()->pluck('users.id')->map(fn ($id): int => (int) $id)->all();

            $paidBy = $this->input('paid_by');
            if ($paidBy !== null && $paidBy !== '' && ! in_array((int) $paidBy, $activeUserIds, true)) {
                $validator->errors()->add('paid_by', 'Pembayar harus merupakan anggota aktif grup ini.');
            }

            foreach ((array) $this->input('split_participants', []) as $index => $participant) {
                if (! is_array($participant)) {
                    continue;
                }

                $selected = filter_var($participant['selected'] ?? true, FILTER_VALIDATE_BOOLEAN);
                $userId = (int) ($participant['user_id'] ?? 0);

                if ($selected && $userId > 0 && ! in_array($userId, $activeUserIds, true)) {
                    $validator->errors()->add("split_participants.{$index}.user_id", 'Peserta split bill harus anggota aktif grup ini.');
                }
            }
        });
    }
}
