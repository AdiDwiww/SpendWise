<?php

namespace App\Notifications;

use App\Models\Reimbursement;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReimbursementPaidNotification extends Notification
{
    use Queueable;

    public function __construct(public Reimbursement $reimbursement) {}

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
        $amountFormatted = Money::format($this->reimbursement->amount, $this->reimbursement->group->currency);

        return [
            'title' => 'Reimbursement Telah Dibayarkan',
            'body' => "Penggantian dana {$this->reimbursement->transaction->title} ({$amountFormatted}) di {$this->reimbursement->group->name} telah dicairkan.",
            'group_id' => $this->reimbursement->group_id,
            'group_name' => $this->reimbursement->group->name,
            'category' => 'reimbursement_paid',
            'url' => route('groups.reimbursements.index', $this->reimbursement->group),
        ];
    }
}
