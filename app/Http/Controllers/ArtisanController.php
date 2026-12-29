<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\ArtisanProfile;
use App\Models\AvailabilitySchedule;
use App\Models\Booking;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\PortfolioItem;
use App\Models\Service;
use App\Models\Transaction;
use App\Services\AffiliateService;
use App\Services\CurrencyService;
use App\Services\EscrowBookingService;
use App\Services\Payment\FlutterwaveGateway;
use App\Services\Payment\PaymentManager;
use App\Services\Payment\PaystackGateway;
use App\Services\Payment\StripeGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ArtisanController extends Controller
{
    public function __construct(
        protected EscrowBookingService $escrowService,
        protected PaymentManager $paymentManager
    ) {}

    /**
     * Upgrade a Free Access Client account into an Artisan/Vendor account and open KYC onboarding.
     */
    public function becomeVendor(Request $request): RedirectResponse
    {
        $request->validate([
            'confirm_permanent_switch' => 'accepted',
        ], [
            'confirm_permanent_switch.accepted' => __('You must confirm that switching to an Artisan account is permanent and cannot be reverted to a Client account.'),
        ]);

        $user = Auth::user();

        if ($user->isClient()) {
            $user->update(['role' => 'ARTISAN']);
            AffiliateService::handleUserBecameArtisan($user);
        }

        if (! $user->artisanProfile) {
            ArtisanProfile::create([
                'user_id' => $user->id,
                'business_name' => $user->name . ' Services',
                'slug' => \Illuminate\Support\Str::slug($user->name . '-services') . '-' . \Illuminate\Support\Str::random(5),
                'city' => 'Paris',
                'country' => 'France',
                'country_code' => 'FR',
                'currency' => 'EUR',
                'kyc_status' => 'NOT_SUBMITTED',
                'is_active' => false,
            ]);
        }

        return redirect()->route('artisan.onboarding')->with('status', __('Vendor profile initialized! Complete your storefront setup and KYC verification below.'));
    }

    /**
     * Artisan Onboarding & KYC Wizard.
     */
    public function onboarding(Request $request): Response|RedirectResponse
    {
        $user = Auth::user();
        if (!$user->isArtisan()) {
            return redirect()->route('dashboard');
        }

        $profile = $user->activeArtisanProfile() ?? ArtisanProfile::create([
            'user_id' => $user->id,
            'business_name' => $user->name . ' Services',
            'slug' => \Illuminate\Support\Str::slug($user->name . '-services') . '-' . \Illuminate\Support\Str::random(5),
            'city' => 'Paris',
            'country' => 'France',
            'country_code' => 'FR',
            'currency' => 'EUR',
            'kyc_status' => 'NOT_SUBMITTED',
            'is_active' => false,
        ]);

        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
        $initialCategoryId = $profile->services()->oldest('id')->value('category_id') ?? ($categories->first()?->id ?? 1);

        return Inertia::render('Artisan/Onboarding', [
            'profile' => $profile,
            'categories' => $categories,
            'initialCategoryId' => $initialCategoryId,
            'initialVerifyStep' => $request->query('step') === 'verify',
        ]);
    }

    /**
     * Save business profile setup immediately and let vendor explore/configure Dashboard before uploading KYC ID.
     */
    public function saveOnboardingDraft(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $profile = $user->activeArtisanProfile();

        if (! $profile) {
            return redirect()->route('dashboard');
        }

        $request->validate($this->onboardingProfileRules($request, $profile, false));
        $this->persistOnboardingProfile($request, $user, $profile);

        return redirect()->route('artisan.dashboard')->with(
            'status',
            __('Your business profile is saved! Add your menu/services and upload your ID whenever you are ready to go live.')
        );
    }

    /**
     * Handle KYC Document Upload & Profile Setup.
     */
    public function submitKyc(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $profile = $user->activeArtisanProfile();

        if (! $profile) {
            return redirect()->route('dashboard');
        }

        $request->validate($this->onboardingProfileRules($request, $profile, true), [
            'id_doc.required' => __('Please upload your Government-Issued Photo ID before submitting for compliance review.'),
            'selfie_doc.required' => __('Please upload a clear selfie photo before submitting for compliance review.'),
        ]);

        $idPath = $profile->kyc_id_doc_path;
        if ($request->hasFile('id_doc')) {
            $idPath = $request->file('id_doc')->store('kyc_private/id_docs', 'local');
        }

        $selfiePath = $profile->kyc_address_doc_path;
        $uploadedSelfie = $request->file('selfie_doc') ?: $request->file('address_doc');
        if ($uploadedSelfie) {
            $selfiePath = $uploadedSelfie->store('kyc_private/selfies', 'local');
        }

        $this->persistOnboardingProfile($request, $user, $profile, [
            'kyc_id_doc_path' => $idPath,
            'kyc_address_doc_path' => $selfiePath,
            'kyc_status' => 'PENDING',
        ]);

        return redirect()->route('artisan.dashboard')->with('status', __('KYC documents successfully uploaded and queued for Super Admin review!'));
    }

    /**
     * Validation rules shared between onboarding draft save and full KYC submission.
     */
    protected function onboardingProfileRules(Request $request, ArtisanProfile $profile, bool $requireKycDocs): array
    {
        $businessType = $request->input('business_type', $profile->business_type ?: 'MOBILE_ARTISAN');
        $isPhysical = in_array($businessType, ['PHYSICAL_STORE', 'HYBRID'], true);

        $rules = [
            'business_name' => 'required|string|max:150',
            'business_type' => 'nullable|in:MOBILE_ARTISAN,PHYSICAL_STORE,HYBRID',
            'category_id' => 'required|exists:categories,id',
            'city' => 'required|string|max:100',
            'address_line' => [
                Rule::requiredIf($isPhysical),
                'nullable',
                'string',
                'max:255',
            ],
            'offers_pickup' => 'nullable|boolean',
            'offers_delivery' => 'nullable|boolean',
            'prep_time_minutes' => 'nullable|integer|min:5|max:1440',
            'bio' => 'nullable|string|max:1000',
            'hourly_rate' => [
                Rule::requiredIf(! $isPhysical),
                'nullable',
                'numeric',
                $isPhysical ? 'min:0' : 'min:5',
                'max:5000',
            ],
            'first_item_title' => 'nullable|string|max:120',
            'first_item_price' => 'nullable|integer|min:1|max:10000',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'remove_avatar' => 'nullable|boolean',
        ];

        if ($requireKycDocs) {
            $rules['id_doc'] = [
                Rule::requiredIf(empty($profile->kyc_id_doc_path)),
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:10240',
            ];
            $rules['selfie_doc'] = [
                Rule::requiredIf(empty($profile->kyc_address_doc_path) && ! $request->hasFile('address_doc')),
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ];
            $rules['address_doc'] = [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ];
        }

        return $rules;
    }

    /**
     * Persist onboarding business attributes and create initial catalog/service item when appropriate.
     */
    protected function persistOnboardingProfile(Request $request, $user, ArtisanProfile $profile, array $extraUpdates = []): void
    {
        $businessType = $request->input('business_type', $profile->business_type ?: 'MOBILE_ARTISAN');
        $isPhysical = in_array($businessType, ['PHYSICAL_STORE', 'HYBRID'], true);
        $category = Category::find($request->input('category_id'));

        $bio = trim((string) $request->input('bio', ''));
        if ($bio === '') {
            $categoryLabel = $category?->name ?? 'verified services';
            $bio = $isPhysical
                ? "{$request->business_name} — offering {$categoryLabel} in {$request->city}."
                : "{$request->business_name} — trusted {$categoryLabel} specialist serving {$request->city}.";
        }

        $effectiveRate = $request->filled('hourly_rate')
            ? (int) $request->hourly_rate
            : ($isPhysical ? 0 : 35);

        $prepMinutes = $isPhysical
            ? (int) ($request->input('prep_time_minutes') ?? $profile->prep_time_minutes ?? 30)
            : null;

        $profile->update(array_merge([
            'business_name' => trim((string) $request->business_name),
            'business_type' => $businessType,
            'city' => trim((string) $request->city),
            'address_line' => $request->filled('address_line') ? trim((string) $request->address_line) : $profile->address_line,
            'offers_pickup' => $isPhysical ? $request->boolean('offers_pickup', true) : false,
            'offers_delivery' => $request->boolean('offers_delivery', true),
            'prep_time_minutes' => $prepMinutes,
            'bio' => $bio,
            'hourly_rate' => $effectiveRate,
            'member_discount_rate' => $effectiveRate,
        ], $extraUpdates));

        $this->syncBusinessAvatar($request, $user, $profile);

        if ($profile->services()->count() === 0) {
            $customTitle = trim((string) $request->input('first_item_title', ''));
            $customPrice = (float) $request->input('first_item_price', 0);

            if ($customTitle !== '' && $customPrice > 0) {
                Service::create([
                    'artisan_profile_id' => $profile->id,
                    'category_id' => $request->category_id,
                    'title' => $customTitle,
                    'description' => $bio,
                    'pricing_type' => $isPhysical ? 'FIXED' : 'HOURLY',
                    'price_amount' => (int) round($customPrice),
                    'currency' => $profile->currency ?? 'EUR',
                    'duration' => $isPhysical ? "Ready in {$prepMinutes} mins" : '60 mins',
                    'duration_minutes' => $isPhysical ? ($prepMinutes ?? 30) : 60,
                    'is_active' => true,
                ]);
            } elseif ($effectiveRate > 0) {
                Service::create([
                    'artisan_profile_id' => $profile->id,
                    'category_id' => $request->category_id,
                    'title' => $businessType === 'PHYSICAL_STORE'
                        ? 'Signature Store Item / Meal'
                        : 'Standard Service Consultation & Delivery',
                    'description' => $bio,
                    'pricing_type' => $businessType === 'PHYSICAL_STORE' ? 'FIXED' : 'HOURLY',
                    'price_amount' => $effectiveRate,
                    'currency' => $profile->currency ?? 'EUR',
                    'duration' => $businessType === 'PHYSICAL_STORE' ? "Ready in {$prepMinutes} mins" : '60 mins',
                    'duration_minutes' => $businessType === 'PHYSICAL_STORE' ? ($prepMinutes ?? 30) : 60,
                    'is_active' => true,
                ]);
            }
        }
    }

    /**
     * Edit Business Page: manage brand name, bio, logo, background cover, location, country & operations.
     */
    public function editBusiness(): Response|RedirectResponse
    {
        $user = Auth::user();
        if (! $user?->isArtisan()) {
            return redirect()->route('dashboard');
        }

        $profile = $user->activeArtisanProfile();
        if (! $profile) {
            return redirect()->route('artisan.onboarding');
        }

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug']);

        $primaryCategoryId = $profile->services()->oldest('id')->value('category_id')
            ?? $categories->first()?->id;

        return Inertia::render('Artisan/EditBusiness', [
            'categories' => $categories,
            'profile' => [
                'id' => $profile->id,
                'slug' => $profile->slug,
                'business_name' => $profile->business_name,
                'business_type' => $profile->business_type ?? 'MOBILE_ARTISAN',
                'category_id' => $primaryCategoryId,
                'bio' => $profile->bio ?? '',
                'city' => $profile->city ?? '',
                'country' => $profile->country ?? 'France',
                'country_code' => $profile->country_code ?? 'FR',
                'address_line' => $profile->address_line ?? '',
                'offers_pickup' => (bool) $profile->offers_pickup,
                'offers_delivery' => (bool) $profile->offers_delivery,
                'prep_time_minutes' => (int) ($profile->prep_time_minutes ?? 30),
                'service_radius_km' => (int) ($profile->service_radius_km ?? 25),
                'starting_price' => $profile->resolveStartingPrice(),
                'hourly_rate' => (int) ($profile->hourly_rate ?? 35),
                'member_discount_rate' => (int) ($profile->hourly_rate ?? 35),
                'currency' => $profile->currency ?? 'EUR',
                'response_time' => $profile->response_time ?? '< 30 mins',
                'years_active' => (int) ($profile->years_active ?? 1),
                'languages' => $profile->languages ?? ['English'],
                'social_links' => $profile->normalizedSocialLinks(),
                'max_social_links' => $user->maxSocialLinks(),
                'cover_image' => $profile->cover_image,
                'avatar_url' => $profile->displayAvatarUrl(),
                'kyc_status' => $profile->kyc_status,
                'is_active' => (bool) $profile->is_active,
            ],
            'portfolioItems' => $profile->portfolioItems()
                ->orderBy('sort_order')
                ->latest()
                ->get()
                ->map(fn ($item) => [
                    'id' => $item->id,
                    'media_url' => $item->media_url,
                    'caption' => $item->caption,
                ]),
        ]);
    }

    /**
     * Save changes from the Artisan Edit Business Page.
     */
    public function updateBusiness(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $profile = $user?->activeArtisanProfile();
        if (! $user?->isArtisan() || ! $profile) {
            return redirect()->route('dashboard');
        }

        $isPhysicalInput = in_array($request->input('business_type'), ['PHYSICAL_STORE', 'HYBRID'], true);

        $validated = $request->validate([
            'business_name' => 'required|string|max:150',
            'business_type' => 'required|in:MOBILE_ARTISAN,PHYSICAL_STORE,HYBRID',
            'category_id' => 'nullable|exists:categories,id',
            'bio' => 'required|string|max:1500',
            'city' => 'required|string|max:100',
            'country' => 'required|string|max:100',
            'country_code' => 'nullable|string|size:2',
            'address_line' => [
                Rule::requiredIf(fn () => in_array($request->input('business_type'), ['PHYSICAL_STORE', 'HYBRID'], true)),
                'nullable',
                'string',
                'max:255',
            ],
            'offers_pickup' => 'nullable|boolean',
            'offers_delivery' => 'nullable|boolean',
            'prep_time_minutes' => 'nullable|integer|min:5|max:1440',
            'service_radius_km' => 'nullable|integer|min:1|max:500',
            'hourly_rate' => [
                Rule::requiredIf(! $isPhysicalInput),
                'nullable',
                'integer',
                $isPhysicalInput ? 'min:0' : 'min:5',
                'max:5000',
            ],
            'years_active' => 'nullable|integer|min:0|max:80',
            'response_time' => 'nullable|string|max:50',
            'languages' => 'nullable',
            'social_links' => 'nullable',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'remove_avatar' => 'nullable|boolean',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'remove_cover' => 'nullable|boolean',
        ]);

        $rawLanguages = $request->input('languages', []);
        if (is_string($rawLanguages)) {
            $rawLanguages = explode(',', $rawLanguages);
        }
        $languages = collect(is_array($rawLanguages) ? $rawLanguages : [])
            ->map(fn ($lang) => trim((string) $lang))
            ->filter()
            ->unique()
            ->take(10)
            ->values()
            ->all();

        $maxSocialLinks = $user->maxSocialLinks();
        $socialLinksToSave = null;
        if ($request->exists('social_links')) {
            $rawLinks = $request->input('social_links');
            if (is_string($rawLinks)) {
                $decoded = json_decode($rawLinks, true);
                $rawLinks = is_array($decoded) ? $decoded : (trim($rawLinks) !== '' ? [$rawLinks] : []);
            }
            if (! is_array($rawLinks)) {
                throw ValidationException::withMessages([
                    'social_links' => 'Invalid website or social links format.',
                ]);
            }

            $normalizedLinks = [];
            foreach ($rawLinks as $rawItem) {
                if (! is_string($rawItem)) {
                    throw ValidationException::withMessages([
                        'social_links' => 'Please enter valid website or social media URLs.',
                    ]);
                }
                $trimmed = trim($rawItem);
                if ($trimmed === '') {
                    continue;
                }
                $normalized = ArtisanProfile::normalizeSocialUrl($trimmed);
                if ($normalized === null) {
                    throw ValidationException::withMessages([
                        'social_links' => 'Please enter valid website or social media URLs (for example: https://instagram.com/yourbusiness).',
                    ]);
                }
                if (! in_array($normalized, $normalizedLinks, true)) {
                    $normalizedLinks[] = $normalized;
                }
            }

            if (count($normalizedLinks) > $maxSocialLinks) {
                $message = $maxSocialLinks === 0
                    ? 'Upgrade to Standard (1 link) or Pro Business (up to 5 links) to add website or social media links.'
                    : "Your current plan allows up to {$maxSocialLinks} website or social media link(s). Upgrade to Pro Business for up to 5 links.";
                throw ValidationException::withMessages([
                    'social_links' => $message,
                ]);
            }

            if ($maxSocialLinks > 0) {
                $socialLinksToSave = $normalizedLinks;
            }
        }

        $businessType = $validated['business_type'];
        $isPhysical = in_array($businessType, ['PHYSICAL_STORE', 'HYBRID'], true);
        $countryCode = strtoupper(trim((string) ($validated['country_code'] ?? '')));

        $coverPath = $profile->cover_image;
        if ($request->boolean('remove_cover')) {
            $this->deleteStoredCover($profile);
            $coverPath = null;
        } elseif ($request->hasFile('cover_image')) {
            $coverPath = $this->storeCoverUpload($profile, $request->file('cover_image'));
        }

        $effectiveRate = $request->filled('hourly_rate') && $validated['hourly_rate'] !== null
            ? (int) $validated['hourly_rate']
            : ($isPhysical ? 0 : (int) ($profile->hourly_rate ?? 35));

        $updateData = [
            'business_name' => trim($validated['business_name']),
            'business_type' => $businessType,
            'bio' => trim($validated['bio']),
            'city' => trim($validated['city']),
            'country' => trim($validated['country']),
            'country_code' => $countryCode !== '' ? $countryCode : $profile->country_code,
            'address_line' => $request->filled('address_line') ? trim((string) $validated['address_line']) : null,
            'offers_pickup' => $isPhysical ? $request->boolean('offers_pickup', true) : false,
            'offers_delivery' => $request->boolean('offers_delivery', true),
            'prep_time_minutes' => $isPhysical
                ? (int) ($validated['prep_time_minutes'] ?? $profile->prep_time_minutes ?? 30)
                : null,
            'service_radius_km' => (int) ($validated['service_radius_km'] ?? $profile->service_radius_km ?? 25),
            'hourly_rate' => $effectiveRate,
            'member_discount_rate' => $effectiveRate,
            'years_active' => (int) ($validated['years_active'] ?? $profile->years_active ?? 1),
            'response_time' => trim((string) ($validated['response_time'] ?? $profile->response_time ?? '< 30 mins')),
            'languages' => ! empty($languages) ? $languages : ['English'],
            'cover_image' => $coverPath,
        ];

        if ($socialLinksToSave !== null) {
            $updateData['social_links'] = $socialLinksToSave;
        }

        $profile->update($updateData);

        $this->syncBusinessAvatar($request, $user, $profile);

        if (! empty($validated['category_id'])) {
            $newCategoryId = (int) $validated['category_id'];
            $previousPrimaryCategoryId = $profile->services()->oldest('id')->value('category_id');

            if ($profile->services()->count() === 0 && $effectiveRate > 0) {
                Service::create([
                    'artisan_profile_id' => $profile->id,
                    'category_id' => $newCategoryId,
                    'title' => $businessType === 'PHYSICAL_STORE'
                        ? 'Signature Store Item / Meal'
                        : 'Standard Service Consultation & Delivery',
                    'description' => trim($validated['bio']),
                    'pricing_type' => $businessType === 'PHYSICAL_STORE' ? 'FIXED' : 'HOURLY',
                    'price_amount' => $effectiveRate,
                    'currency' => $profile->currency ?? 'EUR',
                    'duration' => $businessType === 'PHYSICAL_STORE' ? 'Ready in 30 mins' : '60 mins',
                    'duration_minutes' => $businessType === 'PHYSICAL_STORE' ? 30 : 60,
                    'is_active' => true,
                ]);
            } elseif ((int) $previousPrimaryCategoryId !== $newCategoryId) {
                if ($previousPrimaryCategoryId !== null) {
                    $profile->services()
                        ->where('category_id', $previousPrimaryCategoryId)
                        ->update(['category_id' => $newCategoryId]);
                } else {
                    $firstService = $profile->services()->oldest('id')->first();
                    if ($firstService) {
                        $firstService->update(['category_id' => $newCategoryId]);
                    }
                }
            }
        }

        return redirect()->route('artisan.business.edit')->with('status', __('Business page details updated!'));
    }

    protected function deleteStoredCover(ArtisanProfile $profile): void
    {
        if ($profile->cover_image && str_starts_with($profile->cover_image, '/storage/storefronts/')) {
            $oldPath = str_replace('/storage/', '', $profile->cover_image);
            Storage::disk('public')->delete($oldPath);
        }
    }

    protected function storeCoverUpload(ArtisanProfile $profile, UploadedFile $file): string
    {
        $this->deleteStoredCover($profile);
        $path = $file->store('storefronts', 'public');

        return '/storage/' . $path;
    }

    /**
     * Artisan Provider Dashboard.
     */
    public function dashboard(): Response|RedirectResponse
    {
        $user = Auth::user();
        if (!$user->isArtisan()) {
            return redirect()->route('dashboard');
        }

        $profile = $user->activeArtisanProfile() ?? ArtisanProfile::create([
            'user_id' => $user->id,
            'business_name' => $user->name . ' Services',
            'slug' => \Illuminate\Support\Str::slug($user->name . '-services') . '-' . \Illuminate\Support\Str::random(5),
            'city' => 'Paris',
            'country' => 'France',
            'country_code' => 'FR',
            'currency' => 'EUR',
            'kyc_status' => 'NOT_SUBMITTED',
            'is_active' => false,
        ]);

        $pendingBookingsCount = Booking::where('artisan_profile_id', $profile->id)
            ->where('status', 'PENDING_ACCEPTANCE')
            ->count();

        // Calculate Escrow Pending & Available Balance strictly in base EUR (Model A unified ledger)
        $escrowPending = (float) Transaction::where('artisan_profile_id', $profile->id)
            ->where('type', 'ESCROW_HOLD')
            ->where('status', 'SUCCEEDED')
            ->whereHas('booking', fn($q) => $q->whereIn('status', ['PENDING_ACCEPTANCE', 'CONFIRMED', 'IN_PROGRESS', 'DISPUTED']))
            ->selectRaw('COALESCE(SUM(COALESCE(base_amount_eur, amount)), 0) as total_eur')
            ->value('total_eur');

        $released = (float) Transaction::where('artisan_profile_id', $profile->id)
            ->where('type', 'ESCROW_RELEASE')
            ->where('status', 'SUCCEEDED')
            ->selectRaw('COALESCE(SUM(COALESCE(base_amount_eur, amount)), 0) as total_eur')
            ->value('total_eur');

        $payouts = (float) Transaction::where('artisan_profile_id', $profile->id)
            ->where('type', 'PAYOUT')
            ->where('status', 'SUCCEEDED')
            ->selectRaw('COALESCE(SUM(COALESCE(base_amount_eur, amount)), 0) as total_eur')
            ->value('total_eur');

        $availableBalance = max(0, round($released - $payouts, 2));

        $activeSub = $user->activeSubscription();
        $primaryProfileId = $user->artisanProfiles()->orderBy('id')->value('id');
        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug']);

        return Inertia::render('Artisan/Dashboard', [
            'profile' => [
                'id' => $profile->id,
                'is_primary' => (int) $profile->id === (int) $primaryProfileId,
                'business_name' => $profile->business_name,
                'business_type' => $profile->business_type ?? 'MOBILE_ARTISAN',
                'is_physical_store' => $profile->isPhysicalStore(),
                'prep_time_minutes' => (int) ($profile->prep_time_minutes ?? 30),
                'slug' => $profile->slug,
                'city' => $profile->city,
                'country' => $profile->country,
                'kyc_status' => $profile->kyc_status,
                'is_active' => (bool) $profile->is_active,
                'average_rating' => $profile->average_rating,
                'total_reviews' => $profile->total_reviews,
                'hourly_rate' => $profile->hourly_rate,
                'currency' => $profile->currency,
            ],
            'categories' => $categories,
            'subscription' => $activeSub ? [
                'tier' => $activeSub->tier,
                'plan_interval' => $activeSub->plan_interval,
                'status' => $activeSub->status,
                'is_pro' => $activeSub->isPro(),
            ] : null,
            'pendingBookingsCount' => $pendingBookingsCount,
            'escrowPendingAmount' => $escrowPending,
            'availableBalance' => $availableBalance,
            'servicesCount' => $profile->services()->count(),
            'scheduleCount' => $profile->availabilitySchedules()->count(),
        ]);
    }

    /**
     * Switch the active business profile in session for multi-profile Pro owners.
     */
    public function switchProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'profile_id' => 'required|integer',
        ]);

        $user = Auth::user();
        if (! $user?->isArtisan() || ! $user->ownsArtisanProfile((int) $validated['profile_id'])) {
            abort(403, 'Unauthorized business profile switch.');
        }

        $request->session()->put('active_artisan_profile_id', (int) $validated['profile_id']);

        return redirect()->back();
    }

    /**
     * Create a second business profile under a Pro Business account (inherits identity verification).
     */
    public function storeSecondProfile(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user?->canCreateSecondProfile()) {
            abort(403, 'An active Pro Business subscription is required to add a second business profile.');
        }

        $primary = $user->artisanProfiles()->orderBy('id')->firstOrFail();
        $request->validate($this->onboardingProfileRules($request, $primary, false));

        $slugBase = \Illuminate\Support\Str::slug((string) $request->business_name) ?: 'business';

        $second = ArtisanProfile::create([
            'user_id' => $user->id,
            'business_name' => trim((string) $request->business_name),
            'slug' => $slugBase . '-' . \Illuminate\Support\Str::random(5),
            'city' => trim((string) $request->city),
            'country' => $primary->country ?? 'France',
            'country_code' => $primary->country_code ?? 'FR',
            'currency' => 'EUR',
            'kyc_status' => $primary->kyc_status ?? 'NOT_SUBMITTED',
            'kyc_id_doc_path' => $primary->kyc_id_doc_path,
            'kyc_address_doc_path' => $primary->kyc_address_doc_path,
            'is_featured' => true,
            'is_active' => (bool) ($primary->isApproved() && $primary->is_active),
        ]);

        $this->persistOnboardingProfile($request, $user, $second);
        $request->session()->put('active_artisan_profile_id', $second->id);

        return redirect()->route('artisan.dashboard')->with(
            'status',
            __('Second business profile created! Switch between your profiles anytime.')
        );
    }

    /**
     * Save or remove a profile's own business logo; sync user avatar only for single-profile accounts.
     */
    protected function syncBusinessAvatar(Request $request, $user, ArtisanProfile $profile): void
    {
        $isSingleProfile = $user->artisanProfiles()->count() <= 1;

        if ($request->boolean('remove_avatar')) {
            $profile->removeAvatar();
            if ($isSingleProfile) {
                $user->removeAvatar();
            }
            return;
        }

        if ($request->hasFile('avatar')) {
            $url = $profile->updateAvatarFromUpload($request->file('avatar'));
            if ($isSingleProfile) {
                $user->forceFill(['avatar_url' => $url])->save();
            }
        }
    }

    /**
     * Order Management Dashboard.
     */
    public function orders(): Response|RedirectResponse
    {
        $user = Auth::user();
        if (!$user->isArtisan()) {
            return redirect()->route('dashboard');
        }

        $profile = $user->activeArtisanProfile();

        $orders = Booking::with(['client', 'service', 'review', 'dispute'])
            ->where('artisan_profile_id', $profile->id)
            ->whereNotIn('status', ['PENDING_PAYMENT', 'PAYMENT_FAILED'])
            ->latest()
            ->get()
            ->map(fn($b) => [
                'id' => $b->id,
                'reference' => $b->booking_reference,
                'client_name' => $b->client?->name ?? 'Diaspora Client',
                'service_title' => $b->service?->title ?? 'Custom Booking',
                'scheduled_start_at' => $b->scheduled_start_at ? $b->scheduled_start_at->toDayDateTimeString() : null,
                'service_address' => $b->service_address,
                'fulfillment_type' => $b->fulfillment_type ?? 'HOME_VISIT',
                'quantity' => (int) ($b->quantity ?? 1),
                'client_notes' => $b->client_notes,
                'currency' => $b->currency,
                'total_amount' => $b->total_amount,
                'subtotal_amount' => $b->subtotal_amount,
                'base_subtotal_eur' => $b->base_subtotal_eur ?? $b->subtotal_amount,
                'status' => $b->status,
                'can_respond' => $b->status === 'PENDING_ACCEPTANCE',
                'can_complete' => in_array($b->status, ['CONFIRMED', 'IN_PROGRESS']),
                'has_dispute' => $b->dispute !== null,
                'can_dispute' => in_array($b->status, ['PENDING_ACCEPTANCE', 'CONFIRMED', 'IN_PROGRESS', 'COMPLETED']) && $b->dispute === null,
                'review' => $b->review ? [
                    'id' => $b->review->id,
                    'rating' => $b->review->rating,
                    'comment' => $b->review->comment,
                    'artisan_reply' => $b->review->artisan_reply,
                ] : null,
            ]);

        return Inertia::render('Artisan/Orders', [
            'orders' => $orders,
            'profile' => [
                'business_name' => $profile->business_name,
                'currency' => $profile->currency,
            ],
        ]);
    }

    /**
     * Respond to an Order (ACCEPT, DECLINE, RESCHEDULE).
     */
    public function respondToOrder(Request $request, string $reference): RedirectResponse
    {
        $user = Auth::user();
        $profileIds = $user->artisanProfiles()->pluck('id');

        $booking = Booking::where('booking_reference', $reference)
            ->whereIn('artisan_profile_id', $profileIds)
            ->firstOrFail();

        $validated = $request->validate([
            'action' => 'required|in:ACCEPT,DECLINE,RESCHEDULE',
            'proposed_start_at' => 'nullable|date|after:now',
        ]);

        try {
            $this->escrowService->artisanRespond($booking, $validated['action'], $validated['proposed_start_at'] ?? null);
        } catch (PaymentGatewayException $e) {
            return redirect()->back()->withErrors([
                'gateway' => $e->getMessage(),
            ]);
        }

        $actionText = $validated['action'] === 'ACCEPT' 
            ? 'accepted! Client notified.' 
            : ($validated['action'] === 'DECLINE' ? 'declined and refunded to client.' : 'rescheduled.');

        return redirect()->back()->with('status', "Booking has been {$actionText}");
    }

    /**
     * Earnings Ledger & Stripe Payouts.
     */
    public function earnings(): Response|RedirectResponse
    {
        $user = Auth::user();
        if (!$user->isArtisan()) {
            return redirect()->route('dashboard');
        }

        $profile = $user->activeArtisanProfile();
        if (! $profile || ! $profile->isApproved()) {
            return redirect()->route('artisan.dashboard')->withErrors([
                'kyc' => __('KYC verification approval is required before managing payouts.'),
            ]);
        }

        $released = (float) Transaction::where('artisan_profile_id', $profile->id)
            ->where('type', 'ESCROW_RELEASE')
            ->where('status', 'SUCCEEDED')
            ->selectRaw('COALESCE(SUM(COALESCE(base_amount_eur, amount)), 0) as total_eur')
            ->value('total_eur');

        $payouts = (float) Transaction::where('artisan_profile_id', $profile->id)
            ->where('type', 'PAYOUT')
            ->where('status', 'SUCCEEDED')
            ->selectRaw('COALESCE(SUM(COALESCE(base_amount_eur, amount)), 0) as total_eur')
            ->value('total_eur');

        $escrowPending = (float) Transaction::where('artisan_profile_id', $profile->id)
            ->where('type', 'ESCROW_HOLD')
            ->where('status', 'SUCCEEDED')
            ->whereHas('booking', fn($q) => $q->whereIn('status', ['PENDING_ACCEPTANCE', 'CONFIRMED', 'IN_PROGRESS', 'DISPUTED']))
            ->selectRaw('COALESCE(SUM(COALESCE(base_amount_eur, amount)), 0) as total_eur')
            ->value('total_eur');

        $availableBalance = max(0, round($released - $payouts, 2));

        $transactions = Transaction::where('artisan_profile_id', $profile->id)
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn($t) => [
                'id' => $t->id,
                'type' => $t->type,
                'amount' => $t->amount,
                'currency' => $t->currency,
                'base_amount_eur' => $t->base_amount_eur ?? $t->amount,
                'status' => $t->status,
                'date' => $t->created_at->toFormattedDateString(),
            ]);

        $storedMethod = strtoupper((string) ($profile->payout_method ?? PlatformSetting::getActiveGateway()));
        $normalizedMethod = in_array($storedMethod, ['STRIPE', 'FLUTTERWAVE'], true)
            ? $storedMethod
            : PlatformSetting::getActiveGateway();

        return Inertia::render('Artisan/Earnings', [
            'availableBalance' => round((float) $availableBalance, 2),
            'escrowPending' => round((float) $escrowPending, 2),
            'totalEarnings' => round((float) $released, 2),
            'currency' => 'EUR',
            'transactions' => $transactions,
            'activeGateway' => PlatformSetting::getActiveGateway(),
            'enabledGateways' => PlatformSetting::getEnabledGateways('EUR'),
            'stripeConnected' => (bool) $profile->stripe_connect_id,
            'stripeConnectId' => $profile->stripe_connect_id ?? '',
            'stripePayoutsEnabled' => (bool) $profile->stripe_payouts_enabled,
            'payoutSettings' => [
                'payout_method' => $normalizedMethod,
                'payout_currency' => 'EUR',
                'payout_bank_country' => $profile->payout_bank_country ?? ($profile->country_code ?: 'EU'),
                'bank_code' => $profile->payout_bank_code ?? '',
                'bank_name' => $profile->payout_bank_name ?? '',
                'account_number' => $profile->payout_account_number ?? '',
                'account_name' => $profile->payout_account_name ?? $user->name,
                'has_bank_payout' => ! empty($profile->payout_account_number) && ! empty($profile->payout_bank_code),
            ],
        ]);
    }

    /**
     * Initiate Stripe Express Connect onboarding for artisan payouts.
     */
    public function connectStripeExpress(): SymfonyResponse
    {
        $user = Auth::user();
        $profile = $user?->activeArtisanProfile();
        if (! $user->isArtisan() || ! $profile) {
            return redirect()->route('dashboard');
        }
        if (! $profile->isApproved()) {
            return redirect()->route('artisan.dashboard')->withErrors([
                'kyc' => __('KYC verification approval is required before managing payouts.'),
            ]);
        }

        try {
            $stripe = $this->paymentManager->getGateway('STRIPE');
            if (! $stripe instanceof StripeGateway) {
                throw new PaymentGatewayException('Stripe gateway is unavailable.');
            }

            $res = $stripe->createExpressConnectLink([
                'account_id' => $profile->stripe_connect_id,
                'email' => $user->email,
                'country' => $profile->country_code,
                'artisan_profile_id' => $profile->id,
                'refresh_url' => route('artisan.earnings'),
                'return_url' => route('artisan.payout.stripe.return'),
            ]);
        } catch (PaymentGatewayException $e) {
            return redirect()->back()->withErrors([
                'stripe_connect_id' => $e->getMessage(),
            ]);
        }

        $profile->update([
            'stripe_connect_id' => $res['account_id'],
            'payout_method' => 'STRIPE',
        ]);

        return Inertia::location($res['url']);
    }

    /**
     * Handle return callback from Stripe Express Connect onboarding.
     */
    public function stripeConnectReturn(): RedirectResponse
    {
        $user = Auth::user();
        $profile = $user?->activeArtisanProfile();
        if (! $user || ! $user->isArtisan() || ! $profile || empty($profile->stripe_connect_id)) {
            return redirect()->route('artisan.earnings')->withErrors([
                'stripe_connect_id' => __('Stripe Connect onboarding session could not be verified.'),
            ]);
        }

        try {
            $stripe = $this->paymentManager->getGateway('STRIPE');
            if (! $stripe instanceof StripeGateway) {
                throw new PaymentGatewayException('Stripe gateway is unavailable.');
            }

            $account = $stripe->retrieveConnectAccount($profile->stripe_connect_id);
        } catch (PaymentGatewayException $e) {
            return redirect()->route('artisan.earnings')->withErrors([
                'stripe_connect_id' => $e->getMessage(),
            ]);
        }

        $ready = (bool) ($account['payouts_enabled'] || $account['details_submitted']);
        $profile->update([
            'stripe_payouts_enabled' => $ready,
            'payout_method' => 'STRIPE',
        ]);

        return redirect()->route('artisan.earnings')->with(
            'status',
            $ready
                ? __('Stripe Express payout account connected and verified!')
                : __('Stripe onboarding was started, but additional verification details are still pending.')
        );
    }

    /**
     * Fetch live banks list from Paystack or Flutterwave for payout configuration.
     */
    public function listPayoutBanks(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! $user?->isArtisan() || ! $user->activeArtisanProfile()) {
            return response()->json(['banks' => [], 'error' => 'Unauthorized'], 403);
        }

        return response()->json(['banks' => [], 'manual_iban' => true]);
    }

    /**
     * Save or update artisan EUR payout destination for Stripe or Flutterwave SEPA/IBAN.
     */
    public function updatePayoutSettings(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $profile = $user?->activeArtisanProfile();
        if (! $user->isArtisan() || ! $profile) {
            return redirect()->route('dashboard');
        }
        if (! $profile->isApproved()) {
            return redirect()->route('artisan.dashboard')->withErrors([
                'kyc' => __('KYC verification approval is required before managing payouts.'),
            ]);
        }

        $method = strtoupper((string) $request->input('payout_method', 'STRIPE'));
        if (! in_array($method, ['STRIPE', 'FLUTTERWAVE'], true)) {
            $method = 'STRIPE';
        }

        if ($method === 'STRIPE') {
            $validated = $request->validate([
                'stripe_connect_id' => 'required|string|min:6|max:120',
            ]);

            $profile->update([
                'payout_method' => 'STRIPE',
                'payout_currency' => 'EUR',
                'stripe_connect_id' => trim($validated['stripe_connect_id']),
                'stripe_payouts_enabled' => true,
            ]);

            return redirect()->back()->with('status', __('Stripe Connect payout account saved!'));
        }

        $validated = $request->validate([
            'bank_code' => 'required|string|min:2|max:40',
            'bank_name' => 'nullable|string|max:120',
            'account_number' => 'required|string|min:6|max:40',
            'account_name' => 'required|string|min:2|max:120',
        ]);

        $iban = strtoupper(preg_replace('/\s+/', '', trim($validated['account_number'])));
        $swift = strtoupper(preg_replace('/\s+/', '', trim($validated['bank_code'])));

        if (! preg_match('/^[A-Z]{2}[0-9A-Z]{13,32}$/', $iban)) {
            return redirect()->back()->withInput()->withErrors([
                'account_number' => __('Please enter a valid European IBAN (e.g. IT60X0542811101000000123456).'),
            ]);
        }

        if (! preg_match('/^[A-Z0-9]{8,11}$/', $swift)) {
            return redirect()->back()->withInput()->withErrors([
                'bank_code' => __('Please enter a valid 8 or 11-character SWIFT/BIC code.'),
            ]);
        }

        $bankName = trim((string) ($validated['bank_name'] ?? ''));
        if (strlen($bankName) < 2) {
            return redirect()->back()->withInput()->withErrors([
                'bank_name' => __('Please enter your European bank name for EUR SEPA payouts.'),
            ]);
        }

        $profile->update([
            'payout_method' => 'FLUTTERWAVE',
            'payout_currency' => 'EUR',
            'payout_bank_country' => substr($iban, 0, 2),
            'payout_bank_code' => $swift,
            'payout_bank_name' => $bankName,
            'payout_account_number' => $iban,
            'payout_account_name' => trim($validated['account_name']),
        ]);

        return redirect()->back()->with('status', __('Flutterwave EUR (SEPA / IBAN) payout account saved!'));
    }

    /**
     * Artisan Services & Packages Catalog Console.
     */
    public function services(): Response|RedirectResponse
    {
        $user = Auth::user();
        $profile = $user?->activeArtisanProfile();
        if (! $user->isArtisan() || ! $profile) {
            return redirect()->route('dashboard');
        }

        $services = $profile->services()
            ->with('category')
            ->latest()
            ->get()
            ->map(fn($s) => [
                'id' => $s->id,
                'category_id' => $s->category_id,
                'category_name' => $s->category?->name ?? 'Specialist',
                'category_slug' => $s->category?->slug ?? '',
                'title' => $s->title,
                'description' => $s->description,
                'pricing_type' => $s->pricing_type,
                'price_amount' => $s->price_amount,
                'currency' => $s->currency,
                'duration' => $s->duration,
                'duration_minutes' => $s->duration_minutes,
                'is_active' => (bool) $s->is_active,
            ]);

        $categories = Category::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']);

        $portfolioItems = $profile->portfolioItems()
            ->orderBy('sort_order')
            ->latest()
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'media_url' => $item->media_url,
                'caption' => $item->caption,
            ]);

        return Inertia::render('Artisan/Services', [
            'services' => $services,
            'categories' => $categories,
            'portfolioItems' => $portfolioItems,
            'profile' => [
                'business_name' => $profile->business_name,
                'currency' => $profile->currency ?? 'EUR',
                'cover_image' => $profile->cover_image,
            ],
        ]);
    }

    /**
     * Upload or replace artisan storefront cover banner image.
     */
    public function updateCoverImage(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $profile = $user?->activeArtisanProfile();
        if (! $user?->isArtisan() || ! $profile) {
            return redirect()->route('artisan.dashboard');
        }

        $validated = $request->validate([
            'cover_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $profile->update([
            'cover_image' => $this->storeCoverUpload($profile, $validated['cover_image']),
        ]);

        return redirect()->back()->with('status', __('Storefront cover photo updated!'));
    }

    /**
     * Remove custom storefront cover photo.
     */
    public function deleteCoverImage(): RedirectResponse
    {
        $profile = Auth::user()?->activeArtisanProfile();
        if (! $profile) {
            return redirect()->route('dashboard');
        }

        $this->deleteStoredCover($profile);
        $profile->update(['cover_image' => null]);

        return redirect()->back()->with('status', __('Storefront cover photo removed.'));
    }

    /**
     * Upload a new work sample to the artisan's public portfolio gallery.
     */
    public function storePortfolioItem(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $profile = $user?->activeArtisanProfile();
        if (! $user?->isArtisan() || ! $profile) {
            return redirect()->route('artisan.dashboard');
        }

        if ($profile->portfolioItems()->count() >= 12) {
            return redirect()->back()->withErrors([
                'image' => __('You can display up to 12 portfolio photos.'),
            ]);
        }

        $validated = $request->validate([
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'caption' => 'nullable|string|max:255',
        ]);

        $path = $validated['image']->store('portfolio', 'public');

        $profile->portfolioItems()->create([
            'media_url' => '/storage/' . $path,
            'caption' => $validated['caption'] ?? null,
            'sort_order' => (int) ($profile->portfolioItems()->max('sort_order') ?? 0) + 1,
        ]);

        return redirect()->back()->with('status', __('Portfolio photo added!'));
    }

    /**
     * Remove a portfolio photo from the artisan's gallery.
     */
    public function deletePortfolioItem(PortfolioItem $portfolioItem): RedirectResponse
    {
        $profile = Auth::user()?->activeArtisanProfile();
        if (! $profile || (int) $portfolioItem->artisan_profile_id !== (int) $profile->id) {
            abort(403);
        }

        if ($portfolioItem->media_url && str_starts_with($portfolioItem->media_url, '/storage/portfolio/')) {
            $oldPath = str_replace('/storage/', '', $portfolioItem->media_url);
            Storage::disk('public')->delete($oldPath);
        }

        $portfolioItem->delete();

        return redirect()->back()->with('status', __('Portfolio photo removed.'));
    }

    public function storeService(Request $request): RedirectResponse
    {
        $profile = Auth::user()->activeArtisanProfile();
        if (! $profile) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'pricing_type' => 'required|in:FIXED,HOURLY,STARTING_AT',
            'price_amount' => 'required|integer|min:5|max:50000',
            'duration_minutes' => 'required|integer|min:15|max:1440',
        ]);

        $minutes = (int) $validated['duration_minutes'];
        $durationLabel = $minutes >= 60 && $minutes % 60 === 0
            ? ($minutes / 60) . ($minutes === 60 ? ' hour' : ' hours')
            : $minutes . ' mins';

        Service::create([
            'artisan_profile_id' => $profile->id,
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'pricing_type' => $validated['pricing_type'],
            'price_amount' => (int) $validated['price_amount'],
            'currency' => $profile->currency ?? 'EUR',
            'duration' => $durationLabel,
            'duration_minutes' => $minutes,
            'is_active' => true,
        ]);

        return redirect()->back()->with('status', __('Service package added to your storefront!'));
    }

    public function updateService(Request $request, Service $service): RedirectResponse
    {
        $profile = Auth::user()->activeArtisanProfile();
        if (! $profile || (int) $service->artisan_profile_id !== (int) $profile->id) {
            abort(403);
        }

        if ($request->has('toggle_active')) {
            $service->update(['is_active' => ! $service->is_active]);
            return redirect()->back()->with('status', __('Service status updated.'));
        }

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'pricing_type' => 'required|in:FIXED,HOURLY,STARTING_AT',
            'price_amount' => 'required|integer|min:5|max:50000',
            'duration_minutes' => 'required|integer|min:15|max:1440',
            'is_active' => 'sometimes|boolean',
        ]);

        $minutes = (int) $validated['duration_minutes'];
        $durationLabel = $minutes >= 60 && $minutes % 60 === 0
            ? ($minutes / 60) . ($minutes === 60 ? ' hour' : ' hours')
            : $minutes . ' mins';

        $service->update([
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'pricing_type' => $validated['pricing_type'],
            'price_amount' => (int) $validated['price_amount'],
            'duration' => $durationLabel,
            'duration_minutes' => $minutes,
            'is_active' => $validated['is_active'] ?? $service->is_active,
        ]);

        return redirect()->back()->with('status', __('Service package updated.'));
    }

    public function deleteService(Service $service): RedirectResponse
    {
        $profile = Auth::user()->activeArtisanProfile();
        if (! $profile || (int) $service->artisan_profile_id !== (int) $profile->id) {
            abort(403);
        }

        if (Booking::where('service_id', $service->id)->exists()) {
            $service->update(['is_active' => false]);
            return redirect()->back()->with('status', __('Service has existing bookings and was paused instead of deleted.'));
        }

        $service->delete();

        return redirect()->back()->with('status', __('Service package removed.'));
    }

    /**
     * Availability Schedule & Blocked Dates Console.
     */
    public function schedule(): Response|RedirectResponse
    {
        $user = Auth::user();
        $profile = $user?->activeArtisanProfile();
        if (! $user->isArtisan() || ! $profile) {
            return redirect()->route('dashboard');
        }

        $schedules = $profile->availabilitySchedules()
            ->orderBy('day_of_week')
            ->orderBy('specific_date')
            ->get()
            ->map(fn($s) => [
                'id' => $s->id,
                'day_of_week' => $s->day_of_week,
                'specific_date' => $s->specific_date?->format('Y-m-d'),
                'start_time' => $s->start_time ? substr((string) $s->start_time, 0, 5) : '09:00',
                'end_time' => $s->end_time ? substr((string) $s->end_time, 0, 5) : '18:00',
                'is_blocked' => (bool) $s->is_blocked,
            ]);

        return Inertia::render('Artisan/Schedule', [
            'schedules' => $schedules,
            'profile' => [
                'business_name' => $profile->business_name,
            ],
        ]);
    }

    public function saveSchedule(Request $request): RedirectResponse
    {
        $profile = Auth::user()->activeArtisanProfile();
        if (! $profile) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'mode' => 'required|in:weekly,weekly_batch,block_date',
            'day_of_week' => 'required_if:mode,weekly|nullable|integer|min:0|max:6',
            'specific_date' => 'required_if:mode,block_date|nullable|date|after_or_equal:today',
            'start_time' => 'required_if:mode,weekly|nullable|date_format:H:i',
            'end_time' => 'required_if:mode,weekly|nullable|date_format:H:i|after:start_time',
            'is_blocked' => 'sometimes|boolean',
            'days' => 'required_if:mode,weekly_batch|array',
            'days.*.day_of_week' => 'required_with:days|integer|min:0|max:6',
            'days.*.is_open' => 'required_with:days|boolean',
            'days.*.start_time' => 'nullable|date_format:H:i',
            'days.*.end_time' => 'nullable|date_format:H:i',
        ]);

        if ($validated['mode'] === 'weekly_batch') {
            foreach ($validated['days'] as $day) {
                $isOpen = (bool) $day['is_open'];
                $startTime = $day['start_time'] ?: '09:00';
                $endTime = $day['end_time'] ?: '18:00';

                if ($isOpen && $endTime <= $startTime) {
                    return redirect()->back()->withErrors([
                        'days' => __('Closing time must be after opening time for all open days.'),
                    ]);
                }

                AvailabilitySchedule::updateOrCreate(
                    [
                        'artisan_profile_id' => $profile->id,
                        'day_of_week' => (int) $day['day_of_week'],
                        'specific_date' => null,
                    ],
                    [
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'is_blocked' => ! $isOpen,
                    ]
                );
            }
        } elseif ($validated['mode'] === 'weekly') {
            AvailabilitySchedule::updateOrCreate(
                [
                    'artisan_profile_id' => $profile->id,
                    'day_of_week' => (int) $validated['day_of_week'],
                    'specific_date' => null,
                ],
                [
                    'start_time' => $validated['start_time'],
                    'end_time' => $validated['end_time'],
                    'is_blocked' => (bool) ($validated['is_blocked'] ?? false),
                ]
            );
        } else {
            AvailabilitySchedule::updateOrCreate(
                [
                    'artisan_profile_id' => $profile->id,
                    'specific_date' => $validated['specific_date'],
                ],
                [
                    'day_of_week' => null,
                    'start_time' => '00:00',
                    'end_time' => '23:59',
                    'is_blocked' => true,
                ]
            );
        }

        return redirect()->back()->with('status', __('Availability schedule saved!'));
    }

    public function deleteSchedule(AvailabilitySchedule $schedule): RedirectResponse
    {
        $profile = Auth::user()->activeArtisanProfile();
        if (! $profile || (int) $schedule->artisan_profile_id !== (int) $profile->id) {
            abort(403);
        }

        $schedule->delete();

        return redirect()->back()->with('status', __('Schedule entry removed.'));
    }

    /**
     * Request Payout to Bank via Stripe Connect.
     */
    public function requestPayout(Request $request): RedirectResponse
    {
        $profile = Auth::user()->activeArtisanProfile();

        $released = (float) Transaction::where('artisan_profile_id', $profile->id)
            ->where('type', 'ESCROW_RELEASE')
            ->where('status', 'SUCCEEDED')
            ->selectRaw('COALESCE(SUM(COALESCE(base_amount_eur, amount)), 0) as total_eur')
            ->value('total_eur');

        $payouts = (float) Transaction::where('artisan_profile_id', $profile->id)
            ->where('type', 'PAYOUT')
            ->where('status', 'SUCCEEDED')
            ->selectRaw('COALESCE(SUM(COALESCE(base_amount_eur, amount)), 0) as total_eur')
            ->value('total_eur');

        $availableBalanceEur = max(0, round($released - $payouts, 2));

        if ($availableBalanceEur < 20) {
            return redirect()->back()->withErrors(['amount' => 'Minimum withdrawal amount is €20.00 equivalent.']);
        }

        $gateway = strtoupper((string) ($request->input('gateway') ?: ($profile->payout_method ?: PlatformSetting::getActiveGateway())));
        if (! in_array($gateway, ['STRIPE', 'FLUTTERWAVE'], true)) {
            $gateway = PlatformSetting::getActiveGateway();
        }

        $payoutCurrency = 'EUR';
        $payoutAmount = $availableBalanceEur;

        try {
            $payoutResult = $this->paymentManager->payoutArtisan(
                $gateway,
                [
                    'stripe_connect_id' => $profile->stripe_connect_id,
                    'bank_account_number' => $profile->payout_account_number,
                    'bank_code' => $profile->payout_bank_code,
                    'bank_name' => $profile->payout_bank_name,
                    'bank_country' => $profile->payout_bank_country,
                    'payout_currency' => 'EUR',
                    'beneficiary_name' => $profile->payout_account_name ?: $profile->user?->name,
                    'user_id' => $profile->user_id,
                ],
                (float) $payoutAmount,
                'EUR'
            );
        } catch (PaymentGatewayException $e) {
            return redirect()->back()->withErrors([
                'gateway' => $e->getMessage(),
            ]);
        }

        $transferId = $payoutResult['transfer_id'] ?? ('po_' . uniqid());

        Transaction::create([
            'artisan_profile_id' => $profile->id,
            'type' => 'PAYOUT',
            'amount' => $payoutAmount,
            'currency' => $payoutCurrency,
            'base_amount_eur' => $availableBalanceEur,
            'gateway' => $gateway,
            'gateway_reference' => $transferId,
            'stripe_transfer_id' => $gateway === 'STRIPE' ? $transferId : null,
            'status' => 'SUCCEEDED',
        ]);

        $symbol = CurrencyService::symbol($payoutCurrency);
        $formattedAmount = number_format($payoutAmount, 2);

        return redirect()->back()->with('status', "Payout of {$symbol}{$formattedAmount} ({$payoutCurrency}) successfully transferred to your connected bank account.");
    }
}
