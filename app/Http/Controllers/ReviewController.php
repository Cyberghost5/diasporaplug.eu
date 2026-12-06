<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Review;
use App\Notifications\ReviewSubmittedArtisanNotification;
use App\Support\SafeNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    /**
     * Submit a rating and review for a completed booking.
     */
    public function store(Request $request, string $reference): RedirectResponse
    {
        $user = Auth::user();

        $booking = Booking::with(['artisanProfile.user', 'service', 'client'])
            ->where('booking_reference', $reference)
            ->where('client_id', $user->id)
            ->firstOrFail();

        if ($booking->status !== 'COMPLETED') {
            return redirect()->back()->withErrors([
                'review' => 'You can only review bookings that have been successfully completed and released.',
            ]);
        }

        if (Review::where('booking_id', $booking->id)->exists()) {
            return redirect()->back()->withErrors([
                'review' => 'You have already submitted a review for this booking.',
            ]);
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|min:5|max:1500',
        ]);

        $review = Review::create([
            'booking_id' => $booking->id,
            'client_id' => $user->id,
            'artisan_profile_id' => $booking->artisan_profile_id,
            'rating' => $validated['rating'],
            'service_title' => $booking->service?->title ?? 'Professional Service',
            'comment' => $validated['comment'],
        ]);

        // Recalculate artisan average rating & review count
        $artisanProfile = $booking->artisanProfile;
        if ($artisanProfile) {
            $avgRating = Review::where('artisan_profile_id', $artisanProfile->id)->avg('rating');
            $totalCount = Review::where('artisan_profile_id', $artisanProfile->id)->count();

            $artisanProfile->update([
                'average_rating' => round($avgRating, 2),
                'total_reviews' => $totalCount,
            ]);

            SafeNotifier::send(
                $artisanProfile->user,
                new ReviewSubmittedArtisanNotification($review, $booking)
            );
        }

        return redirect()->back()->with('status', 'Thank you! Your verified review has been posted.');
    }

    /**
     * Artisan responds to a client review.
     */
    public function reply(Request $request, Review $review): RedirectResponse
    {
        $user = Auth::user();

        // Check if user is owner of the artisan profile
        if (! $user->artisanProfile || $user->artisanProfile->id !== $review->artisan_profile_id) {
            abort(403, 'Unauthorized. Only the service provider can reply to this review.');
        }

        $validated = $request->validate([
            'artisan_reply' => 'required|string|min:3|max:1000',
        ]);

        $review->update([
            'artisan_reply' => $validated['artisan_reply'],
        ]);

        return redirect()->back()->with('status', 'Your response has been published.');
    }
}
