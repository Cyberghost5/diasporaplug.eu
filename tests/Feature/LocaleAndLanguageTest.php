<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\User;
use App\Notifications\ArtisanKycApprovedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocaleAndLanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_auto_detects_language_from_geo_ip_headers(): void
    {
        $this->withHeaders(['CF-IPCountry' => 'FR'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'fr')
                ->where('localeMeta.isAuto', true)
                ->where('localeMeta.source', 'geo_ip')
                ->where('localeMeta.countryCode', 'FR')
            );

        $this->flushHeaders()
            ->withHeaders(['X-Country-Code' => 'DE'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'de')
                ->where('localeMeta.isAuto', true)
                ->where('localeMeta.source', 'geo_ip')
                ->where('localeMeta.countryCode', 'DE')
            );

        $this->flushHeaders()
            ->withHeaders(['X-Vercel-IP-Country' => 'NL'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'nl')
                ->where('localeMeta.isAuto', true)
                ->where('localeMeta.source', 'geo_ip')
                ->where('localeMeta.countryCode', 'NL')
            );
    }

    public function test_falls_back_to_browser_accept_language_when_geo_ip_missing(): void
    {
        $this->withHeaders(['Accept-Language' => 'fr-FR,fr;q=0.9,en;q=0.8'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'fr')
                ->where('localeMeta.isAuto', true)
                ->where('localeMeta.source', 'browser')
            );
    }

    public function test_guest_can_switch_language_and_persist_preference(): void
    {
        $response = $this->withHeaders(['CF-IPCountry' => 'FR'])
            ->from('/')
            ->post('/locale', ['locale' => 'es']);

        $response->assertRedirect('/');
        $response->assertSessionHas('locale', 'es');
        $response->assertCookie('dp_locale', 'es');

        $this->withHeaders(['CF-IPCountry' => 'FR'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'es')
                ->where('localeMeta.isAuto', false)
            );
    }

    public function test_authenticated_user_can_switch_and_reset_to_location_detection(): void
    {
        $user = User::factory()->create([
            'preferred_locale' => null,
        ]);

        // Explicitly switch to Portuguese despite DE header
        $response = $this->actingAs($user)
            ->withHeaders(['CF-IPCountry' => 'DE'])
            ->from('/dashboard')
            ->post('/locale', ['locale' => 'pt']);

        $response->assertRedirect('/dashboard');
        $user->refresh();
        $this->assertSame('pt', $user->preferred_locale);

        $this->actingAs($user)
            ->withHeaders(['CF-IPCountry' => 'DE'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'pt')
                ->where('localeMeta.isAuto', false)
                ->where('localeMeta.source', 'profile')
            );

        // Reset back to auto-detect from location
        $resetResponse = $this->actingAs($user)
            ->withHeaders(['CF-IPCountry' => 'DE'])
            ->from('/dashboard')
            ->post('/locale', ['locale' => 'auto']);

        $resetResponse->assertRedirect('/dashboard');
        $resetResponse->assertCookieExpired('dp_locale');

        $user->refresh();
        $this->assertNull($user->preferred_locale);

        $this->actingAs($user)
            ->withHeaders(['CF-IPCountry' => 'DE'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'de')
                ->where('localeMeta.isAuto', true)
                ->where('localeMeta.source', 'geo_ip')
            );
    }

    public function test_registration_persists_explicit_or_location_detected_locale(): void
    {
        $this->post('/register', [
            'name' => 'Marie Dupont',
            'email' => 'marie@example.com',
            'phone' => '+33612345678',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'CLIENT',
            'preferred_currency' => 'EUR',
            'preferred_locale' => 'fr',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'marie@example.com',
            'preferred_locale' => 'fr',
        ]);

        auth()->logout();
        session()->invalidate();
        session()->regenerateToken();

        // Artisan omitting explicit preferred_locale falls back to city detection (Berlin -> de)
        $this->post('/register', [
            'name' => 'Hans Weber',
            'email' => 'hans@example.com',
            'phone' => '+4915123456789',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'ARTISAN',
            'business_name' => 'Berlin Tailors',
            'city' => 'Berlin',
            'preferred_currency' => 'EUR',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'hans@example.com',
            'preferred_locale' => 'de',
        ]);
    }

    public function test_profile_settings_can_update_and_clear_preferred_locale(): void
    {
        $user = User::factory()->create([
            'preferred_locale' => 'en',
        ]);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'preferred_locale' => 'nl',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame('nl', $user->fresh()->preferred_locale);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'preferred_locale' => '',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNull($user->fresh()->preferred_locale);
    }

    public function test_kyc_notification_emails_respect_user_preferred_locale(): void
    {
        $frArtisan = User::factory()->create([
            'role' => 'ARTISAN',
            'preferred_locale' => 'fr',
        ]);

        $profile = ArtisanProfile::create([
            'user_id' => $frArtisan->id,
            'business_name' => 'Saveurs dAfrique Paris',
            'slug' => 'saveurs-dafrique-paris-test',
            'city' => 'Paris',
            'country' => 'France',
            'kyc_status' => 'APPROVED',
        ]);

        $this->assertSame('fr', $frArtisan->preferredLocale());

        app()->setLocale($frArtisan->preferredLocale());
        $mail = (new ArtisanKycApprovedNotification($profile))->toMail($frArtisan);

        $this->assertStringContainsString('Vérification KYC approuvée', $mail->subject);
        $this->assertStringContainsString('Félicitations', $mail->greeting);
    }

    public function test_italian_locale_is_supported_across_geo_ip_browser_switch_and_notifications(): void
    {
        $this->withHeaders(['CF-IPCountry' => 'IT'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'it')
                ->where('localeMeta.isAuto', true)
                ->where('localeMeta.source', 'geo_ip')
                ->where('localeMeta.countryCode', 'IT')
            );

        $this->flushHeaders()
            ->withHeaders(['Accept-Language' => 'it-IT,it;q=0.9,en;q=0.8'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'it')
                ->where('localeMeta.source', 'browser')
            );

        $user = User::factory()->create([
            'role' => 'ARTISAN',
            'preferred_locale' => null,
        ]);

        $this->actingAs($user)
            ->from('/dashboard')
            ->post('/locale', ['locale' => 'it'])
            ->assertRedirect('/dashboard');

        $this->assertSame('it', $user->fresh()->preferred_locale);

        $profile = ArtisanProfile::create([
            'user_id' => $user->id,
            'business_name' => 'Bottega Milano',
            'slug' => 'bottega-milano-test',
            'city' => 'Milan',
            'country' => 'Italy',
            'kyc_status' => 'APPROVED',
        ]);

        $this->assertSame('it', \App\Services\LocaleService::localeForCity('Milan'));

        app()->setLocale($user->fresh()->preferredLocale());
        $mail = (new ArtisanKycApprovedNotification($profile))->toMail($user);

        $this->assertStringContainsString('Verifica KYC approvata', $mail->subject);
        $this->assertStringContainsString('Congratulazioni', $mail->greeting);
    }
}
