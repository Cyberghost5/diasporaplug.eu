<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SocialLinksTierTest extends TestCase
{
    use RefreshDatabase;

    private function createArtisan(?string $tier = null, string $status = 'ACTIVE'): array
    {
        $user = User::factory()->create([
            'role' => 'ARTISAN',
            'email_verified_at' => now(),
        ]);

        $profile = ArtisanProfile::create([
            'user_id' => $user->id,
            'business_name' => 'Test Creative Studio',
            'slug' => 'test-creative-studio-' . $user->id,
            'business_type' => 'MOBILE_ARTISAN',
            'bio' => 'Experienced specialist serving clients across Europe.',
            'city' => 'Paris',
            'country' => 'France',
            'country_code' => 'FR',
            'service_radius_km' => 25,
            'hourly_rate' => 45,
            'member_discount_rate' => 45,
            'currency' => 'EUR',
            'kyc_status' => 'APPROVED',
            'is_active' => true,
        ]);

        if ($tier !== null) {
            Subscription::create([
                'user_id' => $user->id,
                'tier' => $tier,
                'region' => 'EUR',
                'gateway' => 'STRIPE',
                'stripe_subscription_id' => 'sub_' . $user->id . '_' . $tier,
                'stripe_price_id' => strtolower($tier) . '_monthly_eur',
                'plan_interval' => 'MONTHLY',
                'status' => $status,
                'current_period_end' => now()->addMonth(),
            ]);
        }

        return [$user, $profile];
    }

    private function baseBusinessPayload(ArtisanProfile $profile, array $overrides = []): array
    {
        return array_merge([
            'business_name' => $profile->business_name,
            'business_type' => $profile->business_type,
            'bio' => $profile->bio,
            'city' => $profile->city,
            'country' => $profile->country,
            'country_code' => $profile->country_code,
            'service_radius_km' => 25,
            'hourly_rate' => 45,
            'years_active' => 3,
            'response_time' => '< 30 mins',
            'languages' => 'English, French',
        ], $overrides);
    }

    public function test_normal_free_artisan_cannot_save_or_display_social_links(): void
    {
        [$user, $profile] = $this->createArtisan(null);

        $this->actingAs($user)
            ->get(route('artisan.business.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Artisan/EditBusiness')
                ->where('profile.max_social_links', 0)
            );

        // Attempting to submit any social link on Free/Normal tier is rejected
        $this->actingAs($user)
            ->post(route('artisan.business.update'), $this->baseBusinessPayload($profile, [
                'social_links' => ['https://instagram.com/mybusiness'],
            ]))
            ->assertSessionHasErrors('social_links');

        $this->assertSame([], $profile->fresh()->visibleSocialLinks());

        // Public storefront exposes empty social_links
        $this->get(route('artisan.show', $profile->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ArtisanProfile')
                ->where('artisan.social_links', [])
            );
    }

    public function test_standard_artisan_can_add_only_one_social_or_website_link(): void
    {
        [$user, $profile] = $this->createArtisan(Subscription::TIER_STANDARD_VENDOR);

        $this->actingAs($user)
            ->get(route('artisan.business.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.max_social_links', 1)
            );

        // 1 link without scheme gets https:// auto-prepended and saved cleanly
        $this->actingAs($user)
            ->post(route('artisan.business.update'), $this->baseBusinessPayload($profile, [
                'social_links' => ['instagram.com/dj_standard'],
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame(
            ['https://instagram.com/dj_standard'],
            $profile->fresh()->visibleSocialLinks()
        );

        // Public storefront displays the 1 link
        $this->get(route('artisan.show', $profile->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('artisan.social_links', ['https://instagram.com/dj_standard'])
            );

        // Adding a 2nd link on Standard is rejected
        $this->actingAs($user)
            ->post(route('artisan.business.update'), $this->baseBusinessPayload($profile, [
                'social_links' => [
                    'https://instagram.com/dj_standard',
                    'https://tiktok.com/@dj_standard',
                ],
            ]))
            ->assertSessionHasErrors('social_links');
    }

    public function test_pro_artisan_can_add_three_or_more_links_and_validates_urls(): void
    {
        [$user, $profile] = $this->createArtisan(Subscription::TIER_PRO_BUSINESS);

        $this->actingAs($user)
            ->get(route('artisan.business.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.max_social_links', 5)
            );

        // Pro can add 4 links (meeting >= 3 requirement cleanly, up to 5)
        $submittedLinks = [
            'https://instagram.com/dj_academy',
            'tiktok.com/@dj_academy',
            'https://youtube.com/@djacademy',
            'https://djacademy.eu',
        ];

        $this->actingAs($user)
            ->post(route('artisan.business.update'), $this->baseBusinessPayload($profile, [
                'social_links' => $submittedLinks,
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $expected = [
            'https://instagram.com/dj_academy',
            'https://tiktok.com/@dj_academy',
            'https://youtube.com/@djacademy',
            'https://djacademy.eu',
        ];

        $this->assertSame($expected, $profile->fresh()->visibleSocialLinks());

        $this->get(route('artisan.show', $profile->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('artisan.social_links', $expected)
            );

        // Rejects dangerous schemes and >5 links
        $this->actingAs($user)
            ->post(route('artisan.business.update'), $this->baseBusinessPayload($profile, [
                'social_links' => ['javascript:alert(1)'],
            ]))
            ->assertSessionHasErrors('social_links');

        $this->actingAs($user)
            ->post(route('artisan.business.update'), $this->baseBusinessPayload($profile, [
                'social_links' => [
                    'https://a.com',
                    'https://b.com',
                    'https://c.com',
                    'https://d.com',
                    'https://e.com',
                    'https://f.com',
                ],
            ]))
            ->assertSessionHasErrors('social_links');
    }

    public function test_downgrading_or_canceling_caps_storefront_links_without_losing_stored_urls(): void
    {
        [$user, $profile] = $this->createArtisan(Subscription::TIER_PRO_BUSINESS);

        $links = [
            'https://instagram.com/pro_chef',
            'https://tiktok.com/@pro_chef',
            'https://prochef.eu',
        ];

        $profile->update(['social_links' => $links]);

        // Active Pro sees all 3 links
        $this->assertSame($links, $profile->fresh()->visibleSocialLinks());

        // Downgrade to Standard -> only 1 link visible on storefront
        $sub = $user->subscriptions()->firstOrFail();
        $sub->update(['tier' => Subscription::TIER_STANDARD_VENDOR]);
        $this->assertSame([$links[0]], $profile->fresh()->visibleSocialLinks());

        // Cancel subscription (Normal/Free) -> 0 links visible on storefront, DB data preserved
        $sub->update(['status' => 'CANCELED', 'current_period_end' => now()->subDay()]);
        $this->assertSame([], $profile->fresh()->visibleSocialLinks());
        $this->assertSame($links, $profile->fresh()->normalizedSocialLinks());

        // Updating bio while Free (omitting social_links) preserves stored links
        $this->actingAs($user)
            ->post(route('artisan.business.update'), $this->baseBusinessPayload($profile, [
                'bio' => 'Updated bio while on normal plan.',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame($links, $profile->fresh()->normalizedSocialLinks());
        $this->assertSame([], $profile->fresh()->visibleSocialLinks());
    }
}
