<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminCategoryCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_edit_toggle_and_delete_artisan_categories(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $artisanUser = User::factory()->create(['role' => 'ARTISAN']);
        ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Kemi Beauty',
            'slug' => 'kemi-beauty-' . uniqid(),
            'city' => 'Paris',
            'country' => 'France',
            'country_code' => 'FR',
            'currency' => 'EUR',
            'kyc_status' => 'NOT_SUBMITTED',
        ]);

        // 1. Admin creates a category
        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Bridal Makeup',
                'tagline' => 'Luxury wedding glam & Gele tying',
                'icon' => 'Heart',
                'starting_price' => 85,
                'sort_order' => 1,
                'is_active' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $category = Category::where('slug', 'bridal-makeup')->firstOrFail();
        $this->assertSame('Bridal Makeup', $category->name);
        $this->assertTrue($category->is_active);

        // 2. Verify category appears dynamically on Admin Categories, Explore, and Artisan Onboarding
        $this->actingAs($admin)
            ->get(route('admin.categories'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Categories')
                ->where('categories.0.name', 'Bridal Makeup')
                ->where('categories.0.slug', 'bridal-makeup')
            );

        $this->actingAs($artisanUser)
            ->get(route('artisan.onboarding'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('categories.0.slug', 'bridal-makeup')
            );

        // 3. Admin updates category details
        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category->id), [
                'name' => 'Bridal & Editorial Makeup',
                'slug' => 'bridal-editorial-makeup',
                'tagline' => 'Updated bridal glam tagline',
                'icon' => 'Sparkles',
                'starting_price' => 95,
                'sort_order' => 2,
                'is_active' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $category->refresh();
        $this->assertSame('Bridal & Editorial Makeup', $category->name);
        $this->assertSame('bridal-editorial-makeup', $category->slug);
        $this->assertSame(95, $category->starting_price);

        // 4. Toggle hides category from artisan onboarding while keeping it in Admin
        $this->actingAs($admin)
            ->post(route('admin.categories.toggle', $category->id))
            ->assertRedirect();

        $this->assertFalse($category->fresh()->is_active);

        $this->actingAs($artisanUser)
            ->get(route('artisan.onboarding'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('categories', 0));

        // 5. Admin deletes category
        $this->actingAs($admin)
            ->delete(route('admin.categories.delete', $category->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_non_admin_cannot_access_or_mutate_categories(): void
    {
        $client = User::factory()->create(['role' => 'CLIENT']);
        $category = Category::create([
            'name' => 'Barbers',
            'slug' => 'barbers',
            'icon' => 'Scissors',
            'starting_price' => 25,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($client)
            ->get(route('admin.categories'))
            ->assertForbidden();

        $this->actingAs($client)
            ->post(route('admin.categories.store'), ['name' => 'New Cat'])
            ->assertForbidden();

        $this->actingAs($client)
            ->put(route('admin.categories.update', $category->id), ['name' => 'Hack'])
            ->assertForbidden();

        $this->actingAs($client)
            ->delete(route('admin.categories.delete', $category->id))
            ->assertForbidden();

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Barbers']);
    }
}
