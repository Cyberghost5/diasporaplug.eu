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
            ->subject(__('Action Required: KYC Verification Update | DiasporaPlug EU'))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('Thank you for submitting your KYC documents for **:business**. Our Compliance team could not approve your submission yet.', ['business' => $this->artisan->business_name]));

        if (! empty($this->reason)) {
            $mail->line(__('**Reviewer Feedback:** :reason', ['reason' => $this->reason]));
        }

        return $mail
            ->line(__('Please review the feedback above and upload updated, legible Government ID or Proof of European Address documents in your Onboarding Portal.'))
            ->action(__('Update & Resubmit KYC Documents'), route('artisan.onboarding'))
            ->line(__('If you have questions about acceptable documents, reply or contact us at support@diasporaplug.eu.'))
            ->salutation(__("Warm regards,\nThe DiasporaPlug EU Compliance Team"));
    }
}
