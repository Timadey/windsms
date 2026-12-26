<?php

namespace Tests\Feature;

use App\Contracts\AiProviderInterface;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\Campaign;
use App\Models\CampaignDraft;
use App\Models\CampaignLog;
use App\Models\SenderId;
use App\Models\Subscriber;
use App\Models\Tag;
use App\Models\User;
use App\Services\Ai\CohereService;
use App\Services\MessageMixer;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Resources\Chat;
use OpenAI\Responses\Chat\CreateResponse;
use Tests\TestCase;

class CampaignDraftTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private const MESSAGE = 'Hi {name}, 10% off cakes this weekend. Call 08031234567.';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config(['sms.fake' => true]);
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 700);
        AppSettings::set(AppSettingsEnum::SHARED_SENDER_ID, 'WindSMS');
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_CORPORATE, 1200);
        $this->travelTo(now('Africa/Lagos')->setTime(12, 0));
        $this->actingAs($this->user = User::factory()->create(['name' => 'Bisi', 'phone' => '08039999999']));
        app(WalletService::class)->adjust($this->user, 100_000, 'Money');
        $this->actingAs($this->user->fresh());
    }

    private function draft(): CampaignDraft
    {
        return CampaignDraft::where('user_id', $this->user->id)->sole();
    }

    /** @return Tag[] two groups of four contacts, one of them in both */
    private function twoGroups(): array
    {
        $groups = Tag::factory(2)->sequence(['name' => 'Customers'], ['name' => 'VIP'])->create(['user_id' => $this->user->id])->all();

        foreach ([[0], [0], [0, 1], [1]] as $i => $in) {
            Subscriber::factory()->create(['user_id' => $this->user->id, 'name' => $i === 3 ? '' : "Person{$i}", 'phone_number' => "0803000000{$i}"])
                ->tags()->attach(array_map(fn ($g) => $groups[$g]->id, $in));
        }

        return $groups;
    }

    private function aiSays(string $text): void
    {
        config(['ai.default' => 'cohere', 'ai.providers.cohere' => ['api_key' => 'x', 'model' => 'm', 'base_url' => 'https://api.cohere.com/v2']]);
        Http::fake(['api.cohere.com/*' => Http::response(['message' => ['content' => [['text' => $text]]]])]);
    }

    public function test_a_campaign_is_written_step_by_step_and_sent_once(): void
    {
        [$customers, $vip] = $this->twoGroups();
        $who = ['recipient_type' => 'tags', 'tag_ids' => [$customers->id, $vip->id]];

        $this->postJson(route('campaigns.create.audience'), $who)->assertJson(['people' => 4, 'repeats' => 1, 'nameless' => 1]);
        $this->put(route('campaigns.create.who.save'), $who)->assertRedirect(route('campaigns.create.message'));
        $this->put(route('campaigns.create.message.save'), ['message' => self::MESSAGE, 'next' => 'review'])->assertRedirect(route('campaigns.create.review'));

        $this->get(route('campaigns.create.review'))->assertInertia(fn ($page) => $page
            ->where('people', 4)->where('nameless', 1)->where('quote.total_kobo', 2800)->where('shortfallKobo', 0)
            ->where('draft.name', 'Customers and VIP, '.now()->format('j M'))->where('movedTo', null));

        $this->post(route('campaigns.store'), ['quoted_kobo' => 2800])->assertRedirect(route('campaigns.sent', Campaign::sole()));
        $this->post(route('campaigns.store'), ['quoted_kobo' => 2800])->assertSessionHasErrors();
        $this->get(route('campaigns.sent', Campaign::sole()))->assertOk();

        $this->assertSame(1, Campaign::count());
        $this->assertSame(4, CampaignLog::where('status', 'sent')->count());
        $this->assertSame(0, CampaignDraft::count());
    }

    public function test_all_contacts_and_pasted_numbers(): void
    {
        $this->twoGroups();
        $this->put(route('campaigns.create.who.save'), ['recipient_type' => 'all'])->assertRedirect(route('campaigns.create.message'));
        $this->put(route('campaigns.create.message.save'), ['message' => 'Hello', 'next' => 'review']);
        $this->post(route('campaigns.store'))->assertSessionHasNoErrors();
        $this->assertSame(4, CampaignLog::count());

        $paste = "0803 123 4567, +234 802 123 4567\n08031234567 08051234567\n12345";
        $this->postJson(route('campaigns.create.audience'), ['recipient_type' => 'manual', 'numbers' => $paste])
            ->assertJson(['people' => 3, 'invalid' => ['12345'], 'typed_twice' => 1]);
        $this->put(route('campaigns.create.who.save'), ['recipient_type' => 'manual', 'numbers' => $paste]);
        $this->assertSame(['08031234567', '08021234567', '08051234567'], $this->draft()->get('phone_numbers'));

        $this->put(route('campaigns.create.who.save'), ['recipient_type' => 'manual', 'numbers' => 'none'])->assertSessionHasErrors('recipients');
        $foreign = Tag::factory()->create();
        $this->put(route('campaigns.create.who.save'), ['recipient_type' => 'tags', 'tag_ids' => [$foreign->id]])->assertSessionHasErrors('tag_ids.0');
    }

    public function test_only_faithful_versions_survive_the_mixer(): void
    {
        $long = 'Hello {name}, '.str_repeat('our cakes are lovely and ', 7).'10% off this weekend, 08031234567.';
        $this->aiSays("Here you go:\n```json\n".json_encode([
            '{name}, enjoy 10% off all our cakes this weekend. Ring 08031234567.',
            '{name}, 20% off cakes this weekend! Call 08031234567.',      // changed the offer
            'Hey, 10% off cakes this weekend. Call 08031234567.',          // lost the name
            '{Hi|Hey} {name}, 10% off cakes. Call 08031234567.',           // spintax
            self::MESSAGE,                                                 // unchanged
            $long,
        ])."\n```");

        $versions = app(MessageMixer::class)->mix(self::MESSAGE);

        $this->assertSame(['{name}, enjoy 10% off all our cakes this weekend. Ring 08031234567.', $long], array_column($versions, 'text'));
        $this->assertSame([true, false], array_column($versions, 'keep'));
    }

    public function test_versions_are_shared_out_and_priced_at_the_longest(): void
    {
        $this->put(route('campaigns.create.who.save'), ['recipient_type' => 'manual', 'numbers' => implode(',', array_map(fn ($i) => '080300000'.$i, range(10, 19)))]);
        $this->put(route('campaigns.create.message.save'), ['message' => 'Cakes are back', 'next' => 'mixer']);
        $long = str_repeat('Cakes! ', 30);
        $this->aiSays(json_encode(['Our cakes are back', 'Cake is here again', $long, 'Back again: cakes']));

        $this->post(route('campaigns.create.mix'))->assertSessionHasNoErrors();
        $this->put(route('campaigns.create.mixer.save'), ['keep' => [0, 1]])->assertRedirect(route('campaigns.create.review'));
        $this->get(route('campaigns.create.review'))->assertInertia(fn ($page) => $page->where('versions', 2)->where('quote.total_kobo', 7000));
        $this->put(route('campaigns.create.mixer.save'), ['keep' => [0, 2]]);
        $this->get(route('campaigns.create.review'))->assertInertia(fn ($page) => $page->where('quote.total_kobo', 14_000));

        $this->post(route('campaigns.store'))->assertSessionHasNoErrors();
        $this->assertSame([0 => 5, 1 => 5], CampaignLog::pluck('version')->countBy()->sortKeys()->all());
        // Held for the longest, charged for what each person got.
        $this->assertSame(10_500, $this->user->fresh()->wallet_held_kobo);

        foreach (CampaignLog::all() as $log) {
            $this->assertSame(['Our cakes are back', trim($long)][$log->version], $log->message_sent);
        }
    }

    public function test_editing_the_message_drops_the_old_versions(): void
    {
        CampaignDraft::create(['user_id' => $this->user->id, 'data' => [
            'recipient_type' => 'all', 'message' => 'Old', 'versions' => [['text' => 'Old one', 'keep' => true]],
        ]]);

        $this->put(route('campaigns.create.message.save'), ['message' => 'Old', 'next' => 'review']);
        $this->assertCount(1, $this->draft()->keptVersions());
        $this->put(route('campaigns.create.message.save'), ['message' => 'New', 'next' => 'review']);
        $this->assertCount(0, $this->draft()->keptVersions());
    }

    public function test_the_mixer_works_with_openai(): void
    {
        CampaignDraft::create(['user_id' => $this->user->id, 'data' => ['recipient_type' => 'all', 'message' => 'Hello']]);
        config(['ai.default' => 'openai', 'ai.providers.openai' => ['api_key' => 'x', 'model' => 'some-model']]);
        OpenAI::fake([CreateResponse::fake(['choices' => [['message' => ['content' => '["Good day"]']]]])]);

        $this->post(route('campaigns.create.mix'))->assertSessionHasNoErrors();

        OpenAI::assertSent(Chat::class, fn (string $method, array $sent) => $sent['model'] === 'some-model');
        $this->assertSame(['Good day'], $this->draft()->keptVersions());
    }

    public function test_the_mixer_says_when_the_ai_is_down(): void
    {
        CampaignDraft::create(['user_id' => $this->user->id, 'data' => ['recipient_type' => 'all', 'message' => 'Hello']]);
        config(['ai.default' => 'cohere', 'ai.providers.cohere' => ['api_key' => 'x', 'model' => 'm', 'base_url' => 'https://api.cohere.com/v2']]);
        Http::fake(['api.cohere.com/*' => Http::response('down', 500)]);

        $this->post(route('campaigns.create.mix'))->assertSessionHasErrors('mix');
        $this->assertInstanceOf(AiProviderInterface::class, app(CohereService::class));
    }

    public function test_a_short_balance_keeps_the_draft(): void
    {
        $this->put(route('campaigns.create.who.save'), ['recipient_type' => 'manual', 'numbers' => '08031234567']);
        $this->put(route('campaigns.create.message.save'), ['message' => 'Hello', 'next' => 'review']);
        app(WalletService::class)->hold($this->user->id, 99_500, 'Spent');
        $this->actingAs($this->user->fresh());

        $this->get(route('campaigns.create.review'))->assertInertia(fn ($page) => $page->where('shortfallKobo', 200));
        $this->post(route('campaigns.store'))->assertSessionHasErrors('balance');
        $this->assertSame(0, Campaign::count());
        $this->assertSame('Hello', $this->draft()->get('message'));
    }

    public function test_a_price_rise_since_the_review_stops_the_send(): void
    {
        $this->put(route('campaigns.create.who.save'), ['recipient_type' => 'manual', 'numbers' => '08031234567']);
        $this->put(route('campaigns.create.message.save'), ['message' => 'Hello', 'next' => 'review']);

        $this->post(route('campaigns.store'), ['quoted_kobo' => 699])->assertSessionHas('error');
        $this->assertSame(0, Campaign::count());
        $this->post(route('campaigns.store'), ['quoted_kobo' => 700])->assertSessionHasNoErrors();
        $this->assertSame(1, Campaign::count());
    }

    public function test_scheduling_and_quiet_hours(): void
    {
        $this->put(route('campaigns.create.who.save'), ['recipient_type' => 'manual', 'numbers' => '08031234567']);
        $this->put(route('campaigns.create.message.save'), ['message' => 'Hello', 'next' => 'review']);
        $tomorrow = now()->addDay();

        $this->put(route('campaigns.create.review.save'), ['dispatch_at' => now()->subHour()->format('Y-m-d\TH:i')])->assertSessionHasErrors('dispatch_at');
        $this->put(route('campaigns.create.review.save'), ['dispatch_at' => $tomorrow->copy()->setTime(21, 0)->format('Y-m-d\TH:i'), 'recurrence_type' => 'weekly'])->assertSessionHasNoErrors();
        $this->get(route('campaigns.create.review'))->assertInertia(fn ($page) => $page
            ->where('movedTo', $tomorrow->copy()->addDay()->setTime(8, 30)->startOfMinute()->toIso8601String()));

        $this->post(route('campaigns.store'))->assertSessionHasNoErrors();
        $campaign = Campaign::sole();
        $this->assertSame(['scheduled', true, 'weekly'], [$campaign->status, $campaign->is_recurring, $campaign->recurrence_type]);
        $this->assertSame(0, CampaignLog::count());
    }

    public function test_corporate_needs_an_approved_sender(): void
    {
        SenderId::factory()->create(['user_id' => $this->user->id, 'sender_id' => 'BISI', 'status' => 'approved', 'corporate_approved_at' => null]);
        $this->put(route('campaigns.create.who.save'), ['recipient_type' => 'manual', 'numbers' => '08031234567']);
        $this->get(route('campaigns.create.message'))->assertInertia(fn ($page) => $page->where('senderId', 'BISI'));
        $this->put(route('campaigns.create.message.save'), ['message' => 'Hello', 'sender_id' => 'BISI', 'next' => 'review']);
        $this->put(route('campaigns.create.review.save'), ['route' => 'corporate']);

        $this->get(route('campaigns.create.review'))->assertInertia(fn ($page) => $page->where('corporateSender', false)->where('draft.route', 'promotional'));

        SenderId::query()->update(['corporate_approved_at' => now()]);
        $this->put(route('campaigns.create.review.save'), ['route' => 'corporate']);
        $this->get(route('campaigns.create.review'))->assertInertia(fn ($page) => $page->where('quote.total_kobo', 1200));
    }

    public function test_a_test_message_goes_to_one_phone_and_is_charged(): void
    {
        $this->put(route('campaigns.create.who.save'), ['recipient_type' => 'all']);
        $this->put(route('campaigns.create.message.save'), ['message' => 'Hi {name}', 'next' => 'review']);

        $this->post(route('campaigns.create.test'), ['phone' => '123'])->assertSessionHasErrors('phone');
        $this->post(route('campaigns.create.test'), ['phone' => '0803 999 9999'])->assertSessionHas('success');

        $this->assertSame('Hi Bisi', CampaignLog::sole()->message_sent);
        $this->assertSame(700, $this->user->fresh()->wallet_held_kobo);
        $this->assertNotNull($this->draft());
    }

    public function test_other_people_cannot_see_the_sent_page(): void
    {
        $this->get(route('campaigns.sent', Campaign::factory()->create()))->assertForbidden();
    }
}
