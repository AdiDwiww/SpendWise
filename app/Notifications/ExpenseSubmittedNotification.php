<?php

namespace App\Notifications;

use App\Models\Transaction;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ExpenseSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Transaction $transaction,
        public bool $isReimbursement = false,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $amountFormatted = Money::format($this->transaction->amount, $this->transaction->group->currency);
        $label = $this->isReimbursement ? 'Pengajuan Reimbursement Baru' : 'Pengeluaran Baru Menunggu Persetujuan';

        return [
            'title' => $label,
            'body' => "{$this->transaction->creator->name} mengajukan {$this->transaction->title} ({$amountFormatted}) di {$this->transaction->group->name}.",
            'group_id' => $this->transaction->group_id,
            'group_name' => $this->transaction->group->name,
            'category' => $this->isReimbursement ? 'reimbursement' : 'expense',
            'url' => route('groups.transactions.show', [$this->transaction->group, $this->transaction]),
        ];
    }
}
