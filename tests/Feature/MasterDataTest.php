<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\BusinessUnit;
use App\Models\TransactionCategory;
use App\Models\FiscalYear;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $bendahara;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');

        $this->admin = User::role('super-admin')->first();
        $this->bendahara = User::role('bendahara')->first();
    }

    /**
     * Test Unit Usaha CRUD access.
     */
    public function test_super_admin_can_manage_business_units(): void
    {
        $this->actingAs($this->admin);

        // 1. Create Unit
        $response = $this->post('/business-units', [
            'name' => 'Unit Kelapa Sawit',
            'code' => 'U-SAWIT',
            'description' => 'Unit perkebunan kelapa sawit desa.',
        ]);
        $response->assertRedirect('/business-units');
        $this->assertDatabaseHas('business_units', ['code' => 'U-SAWIT']);

        // 2. Edit Unit
        $unit = BusinessUnit::where('code', 'U-SAWIT')->first();
        $response = $this->put('/business-units/' . $unit->id, [
            'name' => 'Unit Kelapa Sawit Raya',
            'code' => 'U-SAWIT-NEW',
            'description' => 'Deskripsi baru.',
            'status' => 'inactive',
        ]);
        $response->assertRedirect('/business-units');
        $this->assertDatabaseHas('business_units', [
            'id' => $unit->id,
            'code' => 'U-SAWIT-NEW',
            'status' => 'inactive',
        ]);

        // 3. Delete Unit
        $response = $this->delete('/business-units/' . $unit->id);
        $response->assertRedirect('/business-units');
        $this->assertDatabaseMissing('business_units', ['id' => $unit->id]);
    }

    public function test_bendahara_cannot_modify_business_units(): void
    {
        $this->actingAs($this->bendahara);

        $response = $this->post('/business-units', [
            'name' => 'Unit Kelapa Sawit',
        ]);
        $response->assertStatus(403); // Forbidden
    }

    public function test_cannot_delete_used_business_unit(): void
    {
        $this->actingAs($this->admin);

        $unit = BusinessUnit::first();
        $category = TransactionCategory::first();
        $fy = FiscalYear::first();

        // Create transaction to make unit "used"
        Transaction::create([
            'transaction_number' => 'TRX-2026-000001',
            'transaction_date' => '2026-08-03',
            'fiscal_year_id' => $fy->id,
            'business_unit_id' => $unit->id,
            'transaction_category_id' => $category->id,
            'type' => 'income',
            'amount' => 500000,
            'description' => 'Test Transaction',
            'creator_id' => $this->admin->id,
            'status' => 'recorded',
        ]);

        $response = $this->delete('/business-units/' . $unit->id);
        $response->assertRedirect('/business-units');
        $response->assertSessionHas('toast_error');
        $this->assertDatabaseHas('business_units', ['id' => $unit->id]);
    }

    /**
     * Test Kategori Transaksi CRUD & locking rules.
     */
    public function test_super_admin_can_manage_categories(): void
    {
        $this->actingAs($this->admin);

        // 1. Create Category
        $response = $this->post('/categories', [
            'name' => 'Pendapatan Warung Desa',
            'code' => 'INC-WARUNG',
            'type' => 'income',
            'classification' => 'other',
            'description' => 'Kategori pendapatan warung makan desa.',
        ]);
        $response->assertRedirect('/categories');
        $this->assertDatabaseHas('transaction_categories', ['code' => 'INC-WARUNG']);

        // 2. Edit Category
        $cat = TransactionCategory::where('code', 'INC-WARUNG')->first();
        $response = $this->put('/categories/' . $cat->id, [
            'name' => 'Pendapatan Warung Desa Baru',
            'code' => 'INC-WARUNG-NEW',
            'type' => 'expense',
            'classification' => 'operational_expense',
            'description' => 'Keterangan baru.',
            'status' => 'inactive',
        ]);
        $response->assertRedirect('/categories');
        $this->assertDatabaseHas('transaction_categories', [
            'id' => $cat->id,
            'code' => 'INC-WARUNG-NEW',
            'type' => 'expense',
            'status' => 'inactive',
        ]);

        // 3. Delete Category
        $response = $this->delete('/categories/' . $cat->id);
        $response->assertRedirect('/categories');
        $this->assertDatabaseMissing('transaction_categories', ['id' => $cat->id]);
    }

    public function test_cannot_delete_used_category_and_main_identity_is_locked(): void
    {
        $this->actingAs($this->admin);

        $unit = BusinessUnit::first();
        $category = TransactionCategory::first();
        $fy = FiscalYear::first();

        // Create transaction to make category "used"
        Transaction::create([
            'transaction_number' => 'TRX-2026-000001',
            'transaction_date' => '2026-08-03',
            'fiscal_year_id' => $fy->id,
            'business_unit_id' => $unit->id,
            'transaction_category_id' => $category->id,
            'type' => 'income',
            'amount' => 500000,
            'description' => 'Test Transaction',
            'creator_id' => $this->admin->id,
            'status' => 'recorded',
        ]);

        // Try deleting category -> rejected
        $response = $this->delete('/categories/' . $category->id);
        $response->assertRedirect('/categories');
        $response->assertSessionHas('toast_error');
        $this->assertDatabaseHas('transaction_categories', ['id' => $category->id]);

        // Try editing main identity -> locked, only status and description can change
        $response = $this->put('/categories/' . $category->id, [
            'name' => 'Hacked Category Name',
            'code' => 'HACKED-CODE',
            'type' => 'expense',
            'classification' => 'operational_expense',
            'description' => 'Updated Description Only',
            'status' => 'inactive',
        ]);
        $response->assertRedirect('/categories');
        
        // Assert database main identity didn't change, but description and status did
        $freshCategory = $category->fresh();
        $this->assertEquals($category->name, $freshCategory->name);
        $this->assertEquals($category->code, $freshCategory->code);
        $this->assertEquals($category->type, $freshCategory->type);
        $this->assertEquals($category->classification, $freshCategory->classification);
        $this->assertEquals('Updated Description Only', $freshCategory->description);
        $this->assertEquals('inactive', $freshCategory->status);
    }

    /**
     * Test Tahun Buku rules.
     */
    public function test_super_admin_can_manage_fiscal_years(): void
    {
        $this->actingAs($this->admin);

        // 1. Create new year
        $response = $this->post('/settings/fiscal-years', [
            'year' => 2027,
        ]);
        $response->assertRedirect('/settings/fiscal-years');
        $this->assertDatabaseHas('fiscal_years', ['year' => 2027, 'status' => 'closed']);

        // 2. Close active year
        $activeYear = FiscalYear::where('year', 2026)->first();
        $response = $this->post('/settings/fiscal-years/' . $activeYear->id . '/close');
        $response->assertRedirect('/settings/fiscal-years');
        $this->assertEquals('closed', $activeYear->fresh()->status);

        // 3. Reopen closed year without reason -> fails validation
        $response = $this->post('/settings/fiscal-years/' . $activeYear->id . '/reopen', [
            'reopened_reason' => '',
        ]);
        $response->assertSessionHasErrors('reopened_reason');

        // 4. Reopen with valid reason -> success
        $response = $this->post('/settings/fiscal-years/' . $activeYear->id . '/reopen', [
            'reopened_reason' => 'Perlu memasukkan koreksi transaksi tertinggal',
        ]);
        $response->assertRedirect('/settings/fiscal-years');
        $this->assertEquals('reopened', $activeYear->fresh()->status);
    }

    public function test_super_admin_can_manage_and_reset_bumdes_profile_assets(): void
    {
        $this->actingAs($this->admin);

        \Illuminate\Support\Facades\Storage::fake('public');

        $logo = \Illuminate\Http\UploadedFile::fake()->image('logo.jpg', 100, 100);
        $signature = \Illuminate\Http\UploadedFile::fake()->image('sig.png', 100, 100);

        // 1. Update profile with logo & signature
        $response = $this->put('/settings/bumdes', [
            'name' => 'BUMDes Karya Makmur Test',
            'legal_number' => 'AHU-TEST.01',
            'phone' => '08999999999',
            'email' => 'test@karyamakmur.com',
            'address' => 'Jalan Kebangsaan',
            'report_location' => 'Desa Makmur',
            'director_name' => 'Direktur Utama',
            'treasurer_name' => 'Bendahara Utama',
            'logo' => $logo,
            'signature' => $signature,
        ]);

        $response->assertRedirect('/settings/bumdes');
        $this->assertDatabaseHas('bumdes_profiles', [
            'name' => 'BUMDes Karya Makmur Test',
            'legal_number' => 'AHU-TEST.01',
        ]);

        $profile = \App\Models\BumdesProfile::first();
        $this->assertNotNull($profile->logo_path);
        $this->assertNotNull($profile->signature_path);

        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($profile->logo_path);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($profile->signature_path);

        $oldLogoPath = $profile->logo_path;
        $oldSignaturePath = $profile->signature_path;

        // 2. Clear/reset logo and signature using delete flags
        $response = $this->put('/settings/bumdes', [
            'name' => 'BUMDes Karya Makmur Test',
            'legal_number' => 'AHU-TEST.01',
            'phone' => '08999999999',
            'email' => 'test@karyamakmur.com',
            'address' => 'Jalan Kebangsaan',
            'report_location' => 'Desa Makmur',
            'director_name' => 'Direktur Utama',
            'treasurer_name' => 'Bendahara Utama',
            'delete_logo' => '1',
            'delete_signature' => '1',
        ]);

        $response->assertRedirect('/settings/bumdes');
        
        $profile = $profile->fresh();
        $this->assertNull($profile->logo_path);
        $this->assertNull($profile->signature_path);

        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($oldLogoPath);
        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($oldSignaturePath);
    }
}
