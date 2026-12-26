<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class OperationsAlert extends BrandedEmail
{
    /** @param  array<int, array{title: string, detail: string}>  $issues */
    public function __construct(public array $issues) {}

    public function toMail(object $notifiable): MailMessage
    {
        $subject = count($this->issues) === 1 ? $this->issues[0]['title'] : count($this->issues).' problems need you';

        return self::email('admin-operations-alert', "Needs attention: {$subject}", [
            'heading' => $subject,
            'issues' => $this->issues,
            'adminUrl' => route('admin.overview'),
        ]);
    }
}
