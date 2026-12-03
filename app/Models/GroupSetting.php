<?php

namespace App\Models;

use App\Enums\SplitMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'group_id',
    'allow_member_create_expense',
    'require_expense_approval',
    'allow_member_invite',
    'enable_split_bill',
    'enable_reimbursement',
    'enable_cash_management',
    'allow_negative_cash',
    'default_split_method',
    'allowed_funding_sources',
])]
class GroupSetting extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'allow_member_create_expense' => 'boolean',
            'require_expense_approval' => 'boolean',
            'allow_member_invite' => 'boolean',
            'enable_split_bill' => 'boolean',
            'enable_reimbursement' => 'boolean',
            'enable_cash_management' => 'boolean',
            'allow_negative_cash' => 'boolean',
            'default_split_method' => SplitMethod::class,
            'allowed_funding_sources' => 'array',
        ];
    }

    /** @return BelongsTo<Group, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }
}
