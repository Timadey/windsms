<?php

namespace App\Notifications;

use App\Models\PaymentDispute;
use Illuminate\Notifications\Messages\MailMessage;

class PaymentDisputed extends TeamEmail
{
    public function __construct(public PaymentDispute $dispute) {}

    public function toMail(object $notifiable): MailMessage
    {
        $payment = $this->dispute->transaction;
        $customer = $this->dispute->user;
        $amount = formatNaira($this->dispute->amount_kobo);
        $open = $this->dispute->state() === 'open';

        return self::email('admin-payment-disputed', $open ? "Respond within 16 hours: {$amount} payment disputed" : "{$amount} payment taken back by the bank", [
            'open' => $open,
            'amount' => $amount,
            'customerName' => $customer->name,
            'customerEmail' => $customer->email,
            'reference' => $payment->reference,
            'paidAt' => self::when($payment->created_at),
            'paidWith' => $payment->paid_with ?? 'Unknown',
            'balance' => formatNaira($customer->wallet_balance_kobo),
            'dueAt' => $this->dispute->due_at ? self::when($this->dispute->due_at) : null,
            'disputeCount' => PaymentDispute::where('user_id', $customer->id)->count(),
            'adminUrl' => route('admin.disputes.index'),
        ]);
    }
}
