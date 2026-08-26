<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\BusinessUnit;
use App\Models\FiscalYear;
use App\Models\Asset;
use App\Models\BalanceEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetAndBalanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $bendahara;
    protected FiscalYear $fiscalYear;
    protected BusinessUnit $unit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');

        $this->admin = User::role('super-admin')->first();
        $this->bendahara = User::role('bendahara')->first();
        $this->fiscalYear = FiscalYear::where('year', 2026)->first();
        $this->unit = BusinessUnit::first();
    }

    /**
     * Test Asset CRUD operations.
     */
    public function test_super_admin_can_manage_assets(): void
    {
        $this->actingAs($this->admin);

        // 1. Create Asset
        $response = $this->post('/assets', [
            'name' => 'Mesin Parut Kelapa',
            'acquisition_date' => '2026-08-03',
            'acquisition_value' => 4500000,
            'quantity' => 1,
            'unit' => 'Unit',
            'asset_group' => 'mesin_peralatan',
            'business_unit_id' => $this->unit->id,
            'condition' => 'baik',
            'description' => 'Mesin pemotong kelapa parut listrik desa.',
            'acquisition_source' => 'saldo_awal',
        ]);

        $response->assertRedirect('/assets');
        $this->assertDatabaseHas('assets', [
            'code' => 'AST-03082026-0001',
            'name' => 'Mesin Parut Kelapa',
            'acquisition_value' => 4500000,
            'capital_transaction_id' => null,
            'expense_transaction_id' => null,
        ]);

        // Verify balance entry initial capital was automatically updated
        $entry = BalanceEntry::where('fiscal_year_id', $this->fiscalYear->id)->first();
        $this->assertEquals(4500000, (float)$entry->initial_capital_value);

        // 2. Edit Asset
        $asset = Asset::where('code', 'AST-03082026-0001')->first();
        $response = $this->put('/assets/' . $asset->id, [
            'name' => 'Mesin Parut Kelapa Baru',
            'acquisition_date' => '2026-08-03',
            'acquisition_value' => 4500000,
            'quantity' => 2, // Total value increases to 9,000,000
            'unit' => 'Buah',
            'asset_group' => 'mesin_peralatan',
            'business_unit_id' => $this->unit->id,
            'condition' => 'rusak_ringan',
            'description' => 'Keterangan baru.',
            'status' => 'released',
        ]);

        $response->assertRedirect('/assets');
        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'name' => 'Mesin Parut Kelapa Baru',
            'quantity' => 2,
            'unit' => 'Buah',
            'status' => 'released',
        ]);

        // Verify balance entry initial capital was automatically increased
        $entry->refresh();
        $this->assertEquals(9000000, (float)$entry->initial_capital_value);

        // 3. Delete Asset
        $response = $this->delete('/assets/' . $asset->id);
        $response->assertRedirect('/assets');
        $this->assertDatabaseMissing('assets', ['id' => $asset->id]);

        // Verify balance entry initial capital was automatically decreased back to 0
        $entry->refresh();
        $this->assertEquals(0, (float)$entry->initial_capital_value);
    }

    public function test_non_admin_cannot_modify_assets(): void
    {
        $pengawas = User::role('pengawas')->first();
        $this->actingAs($pengawas);

        $response = $this->post('/assets', [
            'name' => 'Mesin Parut Kelapa',
        ]);
        $response->assertStatus(403);
    }

    public function test_create_asset_with_cash_acquisitions_creates_transactions(): void
    {
        $this->actingAs($this->admin);

        $expenseCategory = \App\Models\TransactionCategory::where('classification', 'asset_acquisition')->first();

        $response = $this->post('/assets', [
            'name' => 'Mobil Box L300',
            'acquisition_date' => '2026-08-03',
            'acquisition_value' => 50000000,
            'quantity' => 1,
            'unit' => 'Unit',
            'asset_group' => 'kendaraan',
            'business_unit_id' => $this->unit->id,
            'condition' => 'baik',
            'description' => 'Mobil box operasional tunai.',
            'acquisition_source' => 'cash',
            'expense_category_id' => $expenseCategory->id,
        ]);

        $response->assertRedirect('/assets');

        // Verify Asset is created
        $asset = Asset::where('name', 'Mobil Box L300')->first();
        $this->assertNotNull($asset);
        $this->assertNull($asset->capital_transaction_id);
        $this->assertNotNull($asset->expense_transaction_id);

        // Verify Expense Transaction is created
        $this->assertDatabaseHas('transactions', [
            'id' => $asset->expense_transaction_id,
            'type' => 'expense',
            'amount' => 50000000,
            'transaction_category_id' => $expenseCategory->id,
        ]);

        // Verify Delete Asset also deletes transaction
        $expenseTxId = $asset->expense_transaction_id;
        $deleteResponse = $this->delete('/assets/' . $asset->id);
        $deleteResponse->assertRedirect('/assets');

        $this->assertDatabaseMissing('assets', ['id' => $asset->id]);
        $this->assertDatabaseMissing('transactions', ['id' => $expenseTxId]);
    }

    public function test_create_asset_with_grant_acquisitions_creates_transactions(): void
    {
        $this->actingAs($this->admin);

        $capitalCategory = \App\Models\TransactionCategory::where('classification', 'capital_addition')->first();
        $expenseCategory = \App\Models\TransactionCategory::where('classification', 'asset_acquisition')->first();

        $response = $this->post('/assets', [
            'name' => 'Kompresor Angin',
            'acquisition_date' => '2026-08-03',
            'acquisition_value' => 5000000,
            'quantity' => 2, // Total = 10,000,000
            'unit' => 'Unit',
            'asset_group' => 'mesin_peralatan',
            'business_unit_id' => $this->unit->id,
            'condition' => 'baik',
            'description' => 'Hibah kompresor dari desa.',
            'acquisition_source' => 'grant',
            'capital_category_id' => $capitalCategory->id,
            'expense_category_id' => $expenseCategory->id,
        ]);

        $response->assertRedirect('/assets');

        // Verify Asset is created
        $asset = Asset::where('name', 'Kompresor Angin')->first();
        $this->assertNotNull($asset);
        $this->assertNotNull($asset->capital_transaction_id);
        $this->assertNotNull($asset->expense_transaction_id);

        // Verify Transactions
        $this->assertDatabaseHas('transactions', [
            'id' => $asset->capital_transaction_id,
            'type' => 'income',
            'amount' => 10000000,
            'transaction_category_id' => $capitalCategory->id,
        ]);
        $this->assertDatabaseHas('transactions', [
            'id' => $asset->expense_transaction_id,
            'type' => 'expense',
            'amount' => 10000000,
            'transaction_category_id' => $expenseCategory->id,
        ]);

        // Verify update edits transaction amounts
        $updateResponse = $this->put('/assets/' . $asset->id, [
            'name' => 'Kompresor Angin Baru',
            'acquisition_date' => '2026-08-04',
            'acquisition_value' => 6000000, // Total = 12,000,000
            'quantity' => 2,
            'unit' => 'Unit',
            'asset_group' => 'mesin_peralatan',
            'business_unit_id' => $this->unit->id,
            'condition' => 'baik',
            'description' => 'Hibah kompresor dari desa update.',
            'status' => 'active',
        ]);
        $updateResponse->assertRedirect('/assets');

        $this->assertDatabaseHas('transactions', [
            'id' => $asset->capital_transaction_id,
            'amount' => 12000000,
            'transaction_date' => '2026-08-04',
        ]);
        $this->assertDatabaseHas('transactions', [
            'id' => $asset->expense_transaction_id,
            'amount' => 12000000,
            'transaction_date' => '2026-08-04',
        ]);

        // Verify Delete deletes both transactions
        $capitalTxId = $asset->capital_transaction_id;
        $expenseTxId = $asset->expense_transaction_id;

        $deleteResponse = $this->delete('/assets/' . $asset->id);
        $deleteResponse->assertRedirect('/assets');

        $this->assertDatabaseMissing('assets', ['id' => $asset->id]);
        $this->assertDatabaseMissing('transactions', ['id' => $capitalTxId]);
        $this->assertDatabaseMissing('transactions', ['id' => $expenseTxId]);
    }

    /**
     * Test Starting Balance sheet inputs.
     */
    public function test_super_admin_can_update_neraca_starting_balances(): void
    {
        $this->actingAs($this->admin);

        // Fetch balance entry view to trigger automatically creation of entry
        $this->get('/balances');

        $entry = BalanceEntry::where('fiscal_year_id', $this->fiscalYear->id)->first();
        $this->assertNotNull($entry);

        // Update balances
        $response = $this->put('/balances/' . $entry->id, [
            'as_of_date' => '2026-01-01',
            'cash_value' => 5000000, // 5 Juta
            'inventory_value' => 15000000, // 15 Juta
            'other_non_cash_assets_value' => 5000000, // 5 Juta
            'liabilities_value' => 2000000, // 2 Juta
            'initial_capital_value' => 10000000, // 10 Juta
            'additional_capital_value' => 3000000, // 3 Juta
            'retained_earnings_value' => 5000000, // 5 Juta
        ]);

        $response->assertRedirect('/balances');
        $this->assertDatabaseHas('balance_entries', [
            'id' => $entry->id,
            'inventory_value' => 15000000,
            'liabilities_value' => 2000000,
            'initial_capital_value' => 10000000,
        ]);
    }

    public function test_non_admin_cannot_update_neraca_starting_balances(): void
    {
        $this->actingAs($this->bendahara);

        // Create or get balance entry using admin first
        $entry = BalanceEntry::firstOrCreate([
            'fiscal_year_id' => $this->fiscalYear->id,
        ], [
            'as_of_date' => '2026-01-01',
        ]);

        // Non-admin try to update -> rejected
        $response = $this->put('/balances/' . $entry->id, [
            'as_of_date' => '2026-01-01',
            'cash_value' => 5000000,
            'inventory_value' => 10000000,
            'other_non_cash_assets_value' => 5000000,
            'liabilities_value' => 2000000,
            'initial_capital_value' => 10000000,
            'additional_capital_value' => 3000000,
            'retained_earnings_value' => 5000000,
        ]);

        $response->assertStatus(403);
    }
}
