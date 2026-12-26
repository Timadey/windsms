<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertStatus(200);
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), [
            'business_name' => "Bisi's Bakes",
            'name' => 'Test User',
            'phone' => '803 456 7890',
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', ['business_name' => "Bisi's Bakes", 'phone' => '08034567890']);
    }

    public function test_a_foreign_phone_number_is_refused(): void
    {
        $this->post(route('register.store'), [
            'business_name' => 'Shop', 'name' => 'Test User', 'phone' => '+44 7700 900123',
            'email' => 'test@example.com', 'password' => 'password',
        ])->assertSessionHasErrors('phone');

        $this->assertGuest();
    }
}
