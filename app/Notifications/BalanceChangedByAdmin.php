<?php

namespace App\Notifications;

use App\Models\BalanceChange;
use Illuminate\Notifications\Messages\MailMessage;

/** Every balance change is reported, so one nobody expected is noticed. */
class BalanceChangedByAdmin extends TeamEmail
{
    public function __construct(public BalanceChange $change) {}

    public function toMail(object $notifiable): MailMessage
    {
        $change = $this->change;
        $amount = formatNaira(abs($change->amount_kobo));
        $title = $change->amount_kobo > 0 ? "{$amount} added to a customer's balance" : "{$amount} deducted from a customer's balance";

        return self::email('admin-balance-changed', $title, [
            'title' => $title,
            'rows' => [
                'Customer' => "{$change->user_name} ({$change->user_email})",
                'By' => $change->admin_email,
                'Balance before' => formatNaira($change->balance_before_kobo),
                'Balance after' => formatNaira($change->balance_after_kobo),
                'Reason' => $change->reason,
                'Private note' => $change->note ?: 'None',
                'When' => self::when($change->created_at),
                'From' => $change->ip_address ?? 'Unknown',
            ],
            'adminUrl' => route('admin.balance-changes.index', ['customer' => $change->user_id]),
        ]);
    }
}
