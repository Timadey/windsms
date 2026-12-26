<?php

namespace App\Http\Controllers;

use App\Exceptions\RefusedException;
use App\Models\ApiKey;
use App\Models\ApiRequest;
use App\Models\CampaignLog;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Services\Api\ApiKeys;
use App\Services\Api\EventRecorder;
use App\Services\Api\WebhookEndpoints;
use App\Services\Wallet\SmsBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** The Developers page: keys, webhooks and what the API has been asked. */
class DeveloperController extends Controller
{
    public function __construct(private ApiKeys $keys, private WebhookEndpoints $endpoints) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $mode = $request->query('mode') === ApiKey::LIVE ? ApiKey::LIVE : ApiKey::TEST;
        $keys = $user->apiKeys()->where('mode', $mode)->active()->latest('id')->get();
        $filters = ['errors' => $request->boolean('errors'), 'key' => $keys->find($request->integer('key'))?->id];

        $requests = ApiRequest::where('user_id', $user->id)->where('mode', $mode)
            ->when($filters['errors'], fn ($query) => $query->where('status', '>=', 400))
            ->when($filters['key'], fn ($query, $key) => $query->where('api_key_id', $key));

        return Inertia::render('developers/index', [
            'mode' => $mode,
            'filters' => $filters,
            'apiUrl' => url('/api/v1'),
            'disabled' => $user->api_disabled_at !== null,
            'keys' => $keys->map(fn (ApiKey $key) => [
                ...$key->only(['id', 'name', 'last_ip']),
                'label' => $key->label(),
                'created_at' => $key->created_at->toIso8601String(),
                'last_used_at' => $key->last_used_at?->toIso8601String(),
            ]),
            'eventTypes' => EventRecorder::TYPES,
            'endpoints' => $user->webhookEndpoints()->where('mode', $mode)->latest('id')
                ->withCount(['deliveries as failed_today' => fn ($query) => $query->whereNull('delivered_at')->where('attempts', '>', 0)->where('last_attempt_at', '>=', today())])
                ->withMax('deliveries as last_delivered_at', 'delivered_at')
                ->get()->map(fn (WebhookEndpoint $endpoint) => [
                    ...$endpoint->only(['id', 'url', 'description', 'events', 'enabled', 'failed_today']),
                    'last_delivered_at' => $endpoint->last_delivered_at ? now()->parse($endpoint->last_delivered_at)->toIso8601String() : null,
                ]),
            'deliveries' => WebhookDelivery::whereHas('endpoint', fn ($query) => $query->where('user_id', $user->id)->where('mode', $mode))
                ->with(['event:id,type', 'endpoint:id,url'])->latest('id')->limit(15)->get()->map(fn (WebhookDelivery $delivery) => [
                    ...$delivery->only(['id', 'status', 'attempts', 'status_code', 'response', 'ms']),
                    'type' => $delivery->event->type,
                    'url' => $delivery->endpoint->url,
                    'at' => ($delivery->last_attempt_at ?? $delivery->created_at)->toIso8601String(),
                    'next_at' => $delivery->status === 'pending' && $delivery->attempts ? $delivery->next_attempt_at?->toIso8601String() : null,
                ]),
            'requests' => $requests->with('apiKey:id,name')->latest('id')
                ->select(['id', 'request_id', 'api_key_id', 'method', 'path', 'status', 'ip', 'ms', 'created_at'])
                ->paginate(20)->withQueryString()->through(fn (ApiRequest $row) => [
                    ...$row->only(['request_id', 'method', 'path', 'status', 'ip', 'ms']),
                    'key' => $row->apiKey->name,
                    'at' => $row->created_at->toIso8601String(),
                ]),
            // Only when one is opened, as bodies can be long.
            'opened' => Inertia::optional(fn () => ApiRequest::where('user_id', $user->id)->where('request_id', $request->string('open')->value())
                ->first(['request_id', 'request_body', 'response_body'])),
            'usage' => $mode === ApiKey::LIVE ? ['today' => $this->usage($user, today()), 'month' => $this->usage($user, now()->startOfMonth())] : null,
            // Shown once: {kind: key|secret, value}.
            'fresh' => fn () => $request->session()->get('fresh'),
        ]);
    }

    public function storeKey(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'mode' => ['required', Rule::in([ApiKey::TEST, ApiKey::LIVE])],
            'password' => ['required_if:mode,live', 'nullable', 'string', Rule::when($request->input('mode') === ApiKey::LIVE, 'current_password')],
        ], ['name.required' => 'Give the key a name, like Online shop.', 'password.required_if' => 'Enter your password to make a live key.']);

        try {
            [, $secret] = $this->keys->create($request->user(), $data['mode'], $data['name']);
        } catch (RefusedException $e) {
            return back()->withErrors(['name' => $e->getMessage()]);
        }

        return $this->toPage($data['mode'])->with('fresh', ['kind' => 'key', 'value' => $secret]);
    }

    public function destroyKey(Request $request, int $key): RedirectResponse
    {
        $this->keys->revoke($request->user()->apiKeys()->findOrFail($key), $request->user());

        return back()->with('success', 'Key revoked. It stopped working at once.');
    }

    public function storeEndpoint(Request $request): RedirectResponse
    {
        $mode = $request->validate(['mode' => ['required', Rule::in([ApiKey::TEST, ApiKey::LIVE])]])['mode'];
        $data = $request->validate($this->endpoints->rules($mode, creating: true), $this->endpoints->wording());

        try {
            $endpoint = $this->endpoints->create($request->user(), $mode, $data);
        } catch (RefusedException $e) {
            return back()->withErrors(['url' => $e->getMessage()]);
        }

        return $this->toPage($mode)->with('fresh', ['kind' => 'secret', 'value' => $endpoint->secret]);
    }

    public function updateEndpoint(Request $request, int $endpoint): RedirectResponse
    {
        $endpoint = $this->endpoint($request, $endpoint);
        $this->endpoints->update($endpoint, $request->validate($this->endpoints->rules($endpoint->mode, creating: false), $this->endpoints->wording()));

        return back()->with('success', $endpoint->enabled ? 'Endpoint saved.' : 'Endpoint switched off.');
    }

    public function destroyEndpoint(Request $request, int $endpoint): RedirectResponse
    {
        $this->endpoint($request, $endpoint)->delete();

        return back()->with('success', 'Endpoint deleted.');
    }

    public function showSecret(Request $request, int $endpoint): RedirectResponse
    {
        return back()->with('fresh', ['kind' => 'secret', 'value' => $this->endpoint($request, $endpoint)->secret]);
    }

    public function rotateSecret(Request $request, int $endpoint): RedirectResponse
    {
        $endpoint = $this->endpoint($request, $endpoint);
        $this->endpoints->rotate($endpoint);

        return back()->with('fresh', ['kind' => 'rotated', 'value' => $endpoint->secret]);
    }

    public function testEndpoint(Request $request, int $endpoint, EventRecorder $events): RedirectResponse
    {
        $endpoint = $this->endpoint($request, $endpoint);

        if (! $endpoint->enabled) {
            return back()->with('error', 'Switch this endpoint on first.');
        }

        $events->test($endpoint);

        return back()->with('success', 'Test event on its way. Refresh in a moment to see how it went.');
    }

    public function resend(Request $request, int $delivery): RedirectResponse
    {
        $delivery = WebhookDelivery::whereHas('endpoint', fn ($query) => $query->where('user_id', $request->user()->id))->findOrFail($delivery);
        $this->endpoints->resend($delivery);

        return back()->with('success', 'Sending it again.');
    }

    private function endpoint(Request $request, int $id): WebhookEndpoint
    {
        return $request->user()->webhookEndpoints()->findOrFail($id);
    }

    private function toPage(string $mode): RedirectResponse
    {
        return redirect()->route('developers.index', ['mode' => $mode]);
    }

    /** Live messages and what they cost. Refunded ones cost nothing. */
    private function usage(User $user, \DateTimeInterface $since): array
    {
        $row = CampaignLog::where('user_id', $user->id)->whereNotNull('public_id')->where('created_at', '>=', $since)->toBase()
            ->selectRaw('COUNT(*) as messages, SUM(CASE WHEN billing_status IN (?, ?) THEN price_kobo ELSE 0 END) as kobo', [SmsBillingService::HELD, SmsBillingService::CHARGED])
            ->first();

        return ['messages' => (int) $row->messages, 'kobo' => (int) $row->kobo];
    }
}
