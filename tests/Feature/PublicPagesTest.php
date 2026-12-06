<?php

namespace Tests\Feature;

use Database\Seeders\CategorySeeder;
use Database\Seeders\ArtisanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Inertia\Testing\AssertableInertia as Assert;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
        $this->seed(ArtisanSeeder::class);
    }

    public function test_homepage_can_be_rendered(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('categories')
            ->has('featuredArtisans')
            ->has('waitlistCount')
        );
    }

    public function test_explore_page_can_be_rendered(): void
    {
        $response = $this->get('/explore');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Explore')
            ->has('categories')
            ->has('artisans')
        );
    }

    public function test_explore_with_filters(): void
    {
        $response = $this->get('/explore?category=cooks&city=Paris');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Explore')
            ->where('currentFilter.category', 'cooks')
            ->where('currentFilter.city', 'Paris')
        );
    }

    public function test_artisan_profile_can_be_rendered(): void
    {
        \App\Models\PlatformSetting::set('client_booking_fee_percent', '12');

        $profile = \App\Models\ArtisanProfile::where('slug', 'kofi-mensah-chef')->firstOrFail();

        $response = $this->get('/artisans/kofi-mensah-chef');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('ArtisanProfile')
            ->has('artisan')
            ->where('artisan.user_id', $profile->user_id)
            ->has('reviews')
            ->where('clientBookingFeePercent', 12)
            ->where('isBookingFeeWaived', false)
        );
    }

    public function test_pricing_page_can_be_rendered(): void
    {
        $response = $this->get('/pricing');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Pricing')
        );
    }

    public function test_how_it_works_page_can_be_rendered(): void
    {
        $response = $this->get('/how-it-works');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('HowItWorks')
        );
    }

    public function test_legal_pages_can_be_rendered(): void
    {
        $this->get('/privacy')->assertStatus(200);
        $this->get('/terms')->assertStatus(200);
        $this->get('/cookies')->assertStatus(200);
    }

    public function test_become_an_artisan_application_page_can_be_rendered(): void
    {
        $response = $this->get('/become-an-artisan');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Artisan/Apply')
            ->has('categories')
        );
    }

    public function test_waitlist_submission_api(): void
    {
        $response = $this->postJson('/waitlist', [
            'email' => 'waitlist_api_test@example.com',
            'city' => 'Amsterdam',
            'role_interest' => 'CLIENT',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'coupon' => 'WAITLIST30',
        ]);

        $this->assertDatabaseHas('waitlist_entries', [
            'email' => 'waitlist_api_test@example.com',
            'city' => 'Amsterdam',
        ]);
    }

    public function test_unverified_kyc_artisans_never_show_in_explore_or_public_profile(): void
    {
        foreach (['NOT_SUBMITTED', 'PENDING', 'REJECTED'] as $status) {
            $user = \App\Models\User::factory()->create([
                'name' => "Unverified {$status}",
                'role' => 'ARTISAN',
            ]);
            $profile = \App\Models\ArtisanProfile::create([
                'user_id' => $user->id,
                'business_name' => "Hidden {$status} Studio",
                'slug' => 'hidden-' . strtolower($status) . '-' . uniqid(),
                'city' => 'Paris',
                'country' => 'France',
                'country_code' => 'FR',
                'currency' => 'EUR',
                'kyc_status' => $status,
                'is_active' => true,
                'is_featured' => true,
            ]);

            $this->get('/explore')
                ->assertStatus(200)
                ->assertInertia(fn (Assert $page) => $page
                    ->where('artisans', fn ($artisans) => collect($artisans)->where('id', $profile->id)->isEmpty())
                );

            $this->get('/')
                ->assertStatus(200)
                ->assertInertia(fn (Assert $page) => $page
                    ->where('featuredArtisans', fn ($artisans) => collect($artisans)->where('id', $profile->id)->isEmpty())
                );

            $this->get("/artisans/{$profile->slug}")->assertStatus(404);
        }
    }

    public function test_admin_disallowed_or_suspended_artisan_is_hidden_from_explore_and_public_profile(): void
    {
        $hiddenProfile = \App\Models\ArtisanProfile::where('slug', 'kofi-mensah-chef')->firstOrFail();
        $hiddenProfile->update(['is_active' => false]);

        $this->get('/explore')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('artisans', fn ($artisans) => collect($artisans)->where('id', $hiddenProfile->id)->isEmpty())
            );

        $this->get("/artisans/{$hiddenProfile->slug}")->assertStatus(404);

        // Re-enable directory visibility, but suspend user account -> still hidden
        $hiddenProfile->update(['is_active' => true]);
        $hiddenProfile->user->update(['is_suspended' => true]);

        $this->get('/explore')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('artisans', fn ($artisans) => collect($artisans)->where('id', $hiddenProfile->id)->isEmpty())
            );

        $this->get("/artisans/{$hiddenProfile->slug}")->assertStatus(404);
    }

    public function test_homepage_uses_real_live_counts_without_mock_inflation(): void
    {
        $realTotal = \App\Models\User::count() + \App\Models\WaitlistEntry::count();
        $emptyCat = \App\Models\Category::where('is_active', true)
            ->whereDoesntHave('services')
            ->first();

        $this->get('/')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('waitlistCount', $realTotal)
                ->when($emptyCat !== null, fn ($p) => $p->where(
                    'categories',
                    fn ($cats) => (collect($cats)->firstWhere('id', $emptyCat->id)['artisan_count'] ?? null) === 0
                ))
            );

        $waitlistRes = $this->postJson('/waitlist', [
            'email' => 'real_counter_test@example.com',
            'city' => 'Berlin',
            'role_interest' => 'CLIENT',
        ]);

        $waitlistRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'queue_position' => \App\Models\WaitlistEntry::count(),
            ]);
    }
}
