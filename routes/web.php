<?php

use App\Http\Controllers\AdminAffiliateController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminRoleController;
use App\Http\Controllers\AffiliateController;
use App\Http\Controllers\ArtisanController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Public Showcase & Marketplace Routes
Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');
Route::post('/currency', [CurrencyController::class, 'update'])->name('currency.update');
Route::post('/waitlist', [PublicPageController::class, 'submitWaitlist'])->name('waitlist.submit');
Route::get('/explore', [PublicPageController::class, 'explore'])->name('explore');
Route::get('/artisans/{slug}', [PublicPageController::class, 'artisan'])->name('artisan.show');
Route::get('/membership', [PublicPageController::class, 'pricing'])->name('pricing');
Route::get('/pricing', [PublicPageController::class, 'pricing']);
Route::get('/how-it-works', [PublicPageController::class, 'howItWorks'])->name('how-it-works');
Route::get('/become-an-artisan', [PublicPageController::class, 'becomeArtisan'])->name('artisan.apply');
Route::get('/contact', [PublicPageController::class, 'contact'])->name('contact');
Route::post('/contact', [PublicPageController::class, 'submitContact'])
    ->middleware('throttle:6,1')
    ->name('contact.submit');

// Affiliate Portal & Invite Tracking
Route::middleware('auth')->get('/affiliate', [AffiliateController::class, 'dashboard'])->name('affiliate.dashboard');
Route::get('/affiliate/login', fn () => redirect()->route('login'));
Route::get('/affiliate/{code}', [AffiliateController::class, 'track'])
    ->where('code', '[A-Za-z0-9_-]+')
    ->name('affiliate.track');

// Legal & Compliance
Route::get('/privacy', [PublicPageController::class, 'privacy'])->name('privacy');
Route::get('/terms', [PublicPageController::class, 'terms'])->name('terms');
Route::get('/cookies', [PublicPageController::class, 'cookies'])->name('cookies');

// Public Payment Gateway Webhooks (CSRF-exempt, cryptographically signed)
Route::post('/webhooks/stripe', [PaymentWebhookController::class, 'stripe'])->name('webhooks.stripe');
Route::post('/webhooks/paystack', [PaymentWebhookController::class, 'paystack'])->name('webhooks.paystack');
Route::post('/webhooks/flutterwave', [PaymentWebhookController::class, 'flutterwave'])->name('webhooks.flutterwave');

// Fallback media routes for uploaded media when storage symlink is unavailable
Route::get('/storage/avatars/{filename}', function (string $filename) {
    $safeName = basename($filename);
    abort_unless(preg_match('/^[A-Za-z0-9._-]+$/', $safeName) === 1, 404);

    $relativePath = 'avatars/' . $safeName;
    abort_unless(\Illuminate\Support\Facades\Storage::disk('public')->exists($relativePath), 404);

    return \Illuminate\Support\Facades\Storage::disk('public')->response($relativePath);
})->name('avatars.show');

Route::get('/storage/storefronts/{filename}', function (string $filename) {
    $safeName = basename($filename);
    abort_unless(preg_match('/^[A-Za-z0-9._-]+$/', $safeName) === 1, 404);

    $relativePath = 'storefronts/' . $safeName;
    abort_unless(\Illuminate\Support\Facades\Storage::disk('public')->exists($relativePath), 404);

    return \Illuminate\Support\Facades\Storage::disk('public')->response($relativePath);
})->name('storefronts.show');

Route::get('/storage/portfolio/{filename}', function (string $filename) {
    $safeName = basename($filename);
    abort_unless(preg_match('/^[A-Za-z0-9._-]+$/', $safeName) === 1, 404);

    $relativePath = 'portfolio/' . $safeName;
    abort_unless(\Illuminate\Support\Facades\Storage::disk('public')->exists($relativePath), 404);

    return \Illuminate\Support\Facades\Storage::disk('public')->response($relativePath);
})->name('portfolio.show');

