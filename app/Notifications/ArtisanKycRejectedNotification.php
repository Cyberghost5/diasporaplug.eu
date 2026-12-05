<?php

namespace App\Notifications;

use App\Models\ArtisanProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ArtisanKycRejectedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly ArtisanProfile $artisan,
        public readonly ?string $reason = null
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Action Required: KYC Verification Update | DiasporaPlug EU')
            ->greeting("Hello {$notifiable->name},")
            ->line("Thank you for submitting your KYC documents for **{$this->artisan->business_name}**. Our Compliance team could not approve your submission yet.");

        if (! empty($this->reason)) {
            $mail->line("**Reviewer Feedback:** {$this->reason}");
        }

        return $mail
            ->line('Please review the feedback above and upload updated, legible Government ID or Proof of European Address documents in your Onboarding Portal.')
            ->action('Update & Resubmit KYC Documents', route('artisan.onboarding'))
            ->line('If you have questions about acceptable documents, reply or contact us at support@diasporaplug.eu.')
            ->salutation("Warm regards,\nThe DiasporaPlug EU Compliance Team");
    }
}
