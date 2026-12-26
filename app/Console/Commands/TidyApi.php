<?php

namespace App\Console\Commands;

use App\Jobs\DeliverWebhook;
use App\Models\ApiRequest;
use App\Models\IdempotencyKey;
use App\Models\WebhookDelivery;
use App\Models\WebhookEvent;
use Illuminate\Console\Command;

class TidyApi extends Command
{
    protected $signature = 'api:tidy {--old : Also delete logs that have had their time}';

    protected $description = 'Pick up webhook deliveries whose jobs were lost, and delete old API logs';

    public function handle(): int
    {
        WebhookDelivery::where('status', 'pending')->where('next_attempt_at', '<=', now()->subMinutes(2))
            ->limit(1000)->pluck('id')->each(fn (int $id) => DeliverWebhook::dispatch($id));

        if ($this->option('old')) {
            ApiRequest::where('created_at', '<', now()->subDays(config('api.log_days')))->delete();
            ApiRequest::where('created_at', '<', now()->subDays(config('api.log_body_days')))
                ->where(fn ($query) => $query->whereNotNull('request_body')->orWhereNotNull('response_body'))
                ->update(['request_body' => null, 'response_body' => null]);
            WebhookEvent::where('created_at', '<', now()->subDays(config('api.log_days')))->delete();
            IdempotencyKey::where('created_at', '<', now()->subHours(config('api.idempotency_hours')))->delete();
        }

        return self::SUCCESS;
    }
}