// Authenticated Client & Provider Routes (Email Verification Required for Subscriptions, Seller Operations & Payouts)
Route::middleware(['auth', 'verified'])->group(function () {
    // Client Subscriptions
    Route::get('/subscription', [SubscriptionController::class, 'show'])->name('subscription.show');
    Route::post('/subscription', [SubscriptionController::class, 'subscribe'])->name('subscription.subscribe');
    Route::get('/subscription/callback', [SubscriptionController::class, 'callback'])->name('subscription.callback');
    Route::post('/subscription/cancel', [SubscriptionController::class, 'cancel'])->name('subscription.cancel');

    // Reviews Replies (Artisan)
    Route::post('/reviews/{review}/reply', [ReviewController::class, 'reply'])->name('reviews.reply');

    // Artisan Live Operations & Payouts (Require Verified Email)
    Route::post('/artisan/become-vendor', [ArtisanController::class, 'becomeVendor'])->name('artisan.become');
    Route::get('/artisan/services', [ArtisanController::class, 'services'])->name('artisan.services');
    Route::post('/artisan/services', [ArtisanController::class, 'storeService'])->name('artisan.services.store');
    Route::put('/artisan/services/{service}', [ArtisanController::class, 'updateService'])->name('artisan.services.update');
    Route::delete('/artisan/services/{service}', [ArtisanController::class, 'deleteService'])->name('artisan.services.delete');
    Route::post('/artisan/storefront/cover', [ArtisanController::class, 'updateCoverImage'])->name('artisan.storefront.cover');
    Route::delete('/artisan/storefront/cover', [ArtisanController::class, 'deleteCoverImage'])->name('artisan.storefront.cover.delete');
    Route::post('/artisan/portfolio', [ArtisanController::class, 'storePortfolioItem'])->name('artisan.portfolio.store');
    Route::delete('/artisan/portfolio/{portfolioItem}', [ArtisanController::class, 'deletePortfolioItem'])->name('artisan.portfolio.delete');
    Route::get('/artisan/schedule', [ArtisanController::class, 'schedule'])->name('artisan.schedule');
    Route::post('/artisan/schedule', [ArtisanController::class, 'saveSchedule'])->name('artisan.schedule.save');
    Route::delete('/artisan/schedule/{schedule}', [ArtisanController::class, 'deleteSchedule'])->name('artisan.schedule.delete');
    Route::get('/artisan/orders', [ArtisanController::class, 'orders'])->name('artisan.orders');
    Route::post('/artisan/orders/{reference}/respond', [ArtisanController::class, 'respondToOrder'])->name('artisan.orders.respond');
    Route::get('/artisan/earnings', [ArtisanController::class, 'earnings'])->name('artisan.earnings');
    Route::get('/artisan/payout-banks', [ArtisanController::class, 'listPayoutBanks'])->name('artisan.payout.banks');
    Route::post('/artisan/payout-settings/stripe/connect', [ArtisanController::class, 'connectStripeExpress'])->name('artisan.payout.stripe.connect');
    Route::get('/artisan/payout-settings/stripe/return', [ArtisanController::class, 'stripeConnectReturn'])->name('artisan.payout.stripe.return');
    Route::post('/artisan/payout-settings', [ArtisanController::class, 'updatePayoutSettings'])->name('artisan.payout.settings');
    Route::post('/artisan/payout', [ArtisanController::class, 'requestPayout'])->name('artisan.payout.request');
});

// Accessible Immediately After Signup/Login (Customer Checkout, Messaging, Reviews & Onboarding Drafts)
Route::middleware('auth')->group(function () {
    // Client Bookings & Escrow
    Route::get('/bookings/checkout/{service}', [BookingController::class, 'checkout'])->name('bookings.checkout');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/callback', [BookingController::class, 'callback'])->name('bookings.callback');
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{reference}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{reference}/complete', [BookingController::class, 'complete'])->name('bookings.complete');
    Route::post('/bookings/{reference}/dispute', [BookingController::class, 'dispute'])->name('bookings.dispute');

    // In-App Messaging
    Route::get('/messages', [ChatController::class, 'index'])->name('messages.index');
    Route::get('/messages/poll', [ChatController::class, 'poll'])->name('messages.poll');
    Route::post('/messages/start', [ChatController::class, 'start'])->name('messages.start');
    Route::post('/messages/{conversation}', [ChatController::class, 'store'])->name('messages.store');

    // Client Reviews
    Route::post('/bookings/{reference}/reviews', [ReviewController::class, 'store'])->name('reviews.store');

    Route::get('/dashboard', [BookingController::class, 'clientDashboard'])->name('dashboard');
    Route::get('/artisan/onboarding', [ArtisanController::class, 'onboarding'])->name('artisan.onboarding');
    Route::post('/artisan/onboarding/draft', [ArtisanController::class, 'saveOnboardingDraft'])->name('artisan.onboarding.draft');
    Route::post('/artisan/kyc', [ArtisanController::class, 'submitKyc'])->name('artisan.kyc.submit');
    Route::get('/artisan/dashboard', [ArtisanController::class, 'dashboard'])->name('artisan.dashboard');
    Route::post('/artisan/profiles/switch', [ArtisanController::class, 'switchProfile'])->name('artisan.profiles.switch');
    Route::post('/artisan/profiles', [ArtisanController::class, 'storeSecondProfile'])->name('artisan.profiles.store');
    Route::get('/artisan/business', [ArtisanController::class, 'editBusiness'])->name('artisan.business.edit');
    Route::post('/artisan/business', [ArtisanController::class, 'updateBusiness'])->name('artisan.business.update');

    // User Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('/impersonation/stop', [AdminController::class, 'stopImpersonation'])
        ->name('impersonation.stop');
    Route::patch('/profile/phone', [ProfileController::class, 'updatePhone'])
        ->name('profile.phone.update');
});

