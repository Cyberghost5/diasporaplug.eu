<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_redirect_fails_gracefully_when_not_configured(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        $response = $this->get('/auth/google/redirect');

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }

    public function test_google_redirect_stores_role_and_redirects_to_google(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);

        $response = $this->get('/auth/google/redirect?role=ARTISAN&business_name=Chef+Amina&city=Paris');

        $response->assertRedirect();
        $this->assertStringContainsString('accounts.google.com', $response->headers->get('Location'));
        $this->assertEquals('ARTISAN', session('google_oauth_role'));
        $this->assertEquals('Chef Amina', session('google_oauth_business_name'));
    }

    public function test_google_callback_creates_and_verifies_new_client_user(): void
    {
        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-uid-123');
        $socialiteUser->shouldReceive('getName')->andReturn('Zainab Bello');
        $socialiteUser->shouldReceive('getEmail')->andReturn('zainab@example.com');
        $socialiteUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/a/avatar');

        Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
        Socialite::shouldReceive('user')->andReturn($socialiteUser);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();

        $user = User::where('email', 'zainab@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('GOOGLE', $user->oauth_provider);
        $this->assertEquals('google-uid-123', $user->oauth_id);
        $this->assertEquals('CLIENT', $user->role);
        $this->assertEquals('EUR', $user->preferred_currency);
        $this->assertEquals('https://lh3.googleusercontent.com/a/avatar', $user->avatar_url);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_google_callback_creates_artisan_profile_and_redirects_to_onboarding(): void
    {
        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-uid-456');
        $socialiteUser->shouldReceive('getName')->andReturn('Chef Kwame');
        $socialiteUser->shouldReceive('getEmail')->andReturn('kwame@example.com');
        $socialiteUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/a/kwame');

        Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
        Socialite::shouldReceive('user')->andReturn($socialiteUser);

        $response = $this->withSession([
            'google_oauth_role' => 'ARTISAN',
            'google_oauth_business_name' => 'Kwame Kitchen Berlin',
            'google_oauth_city' => 'Berlin',
        ])->get('/auth/google/callback');

        $response->assertRedirect(route('artisan.onboarding'));
        $this->assertAuthenticated();

        $user = User::where('email', 'kwame@example.com')->first();
        $this->assertEquals('ARTISAN', $user->role);
        $this->assertNotNull($user->artisanProfile);
        $this->assertEquals('Kwame Kitchen Berlin', $user->artisanProfile->business_name);
        $this->assertEquals('Berlin', $user->artisanProfile->city);
        $this->assertEquals('EUR', $user->artisanProfile->currency);
    }

    public function test_google_callback_links_existing_user_and_blocks_suspended(): void
    {
        $existing = User::factory()->create([
            'email' => 'existing@example.com',
            'role' => 'CLIENT',
            'is_suspended' => false,
        ]);

        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-uid-789');
        $socialiteUser->shouldReceive('getName')->andReturn('Existing User');
        $socialiteUser->shouldReceive('getEmail')->andReturn('existing@example.com');
        $socialiteUser->shouldReceive('getAvatar')->andReturn(null);

        Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
        Socialite::shouldReceive('user')->andReturn($socialiteUser);

        $response = $this->get('/auth/google/callback');
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($existing);
        $this->assertEquals('GOOGLE', $existing->fresh()->oauth_provider);

        // Suspended account check
        auth()->logout();
        $existing->update(['is_suspended' => true]);

        $responseSuspended = $this->get('/auth/google/callback');
        $responseSuspended->assertRedirect(route('login'));
        $responseSuspended->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
