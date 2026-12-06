<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Notifications\Concerns\FormatsBookingMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingCompletedClientNotification extends Notification
{
    use FormatsBookingMail, Queueable;

    public function __construct(
        public readonly Booking $booking
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $providerName = $this->booking->artisanProfile?->business_name ?? 'your provider';
        $serviceTitle = $this->formatServiceTitle($this->booking);

        return (new MailMessage)
            ->subject(__('Job Completed - Thank You (:ref) | DiasporaPlug EU', ['ref' => $this->booking->booking_reference]))
            ->greeting(__('Hello :name!', ['name' => $notifiable->name]))
            ->line(__('Your booking **:ref** for **:service** with **:provider** is now marked **Completed**.', [
                'ref' => $this->booking->booking_reference,
                'service' => $serviceTitle,
                'provider' => $providerName,
            ]))
            ->line(__('The protected payment has been released to :provider. Share your experience by leaving a verified star rating and review!', ['provider' => $providerName]))
            ->action(__('Leave a Review'), route('bookings.show', $this->booking->booking_reference))
            ->salutation(__("Warm regards,\nThe DiasporaPlug EU Team"));
    }
}