// Admin Console (Restricted by role & granular permissions)
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])
        ->middleware('admin:view_dashboard')
        ->name('dashboard');

    Route::middleware('admin:manage_kyc')->group(function () {
        Route::get('/kyc', [AdminController::class, 'kyc'])->name('kyc');
        Route::get('/kyc/{artisan}/documents/{type}/view', [AdminController::class, 'viewKycDocument'])
            ->whereIn('type', ['id', 'selfie', 'address'])
            ->name('kyc.document.view');
        Route::get('/kyc/{artisan}/documents/{type}/download', [AdminController::class, 'downloadKycDocument'])
            ->whereIn('type', ['id', 'selfie', 'address'])
            ->name('kyc.document.download');
        Route::post('/kyc/{artisan}/approve', [AdminController::class, 'approveKyc'])->name('kyc.approve');
        Route::post('/kyc/{artisan}/reject', [AdminController::class, 'rejectKyc'])->name('kyc.reject');
        Route::post('/kyc/{artisan}/toggle-directory', [AdminController::class, 'toggleArtisanDirectoryVisibility'])->name('kyc.toggle-directory');
    });

    Route::middleware('admin:manage_disputes')->group(function () {
        Route::get('/disputes', [AdminController::class, 'disputes'])->name('disputes');
        Route::post('/disputes/{dispute}/resolve', [AdminController::class, 'resolveDispute'])->name('disputes.resolve');
    });

    Route::middleware('admin:manage_users')->group(function () {
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::get('/users/{user}', [AdminController::class, 'showUser'])->name('users.show');
        Route::post('/users/{user}/toggle-suspension', [AdminController::class, 'toggleUserSuspension'])->name('users.toggle-suspension');
        Route::post('/users/{user}/toggle-directory', [AdminController::class, 'toggleUserDirectoryVisibility'])->name('users.toggle-directory');
        Route::post('/users/{user}/subscription', [AdminController::class, 'updateUserSubscription'])->name('users.subscription.update');
        Route::post('/users/{user}/impersonate', [AdminController::class, 'impersonateUser'])->name('users.impersonate');
    });

    Route::middleware('admin:manage_categories')->group(function () {
        Route::get('/categories', [AdminController::class, 'categories'])->name('categories');
        Route::post('/categories', [AdminController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{category}', [AdminController::class, 'updateCategory'])->name('categories.update');
        Route::post('/categories/{category}/toggle', [AdminController::class, 'toggleCategoryStatus'])->name('categories.toggle');
        Route::delete('/categories/{category}', [AdminController::class, 'deleteCategory'])->name('categories.delete');
    });

    Route::middleware('admin:manage_affiliates')->group(function () {
        Route::get('/affiliates', [AdminAffiliateController::class, 'index'])->name('affiliates.index');
        Route::post('/affiliates/settings', [AdminAffiliateController::class, 'updateSettings'])->name('affiliates.settings');
        Route::post('/affiliates', [AdminAffiliateController::class, 'store'])->name('affiliates.store');
        Route::put('/affiliates/{affiliate}', [AdminAffiliateController::class, 'update'])->name('affiliates.update');
        Route::post('/affiliates/{affiliate}/toggle', [AdminAffiliateController::class, 'toggle'])->name('affiliates.toggle');
        Route::post('/affiliates/{affiliate}/settle', [AdminAffiliateController::class, 'settleApproved'])->name('affiliates.settle');
        Route::post('/affiliates/referrals/{referral}/paid', [AdminAffiliateController::class, 'markReferralPaid'])->name('affiliates.referrals.paid');
    });

    Route::middleware('admin:manage_cms')->group(function () {
        Route::get('/cms', [AdminController::class, 'cms'])->name('cms');
        Route::post('/cms/contact', [AdminController::class, 'updateContactSettings'])->name('cms.contact.update');
        Route::post('/cms', [AdminController::class, 'saveCms'])->name('cms.save');
        Route::delete('/cms/{cms}', [AdminController::class, 'deleteCms'])->name('cms.delete');
    });

    Route::middleware('admin:manage_settings')->group(function () {
        Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
        Route::post('/settings/gateways', [AdminController::class, 'updateGatewaySettings'])->name('settings.gateways');
    });

    Route::middleware('admin:manage_admins')->group(function () {
        Route::get('/roles', [AdminRoleController::class, 'index'])->name('roles.index');
        Route::post('/roles', [AdminRoleController::class, 'storeRole'])->name('roles.store');
        Route::put('/roles/{role}', [AdminRoleController::class, 'updateRole'])->name('roles.update');
        Route::delete('/roles/{role}', [AdminRoleController::class, 'deleteRole'])->name('roles.delete');
        Route::post('/admins', [AdminRoleController::class, 'storeAdmin'])->name('admins.store');
        Route::put('/admins/{user}', [AdminRoleController::class, 'updateAdmin'])->name('admins.update');
        Route::delete('/admins/{user}', [AdminRoleController::class, 'deleteAdmin'])->name('admins.delete');
    });
});

require __DIR__.'/auth.php';
