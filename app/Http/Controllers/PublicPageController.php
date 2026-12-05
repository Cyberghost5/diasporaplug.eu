<?php

namespace App\Http\Controllers;

use App\Models\ArtisanProfile;
use App\Models\Category;
use App\Models\Subscription;
use App\Models\WaitlistEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
                    'artisan_count' => ArtisanProfile::where('kyc_status', 'APPROVED')
                        ->whereHas('services', fn($q) => $q->where('category_id', $cat->id))
                        ->count() ?: rand(30, 95),
                ];
            });

        $featuredArtisans = ArtisanProfile::with(['user.subscriptions', 'services.category'])
            ->where('kyc_status', 'APPROVED')
            ->where('is_active', true)
            ->where('is_featured', true)
            ->get()
            ->map(fn($p) => $this->formatArtisanProfile($p));

        $waitlistCount = 3400 + WaitlistEntry::count();

        return Inertia::render('Welcome', [
            'categories' => $categories,
            'featuredArtisans' => $featuredArtisans,
            'waitlistCount' => $waitlistCount,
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

        $query = ArtisanProfile::with(['user.subscriptions', 'services.category'])
            ->where('kyc_status', 'APPROVED')
            ->where('is_active', true);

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

        // Pro Business featured placement at top of category searches
        $artisans = $query->orderByDesc('is_featured')
            ->orderByDesc('average_rating')
            ->get()
            ->map(fn($p) => $this->formatArtisanProfile($p));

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
            ],
        ]);
    }

    /**
     * Single Artisan Storefront Profile.
     */
    public function artisan(string $slug): Response
    {
        $profile = ArtisanProfile::with(['user', 'services.category', 'portfolioItems', 'reviews.client'])
            ->where('slug', $slug)
            ->first();

        if (!$profile) {
            $profile = ArtisanProfile::with(['user', 'services.category', 'portfolioItems', 'reviews.client'])
                ->firstOrFail();
        }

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

        $related = ArtisanProfile::where('id', '!=', $profile->id)
            ->where('kyc_status', 'APPROVED')
            ->limit(3)
            ->get()
            ->map(fn($p) => $this->formatArtisanProfile($p));

        return Inertia::render('ArtisanProfile', [
            'artisan' => $formatted,
            'reviews' => $reviews,
            'relatedArtisans' => $related,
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

        $position = 380 + $entry->id;

        return response()->json([
            'success' => true,
            'message' => "You're on the waitlist! Your 30% early-access discount is reserved.",
            'queue_position' => $position,
            'referral_code' => $entry->referral_code,
            'coupon' => 'WAITLIST30',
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

        if ($user && $user->isArtisan() && $user->artisanProfile) {
            $profile = $user->artisanProfile;
            $artisanSummary = [
                'business_name' => $profile->business_name,
                'kyc_status' => $profile->kyc_status,
                'kyc_rejection_reason' => $profile->kyc_rejection_reason,
                'has_id_doc' => ! empty($profile->kyc_id_doc_path),
                'has_address_doc' => ! empty($profile->kyc_address_doc_path),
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

    /**
     * Helper to format profile into standard frontend shape.
     */
    protected function formatArtisanProfile(ArtisanProfile $p, bool $includeDetails = false): array
    {
        $firstService = $p->services->first();
        $categoryName = $firstService?->category?->name ?? 'Specialist';
        $categorySlug = $firstService?->category?->slug ?? 'all';

        $data = [
            'id' => $p->id,
            'uuid' => $p->user?->uuid ?? 'art-' . $p->id,
            'slug' => $p->slug,
            'business_name' => $p->business_name,
            'owner_name' => $p->user?->name ?? 'Artisan',
            'category_name' => $categoryName,
            'category_slug' => $categorySlug,
            'city' => $p->city,
            'country' => $p->country,
            'country_code' => $p->country_code,
            'rating' => (float) $p->average_rating,
            'total_reviews' => $p->total_reviews,
            'kyc_verified' => $p->isApproved(),
            'years_active' => $p->years_active,
            'response_time' => $p->response_time,
            'avatar' => $p->user?->avatar_url ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=400&q=80',
            'cover_image' => $p->cover_image ?? 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=1200&q=80',
            'hourly_rate' => $p->hourly_rate,
            'member_discount_rate' => $p->member_discount_rate,
            'currency' => 'EUR',
            'currency_symbol' => '€',
            'bio' => $p->bio,
            'languages' => $p->languages ?? ['English'],
            'featured' => $p->is_featured,
            'is_pro' => (bool) $p->user?->hasProSubscription(),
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
