<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\Review;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReviewSubmittedArtisanNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Review $review,
        public readonly Booking $booking
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $clientName = $this->booking->client?->name ?? 'A client';
        $stars = str_repeat('★', max(1, (int) $this->review->rating)) . str_repeat('☆', max(0, 5 - (int) $this->review->rating));

        return (new MailMessage)
            ->subject(__('New :rating-Star Client Review Received | DiasporaPlug EU', ['rating' => (int) $this->review->rating]))
            ->greeting(__('Hello :name!', ['name' => $notifiable->name]))
            ->line(__('**:client** left a new verified review for **:service** (Reference: :ref).', [
                'client' => $clientName,
                'service' => $this->review->service_title,
                'ref' => $this->booking->booking_reference,
            ]))
            ->line(__('**Rating:** :stars (:rating/5)', [
                'stars' => $stars,
                'rating' => (int) $this->review->rating,
            ]))
            ->line('“' . $this->review->comment . '”')
            ->line(__('You can publish a public response directly from your Order Management dashboard.'))
            ->action(__('View & Reply to Review'), route('artisan.orders'))
            ->salutation(__("Warm regards,\nThe DiasporaPlug EU Team"));
    }
}
