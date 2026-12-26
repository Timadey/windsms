<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_and_forbidden_pages_are_branded(): void
    {
        $this->get('/nope')->assertNotFound()->assertInertia(fn ($page) => $page->component('error')->where('status', 404));

        $this->actingAs(User::factory()->create())->get(route('campaigns.show', Campaign::factory()->create()))
            ->assertForbidden()->assertInertia(fn ($page) => $page->component('error')->where('status', 403));
    }

    public function test_server_errors_are_branded_only_without_debug(): void
    {
        Route::get('/_boom', fn () => throw new \RuntimeException('secret detail'));

        config(['app.debug' => false]);
        $this->get('/_boom')->assertStatus(500)->assertDontSee('secret detail')
            ->assertInertia(fn ($page) => $page->component('error')->where('status', 500));
    }

    public function test_api_and_json_errors_stay_json(): void
    {
        $this->getJson('/nope')->assertNotFound()->assertHeader('content-type', 'application/json');
        $this->assertStringNotContainsString('data-page', $this->get('/api/v1/nope')->assertNotFound()->content());
    }
}
