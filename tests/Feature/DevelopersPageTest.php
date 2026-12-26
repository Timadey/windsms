<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\ApiRequest;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\SenderId;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Services\Api\ApiKeys;
use App\Services\Api\EventRecorder;
use App\Services\Api\WebhookEndpoints;
use App\Support\Api\ApiErrors;
use App\Support\ProtectedNames;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DevelopersPageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Notification::fake();
        Queue::fake();
        $this->actingAs($this->user = User::factory()->create());
    }

    public function test_a_key_is_shown_once_and_a_live_one_needs_the_password(): void
    {
        $this->post(route('developers.keys.store'), ['name' => 'Shop', 'mode' => 'live'])->assertSessionHasErrors('password');
        $this->post(route('developers.keys.store'), ['name' => 'Shop', 'mode' => 'live', 'password' => 'wrong'])->assertSessionHasErrors('password');
        $this->assertSame(0, ApiKey::count());

        $this->post(route('developers.keys.store'), ['name' => 'Shop', 'mode' => 'live', 'password' => 'password'])->assertRedirect(route('developers.index', ['mode' => 'live']));
        $secret = null;
        $this->get(route('developers.index', ['mode' => 'live']))->assertInertia(function ($page) use (&$secret) {
            $page->component('developers/index')->where('fresh.kind', 'key')->has('keys', 1)->where('mode', 'live');
            $secret = $page->toArray()['props']['fresh']['value'];
        });
        $this->assertMatchesRegularExpression('/^wsk_live_[0-9A-Za-z]{40}$/', $secret);
        $this->assertTrue(ApiKey::findBySecret($secret)->is(ApiKey::sole()));

        $again = $this->get(route('developers.index', ['mode' => 'live']))->assertInertia(fn ($page) => $page->where('fresh', null));
        $this->assertStringNotContainsString(substr($secret, 13), $again->getContent());

        $this->delete(route('developers.keys.destroy', ApiKey::sole()->id))->assertSessionHas('success');
        $this->assertNotNull(ApiKey::sole()->revoked_at);
        $this->get(route('developers.index', ['mode' => 'live']))->assertInertia(fn ($page) => $page->has('keys', 0));
    }

    public function test_there_can_be_ten_keys(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->app->make(ApiKeys::class)->create($this->user, 'test', "Key {$i}");
        }

        $this->post(route('developers.keys.store'), ['name' => 'One more', 'mode' => 'test'])->assertSessionHasErrors('name');
        ApiKey::first()->update(['revoked_at' => now()]);
        $this->post(route('developers.keys.store'), ['name' => 'One more', 'mode' => 'test'])->assertSessionHasNoErrors();
    }

    public function test_endpoints_and_deliveries_can_be_managed(): void
    {
        $this->post(route('developers.endpoints.store'), ['mode' => 'live', 'url' => 'http://shop.example.com'])->assertSessionHasErrors('url');
        $this->post(route('developers.endpoints.store'), ['mode' => 'test', 'url' => 'http://shop.example.com', 'events' => ['message.sent']])->assertSessionHasNoErrors()->assertSessionHas('fresh.kind', 'secret');
        $endpoint = WebhookEndpoint::sole();
        $old = $endpoint->secret;

        $this->post(route('developers.endpoints.secret', $endpoint->id))->assertSessionHas('fresh.value', $old);
        $this->post(route('developers.endpoints.rotate', $endpoint->id));
        $this->assertCount(2, $endpoint->refresh()->signingSecrets());
        $this->post(route('developers.endpoints.test', $endpoint->id))->assertSessionHas('success');
        $delivery = WebhookDelivery::sole();
        $delivery->update(['status' => 'failed', 'attempts' => 8, 'last_attempt_at' => now(), 'status_code' => 500]);

        $this->get(route('developers.index'))->assertInertia(fn ($page) => $page->where('endpoints.0.failed_today', 1)->where('deliveries.0.status', 'failed')->where('deliveries.0.type', 'webhook.test')
            ->missing('endpoints.0.secret'));
        $this->post(route('developers.deliveries.resend', $delivery->id));
        $this->assertSame(['pending', 0], [$delivery->refresh()->status, $delivery->attempts]);

        $this->patch(route('developers.endpoints.update', $endpoint->id), ['enabled' => false]);
        $this->assertFalse($endpoint->refresh()->enabled);
        $this->delete(route('developers.endpoints.destroy', $endpoint->id));
        $this->assertSame(0, WebhookEndpoint::count());
    }

    public function test_nobody_can_touch_another_customers_things(): void
    {
        $other = User::factory()->create();
        [$key] = $this->app->make(ApiKeys::class)->create($other, 'test', 'Theirs');
        $endpoint = $this->app->make(WebhookEndpoints::class)->create($other, 'test', ['url' => 'https://shop.example.com']);
        $delivery = $this->app->make(EventRecorder::class)->test($endpoint);
        ApiRequest::create(['request_id' => 'req_theirs', 'user_id' => $other->id, 'api_key_id' => $key->id, 'mode' => 'test', 'method' => 'GET', 'path' => '/v1/balance', 'status' => 200, 'ms' => 5, 'response_body' => '{}']);

        $this->delete(route('developers.keys.destroy', $key->id))->assertNotFound();
        $this->patch(route('developers.endpoints.update', $endpoint->id), ['enabled' => false])->assertNotFound();
        $this->delete(route('developers.endpoints.destroy', $endpoint->id))->assertNotFound();

        foreach (['secret', 'rotate', 'test'] as $action) {
            $this->post(route("developers.endpoints.{$action}", $endpoint->id))->assertNotFound();
        }

        $this->post(route('developers.deliveries.resend', $delivery->id))->assertNotFound();
        $this->get(route('developers.index', ['open' => 'req_theirs']))->assertInertia(fn ($page) => $page->has('keys', 0)->has('endpoints', 0)->has('deliveries', 0)->has('requests.data', 0)
            ->reloadOnly('opened', fn ($page) => $page->where('opened', null)));
    }

    public function test_the_request_log_can_be_narrowed_and_opened(): void
    {
        [$key] = $this->app->make(ApiKeys::class)->create($this->user, 'test', 'Laptop');

        foreach ([200, 422] as $status) {
            ApiRequest::create(['request_id' => "req_{$status}", 'user_id' => $this->user->id, 'api_key_id' => $key->id, 'mode' => 'test', 'method' => 'GET', 'path' => '/v1/balance', 'status' => $status, 'ms' => 5, 'response_body' => "{\"was\": {$status}}"]);
        }

        $this->get(route('developers.index'))->assertInertia(fn ($page) => $page->has('requests.data', 2)->missing('opened')->missing('requests.data.0.response_body'));
        $this->get(route('developers.index', ['errors' => 1, 'key' => $key->id, 'open' => 'req_422']))->assertInertia(fn ($page) => $page->has('requests.data', 1)
            ->reloadOnly('opened', fn ($page) => $page->where('opened.response_body', '{"was": 422}')));
    }

    public function test_admins_can_see_and_stop_a_customers_api_use(): void
    {
        [$key, $secret] = $this->app->make(ApiKeys::class)->create($this->user, 'live', 'Shop');
        $this->patch(route('admin.customers.api.update', $this->user), ['limit_lifted' => true])->assertUnauthorized();

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true, 'two_factor_secret' => encrypt('x'), 'two_factor_confirmed_at' => now()])->save();
        $this->flushSession();
        $this->actingAs($admin);

        $this->get(route('admin.customers.show', $this->user))->assertInertia(fn ($page) => $page->where('api.enabled', true)->where('api.keys.0.name', 'Shop')->where('api.keys.0.label', substr($secret, 0, 12).'…'.substr($secret, -4)));
        $this->patch(route('admin.customers.api.update', $this->user), ['enabled' => false, 'limit_lifted' => true]);
        $this->assertNotNull($this->user->refresh()->api_disabled_at);
        $this->assertNotNull($this->user->api_limit_lifted_at);
        $this->delete(route('admin.customers.api-keys.destroy', [$this->user, $key->id]));
        $this->assertNotNull($key->refresh()->revoked_at);
    }

    public static function names(): array
    {
        return [
            ['GTBank', true], ['gt bank', true], ['GTB Alert', true], ['UBA', true], ['UBA Info', true], ['UBAalert', true], ['0Pay', true], ['OPay NG', true], ['PalmPay', true], ['Pa1mPay', true],
            ['ZenithBank', true], ['ZENlTH', true], ['MTN Promo', true], ['windsms', true], ['W1ndSMS', true], ['CBN', true], ['FirstBank', true], ['F1rst Bank', true],
            ['Kadunafoods', false], ['BisiBakes', false], ['Cuba Cafe', false], ['Glow Skin', false], ['Shop Ay', false], ['GlobalTech', false], ['Topay Shop', false], ['Ninas Hair', false], ['Unity Faith', false], ['Visage', false], ['Alerts', false],
        ];
    }

    #[DataProvider('names')]
    public function test_names_that_look_like_a_brand_cannot_be_requested(string $name, bool $protected): void
    {
        $response = $this->post(route('sender-ids.store'), ['sender_id' => $name, 'purpose' => 'Offers']);
        $protected ? $response->assertSessionHasErrors('sender_id') : $response->assertSessionHasNoErrors();
        $this->assertSame($protected ? 0 : 1, SenderId::count());
    }

    public function test_an_admin_can_let_the_real_owner_have_their_name(): void
    {
        AppSettings::set(AppSettingsEnum::PROTECTED_NAMES, 'UBA, MTN');
        $this->assertNull(ProtectedNames::match('GTBank'));
        $this->assertSame('MTN', ProtectedNames::match('MTN'));
        AppSettings::set(AppSettingsEnum::PROTECTED_NAMES, '');
        $this->assertNull(ProtectedNames::match('MTN'));
    }

    public function test_the_docs_match_the_api(): void
    {
        $documented = collect(json_decode(file_get_contents(resource_path('docs/reference.json')), true))->flatMap(fn ($group) => $group['endpoints'])->map(fn ($one) => "{$one['method']} {$one['path']}")->sort()->values()->all();
        $routes = collect(Route::getRoutes())->filter(fn ($route) => str_starts_with((string) $route->getName(), 'api.'))->map(fn ($route) => $route->methods()[0].' '.substr($route->uri(), 6))->sort()->values()->all();
        $this->assertSame($routes, $documented, 'Run php artisan docs:build.');
    }

    public function test_the_docs_are_public_and_use_our_own_address(): void
    {
        auth()->logout();
        $this->get('/docs')->assertInertia(fn ($page) => $page->component('docs/show')->where('page', 'quickstart')->where('apiUrl', url('/api/v1')));
        $this->get('/docs/errors')->assertInertia(fn ($page) => $page->has('errors', count(ApiErrors::ALL)));
        $this->get('/docs/reference')->assertInertia(fn ($page) => $page->has('reference', 4));
        $this->get('/docs/nothing')->assertNotFound();

        foreach (['openapi.yaml', 'collection.json'] as $file) {
            $content = $this->get("/docs/{$file}")->assertOk()->getContent();
            $this->assertStringNotContainsString('windsms.example', $content);
            $this->assertTrue($file === 'openapi.yaml' || is_array(json_decode($content, true)['item']));
            $this->assertStringContainsString(str_replace('/', $file === 'openapi.yaml' ? '/' : '\/', url('/')), $content);
        }
    }
}
