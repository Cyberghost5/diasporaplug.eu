<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '+33 6 12 34 56 78',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertSame('+33612345678', $user->phone);
        $this->assertFalse($user->needsPhoneUpdate());
    }

    public function test_registration_requires_phone_number_with_country_code(): void
    {
        $this->post('/register', [
            'name' => 'Missing Phone User',
            'email' => 'missing-phone@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('phone');

        $this->post('/register', [
            'name' => 'No Code User',
            'email' => 'nocode@example.com',
            'phone' => '0612345678',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('phone');

        $this->assertDatabaseMissing('users', ['email' => 'nocode@example.com']);
    }

    public function test_client_registration_redirects_to_intended_url_when_set(): void
    {
        $response = $this->withSession(['url.intended' => '/bookings/checkout/1'])
            ->post('/register', [
                'name' => 'Returning Guest',
                'email' => 'intended@example.com',
                'phone' => '+33 6 12 34 56 79',
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/bookings/checkout/1');
    }
}
