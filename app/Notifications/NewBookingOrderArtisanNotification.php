<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Notifications\Concerns\FormatsBookingMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewBookingOrderArtisanNotification extends Notification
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
        $clientName = $this->booking->client?->name ?? 'A client';
        $serviceTitle = $this->formatServiceTitle($this->booking);
        $payout = $this->formatMoney((float) $this->booking->subtotal_amount, $this->booking->currency ?? 'EUR');
        $date = $this->formatScheduleDate($this->booking);

        $mail = (new MailMessage)
            ->subject(__('New Paid Order Received (:ref) | DiasporaPlug EU', ['ref' => $this->booking->booking_reference]))
            ->greeting(__('Hello :name!', ['name' => $notifiable->name]))
            ->line(__('Great news! **:client** has placed a paid booking backed by Secure Payment Protection.', ['client' => $clientName]))
            ->line(__('**Reference:** :ref', ['ref' => $this->booking->booking_reference]))
            ->line(__('**Service / Item:** :service', ['service' => $serviceTitle]))
            ->line(__('**Requested Date:** :date', ['date' => $date]))
            ->line(__('**Location:** :address', ['address' => $this->booking->service_address]))
            ->line(__('**Protected Payout Value:** :payout', ['payout' => $payout]));

        if (! empty($this->booking->client_notes)) {
            $mail->line(__('**Client Notes:** :notes', ['notes' => $this->booking->client_notes]));
        }

        return $mail
            ->line(__('Please review and accept this order in your Order Management dashboard.'))
            ->action(__('Review & Accept Order'), route('artisan.orders'))
            ->salutation(__("Warm regards,\nThe DiasporaPlug EU Team"));
    }
}
