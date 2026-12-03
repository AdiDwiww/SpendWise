<?php

namespace Database\Seeders;

use App\Models\CashAccount;
use App\Models\Category;
use App\Models\Group;
use App\Models\GroupInvitation;
use App\Models\GroupMember;
use App\Models\Payment;
use App\Models\Reimbursement;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $fixturePath = database_path('seeders/fixtures/simulation_data.json');
        $data = json_decode(File::get($fixturePath), true, 512, JSON_THROW_ON_ERROR);

        $existingUsers = User::query()
            ->whereIn('email', array_column($data['users'], 'email'))
            ->get()
            ->keyBy('email');

        $existingGroups = Group::query()
            ->whereIn('name', array_column($data['groups'], 'name'))
            ->get()
            ->keyBy('name');

        if ($existingUsers->count() === count($data['users']) && $existingGroups->count() === count($data['groups'])) {
            $groupMap = [];
            foreach ($data['groups'] as $g) {
                if (isset($existingGroups[$g['name']])) {
                    $groupMap[$g['id']] = $existingGroups[$g['name']]->id;
                }
            }
            $this->syncExistingMedia($data, $groupMap);

            return;
        }

        DB::transaction(function () use ($data): void {
            $passwordHash = Hash::make('12345678');
            $categoryMap = Category::query()->pluck('id', 'slug')->all();

            $userMap = [];
            foreach ($data['users'] as $u) {
                $existing = User::query()->where('email', $u['email'])->first();
                if ($existing !== null) {
                    $userMap[$u['id']] = $existing->id;
                } else {
                    $newId = DB::table('users')->insertGetId([
                        'name' => $u['name'],
                        'email' => $u['email'],
                        'email_verified_at' => $u['email_verified_at'],
                        'password' => $passwordHash,
                        'remember_token' => null,
                        'avatar_path' => $u['avatar_path'],
                        'phone' => $u['phone'],
                        'created_at' => $u['created_at'],
                        'updated_at' => $u['updated_at'],
                    ]);
                    $userMap[$u['id']] = $newId;
                }

                if (! empty($u['avatar_path'])) {
                    $this->copyMediaFixture('public', $u['avatar_path'], $u['avatar_path']);
                }
            }

            $groupMap = [];
            foreach ($data['groups'] as $g) {
                $newId = DB::table('groups')->insertGetId([
                    'owner_id' => $userMap[$g['owner_id']],
                    'name' => $g['name'],
                    'slug' => $g['slug'],
                    'description' => $g['description'],
                    'photo_path' => $g['photo_path'],
                    'type' => $g['type'],
                    'financial_mode' => $g['financial_mode'],
                    'duration_type' => $g['duration_type'],
                    'currency' => $g['currency'],
                    'start_date' => $g['start_date'],
                    'end_date' => $g['end_date'],
                    'budget_amount' => $g['budget_amount'],
                    'privacy' => $g['privacy'],
                    'invite_code' => $g['invite_code'],
                    'invite_expires_at' => $g['invite_expires_at'],
                    'archived_at' => $g['archived_at'],
                    'created_at' => $g['created_at'],
                    'updated_at' => $g['updated_at'],
                    'deleted_at' => $g['deleted_at'],
                ]);
                $groupMap[$g['id']] = $newId;

                if (! empty($g['photo_path'])) {
                    $this->copyMediaFixture('public', $g['photo_path'], $g['photo_path']);
                }
            }

            $memberMap = [];
            foreach ($data['group_members'] as $m) {
                $newId = DB::table('group_members')->insertGetId([
                    'group_id' => $groupMap[$m['group_id']],
                    'user_id' => $userMap[$m['user_id']],
                    'role' => $m['role'],
                    'status' => $m['status'],
                    'joined_at' => $m['joined_at'],
                    'left_at' => $m['left_at'],
                    'created_at' => $m['created_at'],
                    'updated_at' => $m['updated_at'],
                ]);
                $memberMap[$m['id']] = $newId;
            }

            foreach ($data['group_settings'] as $s) {
                DB::table('group_settings')->insert([
                    'group_id' => $groupMap[$s['group_id']],
                    'allow_member_create_expense' => $s['allow_member_create_expense'],
                    'require_expense_approval' => $s['require_expense_approval'],
                    'allow_member_invite' => $s['allow_member_invite'],
                    'enable_split_bill' => $s['enable_split_bill'],
                    'enable_reimbursement' => $s['enable_reimbursement'],
                    'enable_cash_management' => $s['enable_cash_management'],
                    'allow_negative_cash' => $s['allow_negative_cash'],
                    'default_split_method' => $s['default_split_method'],
                    'allowed_funding_sources' => $s['allowed_funding_sources'],
                    'created_at' => $s['created_at'],
                    'updated_at' => $s['updated_at'],
                ]);
            }

            $invitationMap = [];
            foreach ($data['group_invitations'] as $inv) {
                $newId = DB::table('group_invitations')->insertGetId([
                    'group_id' => $groupMap[$inv['group_id']],
                    'invited_by' => $userMap[$inv['invited_by']],
                    'email' => $inv['email'],
                    'token' => $inv['token'],
                    'role' => $inv['role'],
                    'status' => $inv['status'],
                    'expires_at' => $inv['expires_at'],
                    'accepted_by' => $inv['accepted_by'] !== null ? ($userMap[$inv['accepted_by']] ?? null) : null,
                    'accepted_at' => $inv['accepted_at'],
                    'created_at' => $inv['created_at'],
                    'updated_at' => $inv['updated_at'],
                ]);
                $invitationMap[$inv['id']] = $newId;
            }

            $cashAccountMap = [];
            foreach ($data['cash_accounts'] as $ca) {
                $newId = DB::table('cash_accounts')->insertGetId([
                    'group_id' => $groupMap[$ca['group_id']],
                    'name' => $ca['name'],
                    'account_type' => $ca['account_type'],
                    'opening_balance' => $ca['opening_balance'],
                    'current_balance' => $ca['current_balance'],
                    'is_default' => $ca['is_default'],
                    'is_active' => $ca['is_active'],
                    'created_at' => $ca['created_at'],
                    'updated_at' => $ca['updated_at'],
                ]);
                $cashAccountMap[$ca['id']] = $newId;
            }

            $txMap = [];
            foreach ($data['transactions'] as $t) {
                $categoryId = $t['category_slug'] !== null ? ($categoryMap[$t['category_slug']] ?? null) : null;
                $newId = DB::table('transactions')->insertGetId([
                    'group_id' => $groupMap[$t['group_id']],
                    'category_id' => $categoryId,
                    'cash_account_id' => $t['cash_account_id'] !== null ? ($cashAccountMap[$t['cash_account_id']] ?? null) : null,
                    'created_by' => $userMap[$t['created_by']],
                    'paid_by' => $t['paid_by'] !== null ? ($userMap[$t['paid_by']] ?? null) : null,
                    'parent_transaction_id' => $t['parent_transaction_id'] !== null ? ($txMap[$t['parent_transaction_id']] ?? null) : null,
                    'reference_code' => $t['reference_code'],
                    'type' => $t['type'],
                    'title' => $t['title'],
                    'description' => $t['description'],
                    'amount' => $t['amount'],
                    'adjustment_direction' => $t['adjustment_direction'],
                    'funding_source' => $t['funding_source'],
                    'split_method' => $t['split_method'],
                    'transaction_date' => $t['transaction_date'],
                    'status' => $t['status'],
                    'notes' => $t['notes'],
                    'approved_by' => $t['approved_by'] !== null ? ($userMap[$t['approved_by']] ?? null) : null,
                    'approved_at' => $t['approved_at'],
                    'rejected_reason' => $t['rejected_reason'],
                    'reversed_by' => $t['reversed_by'] !== null ? ($userMap[$t['reversed_by']] ?? null) : null,
                    'reversed_at' => $t['reversed_at'],
                    'reversal_reason' => $t['reversal_reason'],
                    'created_at' => $t['created_at'],
                    'updated_at' => $t['updated_at'],
                ]);
                $txMap[$t['id']] = $newId;
            }

            foreach ($data['transaction_participants'] as $tp) {
                DB::table('transaction_participants')->insert([
                    'transaction_id' => $txMap[$tp['transaction_id']],
                    'user_id' => $userMap[$tp['user_id']],
                    'role' => $tp['role'],
                    'created_at' => $tp['created_at'],
                    'updated_at' => $tp['updated_at'],
                ]);
            }

            $splitMap = [];
            foreach ($data['transaction_splits'] as $sp) {
                $newId = DB::table('transaction_splits')->insertGetId([
                    'transaction_id' => $txMap[$sp['transaction_id']],
                    'user_id' => $userMap[$sp['user_id']],
                    'owed_to_user_id' => $userMap[$sp['owed_to_user_id']],
                    'split_method_value' => $sp['split_method_value'],
                    'amount' => $sp['amount'],
                    'paid_amount' => $sp['paid_amount'],
                    'status' => $sp['status'],
                    'settled_at' => $sp['settled_at'],
                    'created_at' => $sp['created_at'],
                    'updated_at' => $sp['updated_at'],
                ]);
                $splitMap[$sp['id']] = $newId;
            }

            $paymentMap = [];
            foreach ($data['payments'] as $p) {
                $newId = DB::table('payments')->insertGetId([
                    'group_id' => $groupMap[$p['group_id']],
                    'transaction_id' => $txMap[$p['transaction_id']],
                    'transaction_split_id' => $splitMap[$p['transaction_split_id']],
                    'payer_id' => $userMap[$p['payer_id']],
                    'payee_id' => $userMap[$p['payee_id']],
                    'cash_account_id' => $p['cash_account_id'] !== null ? ($cashAccountMap[$p['cash_account_id']] ?? null) : null,
                    'amount' => $p['amount'],
                    'payment_method' => $p['payment_method'],
                    'payment_date' => $p['payment_date'],
                    'status' => $p['status'],
                    'confirmed_by' => $p['confirmed_by'] !== null ? ($userMap[$p['confirmed_by']] ?? null) : null,
                    'confirmed_at' => $p['confirmed_at'],
                    'notes' => $p['notes'],
                    'created_at' => $p['created_at'],
                    'updated_at' => $p['updated_at'],
                ]);
                $paymentMap[$p['id']] = $newId;
            }

            $reimbMap = [];
            foreach ($data['reimbursements'] as $r) {
                $newId = DB::table('reimbursements')->insertGetId([
                    'group_id' => $groupMap[$r['group_id']],
                    'transaction_id' => $txMap[$r['transaction_id']],
                    'payout_transaction_id' => $r['payout_transaction_id'] !== null ? ($txMap[$r['payout_transaction_id']] ?? null) : null,
                    'requested_by' => $userMap[$r['requested_by']],
                    'amount' => $r['amount'],
                    'approval_status' => $r['approval_status'],
                    'payout_status' => $r['payout_status'],
                    'approved_by' => $r['approved_by'] !== null ? ($userMap[$r['approved_by']] ?? null) : null,
                    'approved_at' => $r['approved_at'],
                    'rejection_reason' => $r['rejection_reason'],
                    'paid_by' => $r['paid_by'] !== null ? ($userMap[$r['paid_by']] ?? null) : null,
                    'paid_at' => $r['paid_at'],
                    'payout_cash_account_id' => $r['payout_cash_account_id'] !== null ? ($cashAccountMap[$r['payout_cash_account_id']] ?? null) : null,
                    'payout_method' => $r['payout_method'],
                    'payout_notes' => $r['payout_notes'],
                    'created_at' => $r['created_at'],
                    'updated_at' => $r['updated_at'],
                ]);
                $reimbMap[$r['id']] = $newId;
            }

            foreach ($data['cash_movements'] as $cm) {
                DB::table('cash_movements')->insert([
                    'group_id' => $groupMap[$cm['group_id']],
                    'cash_account_id' => $cashAccountMap[$cm['cash_account_id']],
                    'transaction_id' => $cm['transaction_id'] !== null ? ($txMap[$cm['transaction_id']] ?? null) : null,
                    'created_by' => $userMap[$cm['created_by']],
                    'direction' => $cm['direction'],
                    'amount' => $cm['amount'],
                    'balance_before' => $cm['balance_before'],
                    'balance_after' => $cm['balance_after'],
                    'movement_type' => $cm['movement_type'],
                    'reason' => $cm['reason'],
                    'occurred_at' => $cm['occurred_at'],
                    'created_at' => $cm['created_at'],
                    'updated_at' => $cm['updated_at'],
                ]);
            }

            foreach ($data['attachments'] as $a) {
                $newGroupId = $groupMap[$a['group_id']];
                $attachableId = $a['attachable_type'] === Transaction::class
                    ? ($txMap[$a['attachable_id']] ?? $a['attachable_id'])
                    : ($reimbMap[$a['attachable_id']] ?? $a['attachable_id']);
                $targetPath = "attachments/group-{$newGroupId}/{$a['target_basename']}";

                $this->copyMediaFixture($a['disk'], $a['fixture_file'], $targetPath);

                DB::table('attachments')->insert([
                    'group_id' => $newGroupId,
                    'attachable_type' => $a['attachable_type'],
                    'attachable_id' => $attachableId,
                    'uploaded_by' => $userMap[$a['uploaded_by']],
                    'disk' => $a['disk'],
                    'file_path' => $targetPath,
                    'original_name' => $a['original_name'],
                    'mime_type' => $a['mime_type'],
                    'file_size' => $a['file_size'],
                    'created_at' => $a['created_at'],
                    'updated_at' => $a['updated_at'],
                ]);
            }

            $subjectMaps = [
                Group::class => $groupMap,
                CashAccount::class => $cashAccountMap,
                User::class => $userMap,
                Transaction::class => $txMap,
                GroupInvitation::class => $invitationMap,
                Reimbursement::class => $reimbMap,
                GroupMember::class => $memberMap,
                Payment::class => $paymentMap,
            ];

            foreach ($data['activity_logs'] as $log) {
                $subjectType = $log['subject_type'];
                $subjectId = $log['subject_id'];
                if ($subjectType !== null && $subjectId !== null && isset($subjectMaps[$subjectType][$subjectId])) {
                    $subjectId = $subjectMaps[$subjectType][$subjectId];
                }

                DB::table('activity_logs')->insert([
                    'group_id' => $groupMap[$log['group_id']],
                    'actor_id' => $log['actor_id'] !== null ? ($userMap[$log['actor_id']] ?? null) : null,
                    'action' => $log['action'],
                    'subject_type' => $subjectType,
                    'subject_id' => $subjectId,
                    'description' => $log['description'],
                    'metadata' => $log['metadata'],
                    'created_at' => $log['created_at'],
                    'updated_at' => $log['updated_at'],
                ]);
            }

            foreach ($data['notifications'] as $n) {
                $payload = $n['data_payload'];
                if (isset($payload['group_id'], $groupMap[$payload['group_id']])) {
                    $payload['group_id'] = $groupMap[$payload['group_id']];
                }
                if (! empty($payload['url_path'])) {
                    $payload['url'] = preg_replace_callback('/\{tx:(\d+)\}/', function (array $m) use ($txMap): string {
                        return (string) ($txMap[(int) $m[1]] ?? $m[1]);
                    }, (string) $payload['url_path']);
                    unset($payload['url_path']);
                }

                DB::table('notifications')->insert([
                    'id' => $n['id'],
                    'type' => $n['type'],
                    'notifiable_type' => $n['notifiable_type'],
                    'notifiable_id' => $userMap[$n['notifiable_id']],
                    'data' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    'read_at' => $n['read_at'],
                    'created_at' => $n['created_at'],
                    'updated_at' => $n['updated_at'],
                ]);
            }
        });
    }

    /**
     * Ensure fixture media files exist on disk even if records already existed.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, int>  $groupMap
     */
    private function syncExistingMedia(array $data, array $groupMap): void
    {
        foreach ($data['users'] as $u) {
            if (! empty($u['avatar_path'])) {
                $this->copyMediaFixture('public', $u['avatar_path'], $u['avatar_path']);
            }
        }

        foreach ($data['groups'] as $g) {
            if (! empty($g['photo_path'])) {
                $this->copyMediaFixture('public', $g['photo_path'], $g['photo_path']);
            }
        }

        foreach ($data['attachments'] as $a) {
            if (isset($groupMap[$a['group_id']])) {
                $targetPath = "attachments/group-{$groupMap[$a['group_id']]}/{$a['target_basename']}";
                $this->copyMediaFixture($a['disk'], $a['fixture_file'], $targetPath);
            }
        }
    }

    private function copyMediaFixture(string $disk, string $fixtureRelativePath, string $targetPath): void
    {
        $sourcePath = database_path('seeders/fixtures/media/' . $fixtureRelativePath);
        if (! File::exists($sourcePath)) {
            return;
        }

        if (! Storage::disk($disk)->exists($targetPath)) {
            Storage::disk($disk)->put($targetPath, File::get($sourcePath));
        }
    }
}
