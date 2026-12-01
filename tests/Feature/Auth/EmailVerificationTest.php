<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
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
}
