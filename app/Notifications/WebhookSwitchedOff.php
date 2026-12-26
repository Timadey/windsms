<?php

namespace App\Notifications;

use App\Models\WebhookEndpoint;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class WebhookSwitchedOff extends BrandedEmail implements ShouldQueue
{
    public function __construct(public WebhookEndpoint $endpoint) {}

    public function toMail(object $notifiable): MailMessage
    {
        return self::email('webhook-switched-off', 'We stopped sending events to your server', [
            'firstName' => self::firstName($notifiable),
            'address' => $this->endpoint->url,
            'days' => (string) config('api.webhooks.disable_after_days'),
            'developersUrl' => route('developers.index', ['mode' => $this->endpoint->mode]),
        ]);
    }
}
