<?php

namespace App\Http\Controllers;

use App\Models\ArtisanProfile;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\Review;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Notifications\SupportContactMessageNotification;
use App\Support\LocationCoordinates;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class PublicPageController extends Controller
{
    /**
     * Homepage.
     */
    public function home(Request $request): Response
    {
        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function ($cat) {
                return [
                    'id' => $cat->id,
                    'slug' => $cat->slug,
                    'name' => $cat->name,
                    'tagline' => $cat->tagline,
                    'icon' => $cat->icon,
                    'starting_price' => $cat->starting_price,
                    'artisan_count' => ArtisanProfile::publiclyVisible()
                        ->whereHas('services', fn($q) => $q->where('category_id', $cat->id))
                        ->count(),
                ];
            });

        $featuredArtisans = ArtisanProfile::with(['user.subscriptions', 'services.category'])
            ->publiclyVisible()
            ->where('is_featured', true)
            ->orderByDesc('average_rating')
            ->limit(4)
            ->get();

        if ($featuredArtisans->isEmpty()) {
            $featuredArtisans = ArtisanProfile::with(['user.subscriptions', 'services.category'])
                ->publiclyVisible()
                ->orderByDesc('average_rating')
                ->limit(4)
                ->get();
        }

        $featuredArtisans = $featuredArtisans->map(fn ($p) => $this->formatArtisanProfile($p));

        $waitlistCount = User::count() + WaitlistEntry::count();
        $totalReviews = Review::count();
        $avgRaw = $totalReviews > 0
            ? Review::avg('rating')
            : ArtisanProfile::publiclyVisible()->where('total_reviews', '>', 0)->avg('average_rating');
        $averageRating = $avgRaw ? round((float) $avgRaw, 2) : null;

        $recentMembers = User::where('is_suspended', false)
            ->latest()
            ->limit(4)
            ->get()
            ->map(fn ($u) => [
                'name' => $u->name,
                'avatar_url' => $u->avatar_url,
            ]);

        return Inertia::render('Welcome', [
            'categories' => $categories,
            'featuredArtisans' => $featuredArtisans,
            'waitlistCount' => $waitlistCount,
            'averageRating' => $averageRating,
            'totalReviews' => $totalReviews,
            'recentMembers' => $recentMembers,
            'canLogin' => true,
            'canRegister' => true,
        ]);
    }

    /**
     * Explore Directory.
     */
    public function explore(Request $request): Response
    {
        $selectedCategory = $request->query('category', 'all');
        $queryCity = $request->query('city', '');
        $minRating = (float) $request->query('min_rating', 0);
        $selectedCountry = (string) $request->query('country', 'all');
        $selectedFulfillment = (string) $request->query('fulfillment', 'all');
        $selectedTier = (string) $request->query('tier', 'all');

        $query = ArtisanProfile::with(['user.subscriptions', 'services.category'])
            ->publiclyVisible()
            ->when(Auth::id(), fn ($q, $viewerId) => $q->where('user_id', '!=', $viewerId));

        if ($selectedCategory && $selectedCategory !== 'all') {
            $query->whereHas('services.category', function ($q) use ($selectedCategory) {
                $q->where('slug', $selectedCategory);
            });
        }

        if (!empty($queryCity)) {
            $query->where(function ($q) use ($queryCity) {
                $q->where('city', 'like', "%{$queryCity}%")
                  ->orWhere('country', 'like', "%{$queryCity}%")
                  ->orWhere('business_name', 'like', "%{$queryCity}%")
                  ->orWhere('bio', 'like', "%{$queryCity}%");
            });
        }

        if ($minRating > 0) {
            $query->where('average_rating', '>=', $minRating);
        }

        if ($selectedCountry !== '' && $selectedCountry !== 'all') {
            $query->where(function ($q) use ($selectedCountry) {
                $q->where('country_code', strtoupper($selectedCountry))
                    ->orWhere('country', $selectedCountry);
            });
        }

        if ($selectedFulfillment === 'physical') {
            $query->whereIn('business_type', ['PHYSICAL_STORE', 'HYBRID']);
        } elseif ($selectedFulfillment === 'mobile') {
            $query->whereIn('business_type', ['MOBILE_ARTISAN', 'HYBRID']);
        } elseif ($selectedFulfillment === 'pickup') {
            $query->where('offers_pickup', true);
        } elseif ($selectedFulfillment === 'delivery') {
            $query->where('offers_delivery', true);
        }

        if (in_array($selectedTier, ['pro', 'standard'], true)) {
            $tierConst = $selectedTier === 'pro'
                ? Subscription::TIER_PRO_BUSINESS
                : Subscription::TIER_STANDARD_VENDOR;

            $query->whereHas('user.subscriptions', function ($q) use ($tierConst) {
                $q->where('status', 'ACTIVE')
                    ->where('tier', $tierConst)
                    ->where(function ($sq) {
                        $sq->whereNull('current_period_end')
                            ->orWhere('current_period_end', '>=', now());
                    });
            });
        }

        // Tier priority: Pro Business (2) -> Standard Business (1) -> Normal/Free (0), then rating
        $artisans = $query->orderByDesc('average_rating')
            ->orderByDesc('total_reviews')
            ->get()
            ->map(fn($p) => $this->formatArtisanProfile($p))
            ->sort(function (array $a, array $b): int {
                $rankA = $a['is_pro'] ? 2 : ($a['is_standard'] ? 1 : 0);
                $rankB = $b['is_pro'] ? 2 : ($b['is_standard'] ? 1 : 0);

                if ($rankA !== $rankB) {
                    return $rankB <=> $rankA;
                }

                $ratingCmp = ((float) $b['rating']) <=> ((float) $a['rating']);
                if ($ratingCmp !== 0) {
                    return $ratingCmp;
                }

                return ((int) $b['total_reviews']) <=> ((int) $a['total_reviews']);
            })
            ->values();

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return Inertia::render('Explore', [
            'categories' => $categories,
            'artisans' => $artisans,
            'currentFilter' => [
                'category' => $selectedCategory,
                'city' => $queryCity,
                'min_rating' => $minRating,
                'country' => $selectedCountry ?: 'all',
                'fulfillment' => $selectedFulfillment ?: 'all',
                'tier' => $selectedTier ?: 'all',
            ],
        ]);
    }

    /**
     * Single Artisan Storefront Profile.
     */
    public function artisan(string $slug): Response
    {
        $profile = ArtisanProfile::with(['user.subscriptions', 'services.category', 'portfolioItems', 'reviews.client'])
            ->where('slug', $slug)
            ->firstOrFail();

        $viewer = Auth::user();
        $canPreview = $viewer && ($viewer->id === $profile->user_id || $viewer->isAdmin());
        abort_unless($profile->isPubliclyVisible() || $canPreview, 404);

        $formatted = $this->formatArtisanProfile($profile, true);

        $reviews = $profile->reviews->map(function ($rev) use ($profile) {
            return [
                'id' => $rev->id,
                'client_name' => $rev->client?->name ?? 'Verified Diaspora Member',
                'client_city' => $rev->client?->city ?? 'Paris, France',
                'rating' => $rev->rating,
                'date' => $rev->created_at ? $rev->created_at->diffForHumans() : 'Recent',
                'service_title' => $rev->service_title ?? 'Custom Booking',
                'comment' => $rev->comment,
                'artisan_reply' => $rev->artisan_reply,
            ];
        });

        $related = ArtisanProfile::with(['user.subscriptions', 'services.category'])
            ->publiclyVisible()
            ->where('id', '!=', $profile->id)
            ->when($viewer, fn ($q) => $q->where('user_id', '!=', $viewer->id))
            ->limit(3)
            ->get()
            ->map(fn($p) => $this->formatArtisanProfile($p));

        return Inertia::render('ArtisanProfile', [
            'artisan' => $formatted,
            'reviews' => $reviews,
            'relatedArtisans' => $related,
            'clientBookingFeePercent' => $profile->isPhysicalStore()
                ? PlatformSetting::getPhysicalStoreFeePercent()
                : PlatformSetting::getClientBookingFeePercent(),
            'isBookingFeeWaived' => false,
            'schedule' => $profile->getScheduleSnapshot(),
        ]);
    }

    /**
     * Waitlist Submission API.
     */
    public function submitWaitlist(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email|max:191',
            'city' => 'nullable|string|max:100',
            'role_interest' => 'nullable|string|max:30',
            'referral_source' => 'nullable|string|max:100',
        ]);

        $entry = WaitlistEntry::firstOrCreate(
            ['email' => strtolower($validated['email'])],
            [
                'city' => $validated['city'] ?? 'Paris, France',
                'role_interest' => $validated['role_interest'] ?? 'CLIENT',
                'referral_source' => $validated['referral_source'] ?? 'website',
                'referral_code' => 'DP-' . strtoupper(substr(md5($validated['email']), 0, 6)),
            ]
        );

        $position = WaitlistEntry::where('id', '<=', $entry->id)->count();

        return response()->json([
            'success' => true,
            'message' => "You're on the waitlist! Your early-access spot is reserved.",
            'queue_position' => $position,
            'referral_code' => $entry->referral_code,
            'coupon' => null,
        ]);
    }

    public function pricing(): Response
    {
        return Inertia::render('Pricing', [
            'plans' => Subscription::PLANS,
        ]);
    }

    public function howItWorks(): Response
    {
        return Inertia::render('HowItWorks');
    }

    public function becomeArtisan(Request $request): Response
    {
        $user = $request->user();
        $artisanSummary = null;

        if ($user && $user->isArtisan() && $user->activeArtisanProfile()) {
            $profile = $user->activeArtisanProfile();
            $artisanSummary = [
                'business_name' => $profile->business_name,
                'kyc_status' => $profile->kyc_status,
                'kyc_rejection_reason' => $profile->kyc_rejection_reason,
                'has_id_doc' => ! empty($profile->kyc_id_doc_path),
                'has_address_doc' => ! empty($profile->kyc_address_doc_path),
                'has_selfie_doc' => ! empty($profile->kyc_address_doc_path),
            ];
        }

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug']);

        return Inertia::render('Artisan/Apply', [
            'artisanSummary' => $artisanSummary,
            'categories' => $categories,
        ]);
    }

    public function privacy(): Response
    {
        return Inertia::render('Legal/Privacy');
    }

    public function terms(): Response
    {
        return Inertia::render('Legal/Terms');
    }

    public function cookies(): Response
    {
        return Inertia::render('Legal/Cookies');
    }

    public function contact(): Response
    {
        return Inertia::render('ContactSupport', [
            'contact' => PlatformSetting::getContactAndSocialSettings(),
        ]);
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:191',
            'subject' => 'required|string|max:150',
            'message' => 'required|string|min:10|max:2000',
        ]);

        $contact = PlatformSetting::getContactAndSocialSettings();
        $supportEmail = $contact['support_email'] ?: 'support@diasporaplug.eu';

        try {
            Notification::route('mail', $supportEmail)->notify(
                new SupportContactMessageNotification(
                    trim($validated['name']),
                    trim($validated['email']),
                    trim($validated['subject']),
                    trim($validated['message']),
                )
            );
        } catch (\Throwable $e) {
            Log::warning('Support contact email notification skipped/failed', [
                'error' => $e->getMessage(),
                'sender' => $validated['email'],
            ]);
        }

        return redirect()->back()->with('status', __('Thank you! Your message has been sent to our support team.'));
    }

    /**
     * Helper to format profile into standard frontend shape.
     */
    protected function formatArtisanProfile(ArtisanProfile $p, bool $includeDetails = false): array
    {
        $firstService = $p->services->first();
        $categoryName = $firstService?->category?->name ?? 'Specialist';
        $categorySlug = $firstService?->category?->slug ?? 'all';

        $coords = LocationCoordinates::resolve(
            $p->latitude !== null ? (float) $p->latitude : null,
            $p->longitude !== null ? (float) $p->longitude : null,
            $p->city,
            $p->country,
            $p->country_code,
            (int) $p->id
        );

        $data = [
            'id' => $p->id,
            'user_id' => $p->user_id,
            'uuid' => $p->user?->uuid ?? 'art-' . $p->id,
            'slug' => $p->slug,
            'business_name' => $p->business_name,
            'business_type' => $p->business_type ?? 'MOBILE_ARTISAN',
            'is_physical_store' => $p->isPhysicalStore(),
            'owner_name' => $p->user?->name ?? 'Artisan',
            'category_name' => $categoryName,
            'category_slug' => $categorySlug,
            'city' => $p->city,
            'country' => $p->country,
            'country_code' => $p->country_code,
            'address_line' => $p->isPhysicalStore() ? $p->address_line : null,
            'offers_pickup' => (bool) $p->offers_pickup,
            'offers_delivery' => (bool) $p->offers_delivery,
            'prep_time_minutes' => $p->isPhysicalStore() ? (int) ($p->prep_time_minutes ?? 30) : null,
            'latitude' => $coords['latitude'],
            'longitude' => $coords['longitude'],
            'coordinates_approximate' => $coords['coordinates_approximate'],
            'rating' => (float) $p->average_rating,
            'total_reviews' => $p->total_reviews,
            'kyc_verified' => $p->isApproved(),
            'years_active' => $p->years_active,
            'response_time' => $p->response_time,
            'avatar' => $p->displayAvatarUrl(),
            'cover_image' => $p->cover_image,
            'starting_price' => $p->resolveStartingPrice(),
            'hourly_rate' => $p->hourly_rate,
            'member_discount_rate' => $p->hourly_rate,
            'currency' => 'EUR',
            'currency_symbol' => '€',
            'bio' => $p->bio,
            'languages' => $p->languages ?? ['English'],
            'social_links' => $includeDetails ? $p->visibleSocialLinks() : [],
            'featured' => $p->is_featured,
            'is_pro' => (bool) $p->user?->hasProSubscription(),
            'is_standard' => (bool) $p->user?->hasStandardSubscription(),
            'subscription_tier' => $p->user?->subscription_tier ?? Subscription::TIER_FREE_ACCESS,
        ];

        if ($includeDetails || $p->relationLoaded('services')) {
            $data['services'] = $p->services->map(fn($s) => [
                'id' => $s->id,
                'title' => $s->title,
                'duration' => $s->duration,
                'price' => $s->price_amount,
                'type' => $s->pricing_type,
            ])->values()->all();
        }

        if ($includeDetails || $p->relationLoaded('portfolioItems')) {
            $data['portfolio'] = $p->portfolioItems->pluck('media_url')->all();
        }

        return $data;
    }
}
