<?php

namespace App\Support;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class SafeNotifier
{
    /**
     * Dispatch a notification safely without breaking checkout callbacks or webhooks if SMTP fails.
     */
    public static function send(?object $notifiable, Notification $notification): void
    {
        if (! $notifiable || empty($notifiable->email)) {
            return;
        }

        try {
            $notifiable->notify($notification);
        } catch (\Throwable $e) {
            Log::warning('Notification email delivery failed', [
                'notification' => $notification::class,
                'recipient_id' => $notifiable->id ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
