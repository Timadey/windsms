<?php

namespace App\Support\Api;

use App\Enums\DeliveryStatus;
use App\Enums\SmsBatchStatus;
use App\Models\ApiKey;
use App\Models\CampaignLog;
use App\Models\SenderId;
use App\Models\SmsBatch;
use App\Models\WebhookEndpoint;
use App\Services\Sms\SmsText;

/** How things look to developers, in API answers and in webhooks. */
class Present
{
    private const REASONS = [
        'Do Not Disturb' => 'dnd',
        'Phone off' => 'phone_off',
        'Not a valid number' => 'invalid_number',
        'Number not in use' => 'number_not_in_use',
        'Sender ID not accepted' => 'sender_id_rejected',
        'Repeated number' => 'duplicate',
        'Could not be sent' => 'not_sent',
        'Not delivered' => 'not_delivered',
    ];

    public static function mode(bool $test): string
    {
        return $test ? ApiKey::TEST : ApiKey::LIVE;
    }

    public static function time(?\DateTimeInterface $time): ?string
    {
        return $time ? now()->instance($time)->utc()->format('Y-m-d\TH:i:s\Z') : null;
    }

    public static function number(string $phone): string
    {
        return '+'.formatPhoneNumber($phone, false);
    }

    /** Needs smsBatch loaded. */
    public static function message(CampaignLog $log): array
    {
        $batch = $log->smsBatch;
        $status = self::status($log, $batch);

        return [
            'id' => $log->public_id,
            'object' => 'message',
            'mode' => self::mode($log->is_test),
            'send_id' => $batch->send_id,
            'reference' => $log->reference,
            'to' => self::number($log->phone_number),
            'from' => $batch->sender_id,
            'route' => $batch->route->value,
            'text' => $log->message_sent,
            'pages' => $log->message_parts,
            'encoding' => self::encoding($log->message_sent),
            'status' => $status,
            'failure_reason' => in_array($status, ['undelivered', 'failed'], true) ? self::REASONS[$log->failureReason()] ?? 'not_delivered' : null,
            'cost_kobo' => (int) $log->price_kobo,
            'billing' => $log->billing_status,
            'currency' => 'NGN',
            'created_at' => self::time($log->created_at),
            'scheduled_for' => $status === 'queued' && $batch->next_action_at?->isFuture() ? self::time($batch->next_action_at) : null,
            'sent_at' => self::time($log->sent_at),
            'delivered_at' => self::time($log->delivered_at),
        ];
    }

    public static function encoding(string $text): string
    {
        return SmsText::isGsm($text) ? 'gsm' : 'unicode';
    }

    private static function status(CampaignLog $log, SmsBatch $batch): string
    {
        return match (true) {
            $log->status === 'failed' => 'failed',
            $log->status === 'pending' => $batch->status === SmsBatchStatus::Queued ? 'queued' : 'sending',
            $log->delivery_status === null, $log->delivery_status === DeliveryStatus::Checking => 'sent',
            default => $log->delivery_status->value,
        };
    }

    /** Narrow a query of messages to one of the statuses above. */
    public static function whereStatus($query, string $status): void
    {
        $waiting = [SmsBatchStatus::Queued->value];

        match ($status) {
            'queued' => $query->where('status', 'pending')->whereHas('smsBatch', fn ($q) => $q->whereIn('status', $waiting)),
            'sending' => $query->where('status', 'pending')->whereHas('smsBatch', fn ($q) => $q->whereNotIn('status', $waiting)),
            'sent' => $query->waiting(),
            'failed' => $query->where('status', 'failed'),
            default => $query->where('status', 'sent')->where('delivery_status', $status),
        };
    }

    public static function senderId(SenderId $sender): array
    {
        return [
            'id' => $sender->public_id,
            'object' => 'sender_id',
            'name' => $sender->sender_id,
            'status' => $sender->status,
            'corporate' => $sender->is_approved && $sender->corporate_approved_at !== null,
            'rejection_reason' => $sender->rejection_reason,
            'created_at' => self::time($sender->created_at),
            'approved_at' => self::time($sender->approved_at),
        ];
    }

    public static function endpoint(WebhookEndpoint $endpoint): array
    {
        return [
            'id' => $endpoint->public_id,
            'object' => 'webhook_endpoint',
            'mode' => $endpoint->mode,
            'url' => $endpoint->url,
            'description' => $endpoint->description,
            'events' => $endpoint->events,
            'enabled' => $endpoint->enabled,
            'failing_since' => self::time($endpoint->failing_since),
            'created_at' => self::time($endpoint->created_at),
        ];
    }
}
