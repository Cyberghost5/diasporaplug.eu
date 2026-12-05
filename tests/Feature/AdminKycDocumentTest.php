<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminKycDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_inspect_view_and_download_artisan_image_and_pdf_kyc_documents(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'ADMIN']);
        $artisanUser = User::factory()->create(['role' => 'ARTISAN']);

        $idPath = UploadedFile::fake()->image('passport.png', 400, 300)->store('kyc_private/id_docs', 'local');
        $addressPath = UploadedFile::fake()->create('utility-bill.pdf', 120, 'application/pdf')->store('kyc_private/address_docs', 'local');

        $artisan = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Kemi Culinary Paris',
            'slug' => 'kemi-culinary-paris-' . uniqid(),
            'city' => 'Paris',
            'country' => 'France',
            'country_code' => 'FR',
            'currency' => 'EUR',
            'kyc_status' => 'PENDING',
            'kyc_id_doc_path' => $idPath,
            'kyc_address_doc_path' => $addressPath,
        ]);

        // 1. Admin KYC queue page includes document preview & download URLs
        $this->actingAs($admin)
            ->get(route('admin.kyc'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/KycQueue')
                ->where('artisans.data.0.kyc_id_document.exists', true)
                ->where('artisans.data.0.kyc_id_document.is_image', true)
                ->where('artisans.data.0.kyc_id_document.view_url', route('admin.kyc.document.view', ['artisan' => $artisan->id, 'type' => 'id']))
                ->where('artisans.data.0.kyc_id_document.download_url', route('admin.kyc.document.download', ['artisan' => $artisan->id, 'type' => 'id']))
                ->where('artisans.data.0.kyc_address_document.exists', true)
                ->where('artisans.data.0.kyc_address_document.is_pdf', true)
                ->where('artisans.data.0.kyc_address_document.view_url', route('admin.kyc.document.view', ['artisan' => $artisan->id, 'type' => 'address']))
                ->where('artisans.data.0.kyc_address_document.download_url', route('admin.kyc.document.download', ['artisan' => $artisan->id, 'type' => 'address']))
            );

        // 2. View inline image ID document
        $viewId = $this->actingAs($admin)
            ->get(route('admin.kyc.document.view', ['artisan' => $artisan->id, 'type' => 'id']));
        $viewId->assertOk();
        $viewId->assertHeader('content-type', 'image/png');
        $this->assertStringContainsString('inline;', (string) $viewId->headers->get('content-disposition'));

        // 3. Download image ID document
        $downloadId = $this->actingAs($admin)
            ->get(route('admin.kyc.document.download', ['artisan' => $artisan->id, 'type' => 'id']));
        $downloadId->assertOk();
        $this->assertStringContainsString('attachment;', (string) $downloadId->headers->get('content-disposition'));
        $this->assertStringContainsString('kemi-culinary-paris-government-id.png', (string) $downloadId->headers->get('content-disposition'));

        // 4. View inline PDF address document
        $viewAddress = $this->actingAs($admin)
            ->get(route('admin.kyc.document.view', ['artisan' => $artisan->id, 'type' => 'address']));
        $viewAddress->assertOk();
        $viewAddress->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('inline;', (string) $viewAddress->headers->get('content-disposition'));

        // 5. Download PDF address document
        $downloadAddress = $this->actingAs($admin)
            ->get(route('admin.kyc.document.download', ['artisan' => $artisan->id, 'type' => 'address']));
        $downloadAddress->assertOk();
        $this->assertStringContainsString('attachment;', (string) $downloadAddress->headers->get('content-disposition'));
        $this->assertStringContainsString('kemi-culinary-paris-proof-of-address.pdf', (string) $downloadAddress->headers->get('content-disposition'));
    }

    public function test_non_admin_cannot_access_kyc_documents_and_missing_files_return_404(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'ADMIN']);
        $client = User::factory()->create(['role' => 'CLIENT']);
        $artisanUser = User::factory()->create(['role' => 'ARTISAN']);

        $idPath = UploadedFile::fake()->image('id.jpg')->store('kyc_private/id_docs', 'local');

        $artisan = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Lagos Barbers Berlin',
            'slug' => 'lagos-barbers-' . uniqid(),
            'city' => 'Berlin',
            'country' => 'Germany',
            'country_code' => 'DE',
            'currency' => 'EUR',
            'kyc_status' => 'PENDING',
            'kyc_id_doc_path' => $idPath,
            'kyc_address_doc_path' => null,
        ]);

        // Client cannot view or download KYC docs
        $this->actingAs($client)
            ->get(route('admin.kyc.document.view', ['artisan' => $artisan->id, 'type' => 'id']))
            ->assertForbidden();

        $this->actingAs($client)
            ->get(route('admin.kyc.document.download', ['artisan' => $artisan->id, 'type' => 'id']))
            ->assertForbidden();

        // Missing address document returns 404 for Admin
        $this->actingAs($admin)
            ->get(route('admin.kyc.document.view', ['artisan' => $artisan->id, 'type' => 'address']))
            ->assertNotFound();
    }
}
