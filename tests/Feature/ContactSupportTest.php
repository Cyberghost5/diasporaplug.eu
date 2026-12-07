<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\User;
use App\Notifications\SupportContactMessageNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContactSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_support_page_renders_default_channels_and_social_links(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ContactSupport')
                ->where('contact.support_email', 'support@diasporaplug.eu')
                ->where('contact.whatsapp_direct_contact', '+33 1 86 95 00 00')
                ->where('contact.whatsapp_direct_url', 'https://wa.me/33186950000')
                ->where('contact.whatsapp_channel_url', 'https://whatsapp.com/channel/diasporaplug')
                ->where('contact.social_instagram', 'https://instagram.com/diasporaplug.eu')
                ->where('contact.social_facebook', 'https://facebook.com/diasporaplug.eu')
                ->where('contact.social_x', 'https://x.com/diasporaplug_eu')
                ->where('contact.social_tiktok', 'https://tiktok.com/@diasporaplug.eu')
                ->where('contact.social_youtube', 'https://youtube.com/@diasporaplug')
                ->where('contact.social_linkedin', 'https://linkedin.com/company/diasporaplug')
            );
    }

    public function test_admin_can_update_contact_whatsapp_and_social_links_and_non_admin_is_blocked(): void
    {
        $client = User::factory()->create(['role' => 'CLIENT', 'email_verified_at' => now()]);
        $admin = User::factory()->create(['role' => 'ADMIN', 'email_verified_at' => now()]);

        $this->actingAs($client)
            ->post(route('admin.cms.contact.update'), [
                'support_email' => 'hack@example.com',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.cms'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Cms')
                ->has('contactSettings.support_email')
            );

        $this->actingAs($admin)
            ->post(route('admin.cms.contact.update'), [
                'support_email' => 'concierge@diasporaplug.eu',
                'support_hours' => 'Daily, 08:00 – 22:00 CET',
                'whatsapp_direct_contact' => '+49 170 5550199',
                'whatsapp_channel_url' => 'https://whatsapp.com/channel/0029VaDiaspora',
                'social_instagram' => 'https://instagram.com/diasporaplug.official',
                'social_facebook' => 'https://facebook.com/diasporaplug.official',
                'social_x' => 'https://x.com/diasporaplugEU',
                'social_tiktok' => '',
                'social_youtube' => 'https://youtube.com/@diasporaplugEU',
                'social_linkedin' => 'https://linkedin.com/company/diasporaplug-eu',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->get(route('contact'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ContactSupport')
                ->where('contact.support_email', 'concierge@diasporaplug.eu')
                ->where('contact.support_hours', 'Daily, 08:00 – 22:00 CET')
                ->where('contact.whatsapp_direct_contact', '+49 170 5550199')
                ->where('contact.whatsapp_direct_url', 'https://wa.me/491705550199')
                ->where('contact.whatsapp_channel_url', 'https://whatsapp.com/channel/0029VaDiaspora')
                ->where('contact.social_instagram', 'https://instagram.com/diasporaplug.official')
                ->where('contact.social_facebook', 'https://facebook.com/diasporaplug.official')
                ->where('contact.social_x', 'https://x.com/diasporaplugEU')
                ->where('contact.social_tiktok', '')
                ->where('contact.social_youtube', 'https://youtube.com/@diasporaplugEU')
                ->where('contact.social_linkedin', 'https://linkedin.com/company/diasporaplug-eu')
                ->where('siteContact.support_email', 'concierge@diasporaplug.eu')
                ->where('siteContact.whatsapp_direct_url', 'https://wa.me/491705550199')
            );
    }

    public function test_visitor_can_submit_support_inquiry_to_configured_support_email(): void
    {
        Notification::fake();

        PlatformSetting::set('support_email', 'helpdesk@diasporaplug.eu', 'contact');

        $this->post(route('contact.submit'), [
            'name' => 'Tunde Bakare',
            'email' => 'tunde@example.com',
            'subject' => 'Question about KYC selfie upload',
            'message' => 'Hello team, I uploaded my passport and selfie. How long does verification take?',
        ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status')
            ->assertRedirect();

        Notification::assertSentOnDemand(
            SupportContactMessageNotification::class,
            function ($notification, $channels, $notifiable) {
                return in_array('mail', $channels, true)
                    && ($notifiable->routes['mail'] ?? null) === 'helpdesk@diasporaplug.eu'
                    && $notification->senderEmail === 'tunde@example.com'
                    && $notification->topic === 'Question about KYC selfie upload';
            }
        );
    }
}
