<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Notifications\Concerns\FormatsBookingMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingCompletedArtisanNotification extends Notification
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
        $clientName = $this->booking->client?->name ?? 'The client';
        $serviceTitle = $this->formatServiceTitle($this->booking);
        $released = $this->formatMoney((float) $this->booking->subtotal_amount, $this->booking->currency ?? 'EUR');

        return (new MailMessage)
            ->subject(__('Job Completed & Funds Released (:ref) | DiasporaPlug EU', ['ref' => $this->booking->booking_reference]))
            ->greeting(__('Congratulations, :name!', ['name' => $notifiable->name]))
            ->line(__('**:client**’s order **:ref** (:service) is complete and **:amount** has been released into your withdrawable balance.', [
                'client' => $clientName,
                'ref' => $this->booking->booking_reference,
                'service' => $serviceTitle,
                'amount' => $released,
            ]))
            ->line(__('You can review your updated ledger and withdraw your available balance anytime from your Earnings & Payouts page.'))
            ->action(__('View Earnings & Payouts'), route('artisan.earnings'))
            ->salutation(__("Warm regards,\nThe DiasporaPlug EU Team"));
    }
}
