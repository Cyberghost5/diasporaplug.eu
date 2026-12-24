<?php

namespace Tests\Feature\Auth;

use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/verify-email');

        $response->assertStatus(200);
    }

    public function test_email_can_be_verified(): void
    {
        $user = User::factory()->unverified()->create();

        Event::fake();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong-email')]
        );

        $this->actingAs($user)->get($verificationUrl);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_email_verification_notification_renders_with_diasporaplug_branding(): void
    {
        $user = User::factory()->create(['name' => 'Kofi Mensah', 'email' => 'kofi@example.com']);
        $notification = new \Illuminate\Auth\Notifications\VerifyEmail();
        $mail = $notification->toMail($user);
        $rendered = $mail->render();

        $this->assertStringContainsString('DIASPORA', $rendered);
        $this->assertStringContainsString('PLUG', $rendered);
        $this->assertStringContainsString('THE DIASPORA SERVICE CLUB', $rendered);
        $this->assertStringContainsString('Hello Kofi Mensah!', $rendered);
        $this->assertStringContainsString('Verify Email Address', $rendered);
        $this->assertStringContainsString('DiasporaPlug EU Team', $rendered);
        $this->assertStringNotContainsString('Laravel Logo', $rendered);
    }

    public function test_verify_email_page_includes_user_email_and_whatsapp_support_link(): void
    {
        PlatformSetting::set('whatsapp_direct_contact', '+33 6 98 76 54 32', 'contact');

        $user = User::factory()->unverified()->create([
            'email' => 'verifyme@example.com',
        ]);

        $this->actingAs($user)
            ->get('/verify-email')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/VerifyEmail')
                ->where('auth.user.email', 'verifyme@example.com')
                ->where('siteContact.whatsapp_direct_url', 'https://wa.me/33698765432')
            );
    }

    public function test_unverified_users_can_book_and_message_while_payouts_and_subscriptions_require_verification(): void
    {
        $client = User::factory()->unverified()->create([
            'role' => 'CLIENT',
            'email' => 'unverified.client@example.com',
        ]);

        $this->actingAs($client)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('auth.user.email_verified_at', null)
            );

        $this->actingAs($client)
            ->get('/bookings')
            ->assertOk();

        $this->actingAs($client)
            ->get('/messages')
            ->assertOk();

        $this->actingAs($client)
            ->get('/subscription')
            ->assertRedirect(route('verification.notice'));

        $artisan = User::factory()->unverified()->create([
            'role' => 'ARTISAN',
            'email' => 'unverified.artisan@example.com',
        ]);

        $this->actingAs($artisan)
            ->get('/artisan/onboarding')
            ->assertOk();

        $this->actingAs($artisan)
            ->get('/artisan/earnings')
            ->assertRedirect(route('verification.notice'));
    }
}
