<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\SenderId;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $this->actingAs($user = User::factory()->create());

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_the_setup_steps_and_this_months_figures(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn ($page) => $page
            ->where('setup', ['wallet' => false, 'contacts' => false, 'sender_id' => null])
            ->where('month', ['sent' => 0, 'delivered_percent' => null])
            ->has('campaigns', 0));

        app(WalletService::class)->adjust($user, 1000, 'Test money');
        Subscriber::factory()->create(['user_id' => $user->id]);
        SenderId::factory()->create(['user_id' => $user->id, 'status' => 'pending']);
        $campaign = Campaign::factory()->create(['user_id' => $user->id, 'status' => 'completed', 'completed_at' => now(), 'sent_count' => 4, 'is_recurring' => false, 'sender_id' => null]);

        foreach (['delivered', 'delivered', 'delivered', 'undelivered'] as $i => $status) {
            $campaign->logs()->create(['user_id' => $user->id, 'phone_number' => "0803000000{$i}", 'message_sent' => 'Hi', 'status' => 'sent', 'delivery_status' => $status, 'sent_at' => now()]);
        }

        $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
            ->where('setup', ['wallet' => true, 'contacts' => true, 'sender_id' => 'pending'])
            ->where('month', ['sent' => 4, 'delivered_percent' => 75])
            ->where('campaigns.0.stage', 'done'));
    }
}
