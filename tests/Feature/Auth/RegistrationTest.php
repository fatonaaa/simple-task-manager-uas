<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_redirects_to_login_when_registration_is_disabled(): void
    {
        $response = $this->get('/register');

        $response->assertRedirect(route('login'))
            ->assertSessionHas(
                'status',
                'Registration is disabled on this server.'
            );
    }

    public function test_new_users_cannot_register_when_registration_is_disabled(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertStatus(405);

        $this->assertGuest();
    }
}
