<?php

namespace App\Notifications;

use App\Models\ArtisanProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ArtisanKycApprovedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly ArtisanProfile $artisan
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('KYC Verification Approved — Your Storefront Is Live | DiasporaPlug EU')
            ->greeting("Congratulations, {$notifiable->name}!")
            ->line("Your KYC identity and residential address verification for **{$this->artisan->business_name}** has been approved by our Compliance team.")
            ->line('Your storefront now carries the **KYC Verified** badge and can receive client bookings backed by **Secure Payment Protection (funds held safely until job completion)** with payouts via **Stripe Connect**.')
            ->action('Open Artisan Studio', route('artisan.dashboard'))
            ->line('Need any assistance getting started? Reach our team anytime at support@diasporaplug.eu.')
            ->salutation("Warm regards,\nThe DiasporaPlug EU Compliance Team");
    }
}
