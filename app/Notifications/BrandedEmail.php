<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * An email in the windsms design, from resources/views/emails. See
 * docs/emails.md. Implement ShouldQueue unless it has to leave at once.
 */
abstract class BrandedEmail extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    abstract public function toMail(object $notifiable): MailMessage;

    /** @param  array<string, string|null>  $data  ready to show, already formatted */
    protected static function email(string $template, string $subject, array $data): MailMessage
    {
        return (new MailMessage)->subject($subject)->view(["emails.{$template}", "emails.text.{$template}"], $data);
    }

    protected static function firstName(?object $user): string
    {
        return Str::before(trim((string) ($user->name ?? '')), ' ') ?: 'there';
    }

    protected static function when(\DateTimeInterface $time): string
    {
        return Carbon::instance($time)->setTimezone(config('app.timezone'))->format('j M Y, g:i A');
    }
}
