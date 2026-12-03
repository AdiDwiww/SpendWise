<?php

namespace App\Notifications;

use App\Models\Transaction;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TransactionStatusUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Transaction $transaction,
        public string $decisionLabel,
        public ?string $reason = null,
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
        $suffix = $this->reason ? " Catatan: {$this->reason}" : '';

        return [
            'title' => "Pengajuan {$this->decisionLabel}",
            'body' => "{$this->transaction->title} ({$amountFormatted}) di {$this->transaction->group->name} telah {$this->decisionLabel}.{$suffix}",
            'group_id' => $this->transaction->group_id,
            'group_name' => $this->transaction->group->name,
            'category' => 'decision',
            'url' => route('groups.transactions.show', [$this->transaction->group, $this->transaction]),
        ];
    }
}
