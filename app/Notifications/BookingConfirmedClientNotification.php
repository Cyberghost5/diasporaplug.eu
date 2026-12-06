<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Notifications\Concerns\FormatsBookingMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmedClientNotification extends Notification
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
        $total = $this->formatMoney((float) $this->booking->total_amount, $this->booking->currency ?? 'EUR');
        $date = $this->formatScheduleDate($this->booking);

        return (new MailMessage)
            ->subject(__('Booking Confirmed & Payment Protected (:ref) | DiasporaPlug EU', ['ref' => $this->booking->booking_reference]))
            ->greeting(__('Hello :name!', ['name' => $notifiable->name]))
            ->line(__('Your booking with **:provider** has been paid and confirmed under **Secure Payment Protection**.', ['provider' => $providerName]))
            ->line(__('**Reference:** :ref', ['ref' => $this->booking->booking_reference]))
            ->line(__('**Service / Item:** :service', ['service' => $serviceTitle]))
            ->line(__('**Scheduled For:** :date', ['date' => $date]))
            ->line(__('**Location:** :address', ['address' => $this->booking->service_address]))
            ->line(__('**Total Paid (Protected):** :total', ['total' => $total]))
            ->line(__('Your funds remain safely held until the order is fulfilled. :provider has been notified to accept your booking.', ['provider' => $providerName]))
            ->action(__('View Booking Details'), route('bookings.show', $this->booking->booking_reference))
            ->salutation(__("Warm regards,\nThe DiasporaPlug EU Team"));
    }
}
