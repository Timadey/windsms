<?php

namespace App\Services\Api;

use App\Jobs\DeliverWebhook;
use App\Models\ApiKey;
use App\Models\CampaignLog;
use App\Models\SenderId;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Models\WebhookEvent;
use App\Support\Api\Present;
use App\Support\Api\PublicId;
use Illuminate\Support\Facades\DB;

/**
 * Writes down what happened for the customers whose endpoints asked to know,
 * and queues it for delivery.
 */
class EventRecorder
{
    public const TYPES = [
        'message.sent', 'message.delivered', 'message.undelivered', 'message.failed', 'message.unconfirmed',
        'sender_id.approved', 'sender_id.rejected', 'balance.low', 'wallet.frozen', 'wallet.unfrozen',
    ];

    public const TEST = 'webhook.test';

    /** @param  int[]  $logIds  messages of one customer whose status just changed */
    public function messages(array $logIds): void
    {
        foreach (array_chunk($logIds, 200) as $ids) {
            $logs = CampaignLog::withTests()->with('smsBatch')->whereNotNull('public_id')->whereIn('id', $ids)->orderBy('id')->get();
            $messages = $logs->map(fn (CampaignLog $log) => Present::message($log))->groupBy('status');

            foreach ($messages as $status => $some) {
                $this->record($logs[0]->user_id, $some[0]['mode'], "message.{$status}", $some->all());
            }
        }
    }

    public function senderId(string $type, SenderId $sender): void
    {
        $this->account($sender->user_id, $type, Present::senderId($sender));
    }

    /** About the account and not a message, so only live endpoints hear of it. */
    public function account(int $userId, string $type, array $data): void
    {
        $this->record($userId, ApiKey::LIVE, $type, [$data]);
    }

    public function test(WebhookEndpoint $endpoint): WebhookDelivery
    {
        $this->write($endpoint->user_id, $endpoint->mode, self::TEST, [['object' => 'test', 'message' => 'It works. This is a test event from windsms.']], collect([$endpoint->id]));

        return $endpoint->deliveries()->latest('id')->first();
    }

    private function record(int $userId, string $mode, string $type, array $items): void
    {
        $endpoints = WebhookEndpoint::where(['user_id' => $userId, 'mode' => $mode, 'enabled' => true])->get()
            ->filter(fn (WebhookEndpoint $endpoint) => in_array($type, $endpoint->events, true))->pluck('id');

        if ($endpoints->isNotEmpty()) {
            $this->write($userId, $mode, $type, $items, $endpoints);
        }
    }

    private function write(int $userId, string $mode, string $type, array $items, $endpointIds): void
    {
        DB::transaction(function () use ($userId, $mode, $type, $items, $endpointIds) {
            $events = array_map(function (array $data) use ($userId, $mode, $type) {
                $id = PublicId::make('evt');

                return [
                    'id' => $id, 'user_id' => $userId, 'mode' => $mode, 'type' => $type, 'created_at' => now(),
                    'payload' => json_encode(
                        ['id' => $id, 'type' => $type, 'mode' => $mode, 'created_at' => Present::time(now()), 'data' => $data],
                        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
                    ),
                ];
            }, $items);

            WebhookEvent::insert($events);

            foreach ($endpointIds as $endpointId) {
                WebhookDelivery::insert(array_map(fn (array $event) => [
                    'webhook_event_id' => $event['id'], 'webhook_endpoint_id' => $endpointId, 'next_attempt_at' => now(), 'created_at' => now(),
                ], $events));
            }

            foreach (WebhookDelivery::whereIn('webhook_event_id', array_column($events, 'id'))->orderBy('id')->pluck('id') as $id) {
                DeliverWebhook::dispatch($id)->afterCommit();
            }
        });
    }
}
