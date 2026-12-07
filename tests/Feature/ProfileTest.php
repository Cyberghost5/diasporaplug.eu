<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_user_can_upload_and_remove_avatar_on_profile_page(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['avatar_url' => null]);

        $file = UploadedFile::fake()->image('avatar.png', 200, 200);

        $uploadResponse = $this->actingAs($user)->post('/profile', [
            '_method' => 'patch',
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $file,
        ]);

        $uploadResponse->assertSessionHasNoErrors()->assertRedirect('/profile');

        $user->refresh();
        $this->assertNotNull($user->avatar_url);
        $this->assertStringStartsWith('/storage/avatars/', $user->avatar_url);
        $storedPath = str_replace('/storage/', '', $user->avatar_url);
        Storage::disk('public')->assertExists($storedPath);

        // Route serves stored avatar cleanly even without symlink
        $this->get($user->avatar_url)->assertOk();

        // Remove avatar
        $removeResponse = $this->actingAs($user)->post('/profile', [
            '_method' => 'patch',
            'name' => $user->name,
            'email' => $user->email,
            'remove_avatar' => true,
        ]);

        $removeResponse->assertSessionHasNoErrors()->assertRedirect('/profile');
        $this->assertNull($user->fresh()->avatar_url);
        Storage::disk('public')->assertMissing($storedPath);
    }

    public function test_existing_customer_without_phone_is_flagged_for_prompt_until_saved_with_country_code(): void
    {
        $customer = User::factory()->create([
            'role' => 'CLIENT',
            'phone' => null,
        ]);

        // After logging in, Inertia shares auth.needs_phone_update = true
        $this->actingAs($customer)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.needs_phone_update', true)
            );

        // Phone without a + country code is rejected
        $this->actingAs($customer)
            ->from('/dashboard')
            ->patch('/profile/phone', [
                'phone' => '0612345678',
            ])
            ->assertRedirect('/dashboard')
            ->assertSessionHasErrors('phone');

        // Phone with country code is normalized and clears the prompt
        $this->actingAs($customer)
            ->from('/dashboard')
            ->patch('/profile/phone', [
                'phone' => '+44 7700 900077',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/dashboard');

        $customer->refresh();
        $this->assertSame('+447700900077', $customer->phone);

        $this->actingAs($customer)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.needs_phone_update', false)
            );
    }

    public function test_profile_update_validates_and_saves_phone_with_country_code(): void
    {
        $user = User::factory()->create(['phone' => null]);

        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => '08012345678',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors('phone');

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => '+234 801-234-5678',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame('+2348012345678', $user->fresh()->phone);
    }
}
