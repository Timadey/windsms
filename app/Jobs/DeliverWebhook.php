<?php

namespace App\Jobs;

use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Notifications\WebhookSwitchedOff;
use App\Services\Api\PublicAddress;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

/** One try at telling a customer's server about an event. */
class DeliverWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 30;

    public function __construct(public int $deliveryId)
    {
        $this->onQueue('webhooks');
    }

    public function handle(PublicAddress $addresses): void
    {
        // Moving the time forward claims this try. If the worker dies, the
        // scheduler finds it again after that.
        $claimed = WebhookDelivery::whereKey($this->deliveryId)->where('status', 'pending')
            ->where('next_attempt_at', '<=', now())
            ->update(['next_attempt_at' => now()->addMinutes(2)]);

        if (! $claimed) {
            return;
        }

        $delivery = WebhookDelivery::with(['event', 'endpoint'])->find($this->deliveryId);

        if (! $delivery->endpoint->enabled) {
            $delivery->update(['status' => 'failed', 'next_attempt_at' => null, 'response' => 'The endpoint was switched off.']);

            return;
        }

        $started = hrtime(true);
        [$code, $response] = $this->send($delivery, $addresses);
        $ms = intdiv(hrtime(true) - $started, 1_000_000);

        $this->finish($delivery, $code, $response, $ms);
    }

    /** @return array{0: int|null, 1: string} the status, and what they said or what went wrong */
    private function send(WebhookDelivery $delivery, PublicAddress $addresses): array
    {
        $endpoint = $delivery->endpoint;
        $url = parse_url($endpoint->url);

        if ($addresses->problem($endpoint->url, $endpoint->mode === 'live') || ! $ip = $addresses->resolve($url['host'])) {
            return [null, 'We could not find a public internet address for this domain.'];
        }

        $body = $delivery->event->payload;
        $time = now()->getTimestamp();
        $signatures = array_map(fn (string $secret) => 'v1,'.base64_encode(
            hash_hmac('sha256', "{$delivery->webhook_event_id}.{$time}.{$body}", base64_decode(substr($secret, 6)), true),
        ), $endpoint->signingSecrets());
        $port = $url['port'] ?? ($url['scheme'] === 'https' ? 443 : 80);

        try {
            $answer = Http::withBody($body)
                ->withHeaders([
                    'webhook-id' => $delivery->webhook_event_id,
                    'webhook-timestamp' => (string) $time,
                    'webhook-signature' => implode(' ', $signatures),
                    'User-Agent' => 'windsms-webhooks/1',
                ])
                ->timeout(config('api.webhooks.timeout'))->connectTimeout(5)
                ->withoutRedirecting()
                ->withOptions(['proxy' => '', 'curl' => [
                    // The address we just checked, as a second lookup could give another.
                    CURLOPT_RESOLVE => ["{$url['host']}:{$port}:".(str_contains($ip, ':') ? "[{$ip}]" : $ip)],
                    CURLOPT_MAXFILESIZE => 1_000_000,
                ]])
                ->post($endpoint->url);

            return [$answer->status(), $answer->body()];
        } catch (\Exception $e) {
            return [null, str_contains($e->getMessage(), 'timed out') ? 'No answer in time.' : 'Could not connect: '.preg_replace('/ \(see .*$/s', '', $e->getMessage())];
        }
    }

    private function finish(WebhookDelivery $delivery, ?int $code, string $response, int $ms): void
    {
        $worked = $code !== null && $code >= 200 && $code < 300;
        $attempts = $delivery->attempts + 1;
        $wait = config('api.webhooks.schedule')[$attempts] ?? null;
        $next = $worked || $wait === null ? null : now()->addSeconds($wait);

        $delivery->update([
            'status' => $worked ? 'delivered' : ($next ? 'pending' : 'failed'),
            'attempts' => $attempts,
            'status_code' => $code,
            // Anything a server sends back, cleaned so the database will take it.
            'response' => mb_substr(str_replace("\0", '', mb_scrub($response, 'UTF-8')), 0, 500),
            'ms' => $ms,
            'last_attempt_at' => now(),
            'next_attempt_at' => $next,
            'delivered_at' => $worked ? now() : null,
        ]);

        if ($next) {
            self::dispatch($delivery->id)->delay($next);
        }

        $this->noteHealth($delivery->endpoint, $worked);
    }

    private function noteHealth(WebhookEndpoint $endpoint, bool $worked): void
    {
        $same = WebhookEndpoint::whereKey($endpoint->id);

        if ($worked) {
            (clone $same)->whereNotNull('failing_since')->update(['failing_since' => null]);

            return;
        }

        (clone $same)->whereNull('failing_since')->update(['failing_since' => now()]);

        $gaveUp = $same->where('enabled', true)
            ->where('failing_since', '<', now()->subDays(config('api.webhooks.disable_after_days')))
            ->update(['enabled' => false]);

        if ($gaveUp) {
            $endpoint->user->notify(new WebhookSwitchedOff($endpoint));
        }
    }
}
