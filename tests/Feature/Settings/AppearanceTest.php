<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppearanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_theme_can_be_chosen(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('appearance.edit'))->assertInertia(fn ($page) => $page->component('settings/appearance'));
        $this->from(route('appearance.edit'))->put(route('appearance.update'), ['appearance' => 'dark'])
            ->assertRedirect(route('appearance.edit'))
            ->assertPlainCookie('appearance', 'dark');
    }

    public function test_only_known_themes_are_saved(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('appearance.update'), ['appearance' => 'purple'])
            ->assertSessionHasErrors('appearance')
            ->assertCookieMissing('appearance');
    }

    public function test_every_page_starts_in_the_chosen_theme(): void
    {
        $this->get('/login')->assertSee('data-appearance="system"', false)->assertDontSee('class="dark"', false);

        foreach (['/login', '/no-such-page'] as $page) {
            $this->withUnencryptedCookie('appearance', 'dark')->get($page)->assertSee('data-appearance="dark" class="dark"', false);
            $this->withUnencryptedCookie('appearance', 'light')->get($page)->assertSee('data-appearance="light"', false)->assertDontSee('class="dark"', false);
        }

        $this->withUnencryptedCookie('appearance', '"><script>')->get('/login')->assertSee('data-appearance="system"', false);
    }
}
