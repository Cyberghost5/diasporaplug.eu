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
            ->subject(__('KYC Verification Approved — Your Storefront Is Live | DiasporaPlug EU'))
            ->greeting(__('Congratulations, :name!', ['name' => $notifiable->name]))
            ->line(__('Your KYC identity and residential address verification for **:business** has been approved by our Compliance team.', ['business' => $this->artisan->business_name]))
            ->line(__('Your storefront now carries the **KYC Verified** badge and can receive client bookings backed by **Secure Payment Protection (funds held safely until job completion)** with payouts via **Stripe Connect**.'))
            ->action(__('Open Artisan Studio'), route('artisan.dashboard'))
            ->line(__('Need any assistance getting started? Reach our team anytime at support@diasporaplug.eu.'))
            ->salutation(__("Warm regards,\nThe DiasporaPlug EU Compliance Team"));
    }
}
