<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Notifications\Concerns\FormatsBookingMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingDeclinedNotification extends Notification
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
        $providerName = $this->booking->artisanProfile?->business_name ?? 'The provider';
        $serviceTitle = $this->formatServiceTitle($this->booking);
        $refundAmount = $this->formatMoney((float) $this->booking->total_amount, $this->booking->currency ?? 'EUR');

        return (new MailMessage)
            ->subject(__('Booking Declined & Refund Issued (:ref) | DiasporaPlug EU', ['ref' => $this->booking->booking_reference]))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('**:provider** was unable to fulfill booking **:ref** (:service) at this time.', [
                'provider' => $providerName,
                'ref' => $this->booking->booking_reference,
                'service' => $serviceTitle,
            ]))
            ->line(__('A full refund of **:amount** has been issued automatically to your original payment method.', ['amount' => $refundAmount]))
            ->action(__('Browse Verified Providers'), route('explore'))
            ->salutation(__("Warm regards,\nThe DiasporaPlug EU Team"));
    }
}
