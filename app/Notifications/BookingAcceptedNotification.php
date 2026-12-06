<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Notifications\Concerns\FormatsBookingMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingAcceptedNotification extends Notification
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
        $providerName = $this->booking->artisanProfile?->business_name ?? 'Your provider';
        $serviceTitle = $this->formatServiceTitle($this->booking);
        $date = $this->formatScheduleDate($this->booking);

        return (new MailMessage)
            ->subject(__('Order Accepted by :provider (:ref) | DiasporaPlug EU', [
                'provider' => $providerName,
                'ref' => $this->booking->booking_reference,
            ]))
            ->greeting(__('Hello :name!', ['name' => $notifiable->name]))
            ->line(__('Good news! **:provider** has accepted your order and your booking is now **Confirmed**.', ['provider' => $providerName]))
            ->line(__('**Reference:** :ref', ['ref' => $this->booking->booking_reference]))
            ->line(__('**Service / Item:** :service', ['service' => $serviceTitle]))
            ->line(__('**Scheduled Date:** :date', ['date' => $date]))
            ->line(__('**Location:** :address', ['address' => $this->booking->service_address]))
            ->line(__('You can coordinate anytime via in-app messaging and confirm job completion once your order has been fulfilled.'))
            ->action(__('View Confirmed Booking'), route('bookings.show', $this->booking->booking_reference))
            ->salutation(__("Warm regards,\nThe DiasporaPlug EU Team"));
    }
}
