<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        VerifyEmail::toMailUsing(function ($notifiable, $url) {
            return (new MailMessage)
                ->subject('Verify Your Email Address | DiasporaPlug EU')
                ->greeting("Hello {$notifiable->name}!")
                ->line('Welcome to **DiasporaPlug EU** — your trusted hub connecting the African and Caribbean diaspora with vetted cultural specialists, native cooks, master barbers, bespoke tailors, and express logistics across Europe.')
                ->line('To activate your account and start exploring verified services with Secure Payment Protection (funds held safely until job completion), please confirm your email address by clicking the button below:')
                ->action('Verify Email Address', $url)
                ->line('This security verification link will expire in 60 minutes.')
                ->line('If you did not create an account on DiasporaPlug EU, no further action is required.')
                ->salutation("Warm regards,\nThe DiasporaPlug EU Team");
        });
    }
}
