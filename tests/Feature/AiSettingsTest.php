<?php

namespace Tests\Feature;

use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\User;
use App\Services\Ai\AiServiceManager;
use App\Services\Ai\AiSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config([
            'ai.default' => 'cohere',
            'ai.providers.cohere' => ['api_key' => 'env-cohere', 'model' => 'env-model', 'base_url' => 'https://api.cohere.com/v2'],
            'ai.providers.openai' => ['api_key' => '', 'model' => 'gpt'],
            'ai.providers.gemini' => ['api_key' => null, 'model' => 'gem'],
        ]);
        $this->actingAs(User::factory()->create(['is_admin' => true, 'two_factor_confirmed_at' => now()]));
    }

    private function saveSettings(array $values, bool $clear = false)
    {
        return $this->post(route('admin.settings.update'), ['settings' => collect($values)
            ->map(fn ($value, $key) => ['key' => $key, 'value' => $value] + ($clear ? ['clear' => true] : []))->values()->all()]);
    }

    public function test_the_environment_is_used_until_an_admin_fills_something_in(): void
    {
        $this->assertSame(['cohere', 'env-cohere', 'env-model'], [AiSettings::provider(), AiSettings::key('cohere'), AiSettings::model('cohere')]);

        $this->saveSettings(['cohere_api_key' => 'saved-key', 'cohere_model' => null])->assertSessionHasNoErrors();
        $this->assertSame(['saved-key', 'env-model'], [AiSettings::key('cohere'), AiSettings::model('cohere')]);

        // Blank keeps a saved key; removing it goes back to the environment.
        $this->saveSettings(['cohere_api_key' => '', 'cohere_model' => 'my-model']);
        $this->assertSame(['saved-key', 'my-model'], [AiSettings::key('cohere'), AiSettings::model('cohere')]);
        $this->saveSettings(['cohere_api_key' => ''], clear: true);
        $this->assertSame('env-cohere', AiSettings::key('cohere'));
    }

    public function test_the_chosen_provider_is_called_with_the_saved_key_and_model(): void
    {
        Http::fake([
            'api.cohere.com/*' => Http::response(['message' => ['content' => [['type' => 'thinking', 'thinking' => 'Hmm'], ['type' => 'text', 'text' => 'Hi']]]]),
            'generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Hey']]]]]]),
        ]);

        $this->saveSettings(['cohere_api_key' => 'saved-key', 'cohere_model' => 'my-model']);
        $this->assertSame('Hi', (new AiServiceManager)->complete('a', 'b'));
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer saved-key') && $request['model'] === 'my-model');

        $this->saveSettings(['ai_provider' => 'gemini', 'gemini_api_key' => 'g-key', 'gemini_model' => 'gem-2']);
        $this->assertSame('Hey', (new AiServiceManager)->complete('a', 'b'));
        Http::assertSent(fn ($request) => $request->hasHeader('x-goog-api-key', 'g-key') && str_ends_with($request->url(), '/models/gem-2:generateContent'));
    }

    public function test_keys_are_encrypted_and_never_shown(): void
    {
        $this->saveSettings(['openai_api_key' => 'sk-very-secret']);

        $this->assertStringNotContainsString('sk-very-secret', DB::table('settings')->where('key', 'openai_api_key')->value('value'));
        $this->get(route('admin.settings.index'))->assertDontSee('sk-very-secret')->assertDontSee('env-cohere')
            ->assertInertia(fn ($page) => $page->where('settings.openai_api_key', '')
                ->where('ai.environmentProvider', 'cohere')
                ->where('ai.providers.openai.key', 'saved')
                ->where('ai.providers.cohere.key', 'environment')
                ->where('ai.providers.gemini.key', 'missing'));
    }

    public function test_bad_values_are_refused_and_customers_cannot_change_them(): void
    {
        foreach (['ai_provider' => 'other', 'gemini_model' => '../../x', 'openai_api_key' => 'two words'] as $key => $value) {
            $this->saveSettings([$key => $value])->assertSessionHasErrors('settings.0.value');
        }

        $this->flushSession();
        $this->actingAs(User::factory()->create());
        $this->saveSettings(['openai_api_key' => 'mine']);
        $this->assertSame('', AppSettings::get(AppSettingsEnum::OPENAI_API_KEY));
    }
}
