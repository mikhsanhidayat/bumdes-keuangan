<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\BusinessUnit;
use App\Models\FiscalYear;
use App\Models\TransactionCategory;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutomationNeracaTest extends TestCase
{
    use RefreshDatabase;

    protected User $bendahara;
    protected FiscalYear $fiscalYear;
    protected BusinessUnit $unit;
    
    protected TransactionCategory $catLiabilityAdd;
    protected TransactionCategory $catLiabilityRed;
    protected TransactionCategory $catCapitalAdd;
    protected TransactionCategory $catNormalIncome;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');

        $this->bendahara = User::role('bendahara')->first();
        $this->fiscalYear = FiscalYear::where('year', 2026)->first();
        $this->unit = BusinessUnit::first();

        // 1. Create categories with new classifications (use seeded if exists, or create unique test ones)
        $this->catLiabilityAdd = TransactionCategory::where('code', 'INC-LOAN')->first();
        if (!$this->catLiabilityAdd) {
            $this->catLiabilityAdd = TransactionCategory::create([
                'name' => 'Pinjaman Bank Mandiri',
                'code' => 'INC-LOAN-MANDIRI',
                'type' => 'income',
                'classification' => 'liability_addition',
                'status' => 'active'
            ]);
        }

        $this->catLiabilityRed = TransactionCategory::where('code', 'EXP-LOAN-REPAY')->first();
        if (!$this->catLiabilityRed) {
            $this->catLiabilityRed = TransactionCategory::create([
                'name' => 'Bayar Pokok Pinjaman',
                'code' => 'EXP-LOAN-REPAY-TEST',
                'type' => 'expense',
                'classification' => 'liability_reduction',
                'status' => 'active'
            ]);
        }

        $this->catCapitalAdd = TransactionCategory::where('code', 'INC-CAPITAL')->first();
        $this->catNormalIncome = TransactionCategory::where('code', 'INC-AGRI')->first();
    }

    /**
     * Test liability addition increases both cash and liabilities, keeping Neraca balanced.
     */
    public function test_receiving_loan_balances_neraca_and_excludes_from_laba_rugi(): void
    {
        $this->actingAs($this->bendahara);

        // Record a normal income of 1.000.000 (so cash has some starting funds)
        Transaction::create([
            'transaction_number' => 'TRX-2026-000001',
            'transaction_date' => '2026-08-01',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->catNormalIncome->id,
            'type' => 'income',
            'amount' => 1000000,
            'recipient_payer_name' => 'Warga',
            'description' => 'Penjualan hasil bumi',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Record loan receipt of 50.000.000
        Transaction::create([
            'transaction_number' => 'TRX-2026-000002',
            'transaction_date' => '2026-08-02',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->catLiabilityAdd->id,
            'type' => 'income',
            'amount' => 50000000,
            'recipient_payer_name' => 'Bank Mandiri',
            'description' => 'Pencairan utang modal kerja',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // 1. Get Neraca Sederhana
        $response = $this->get('/reports/balance-sheet?as_of_date=2026-08-05');
        $response->assertStatus(200);

        // Cash Balance = 1.000.000 + 50.000.000 = 51.000.000
        $this->assertEquals(51000000, $response->viewData('cashBalance'));
        // Liabilities = 50.000.000 (dynamically added)
        $this->assertEquals(50000000, $response->viewData('liabilities'));
        // Current Profit = 1.000.000 (normal income only, loan is excluded!)
        $this->assertEquals(1000000, $response->viewData('currentProfit'));
        // Discrepancy = 0 (Balanced!)
        $this->assertEquals(0, $response->viewData('discrepancy'));

        // 2. Get Laba Rugi
        $response = $this->get('/reports/profit-loss?start_date=2026-08-01&end_date=2026-08-05');
        $response->assertStatus(200);
        // Profit should only count normal income (1.000.000), loan (50m) is excluded!
        $this->assertEquals(1000000, $response->viewData('netProfit'));

        // 3. Get /balances page (Saldo Neraca)
        $response = $this->get('/balances');
        $response->assertStatus(200);
        $this->assertEquals(51000000, $response->viewData('cashBalance'));
        $this->assertEquals(50000000, $response->viewData('liabilitiesValue'));
        $this->assertEquals(1000000, $response->viewData('currentNetIncome'));
        $this->assertEquals(0, $response->viewData('discrepancy'));
    }

    /**
     * Test liability reduction decreases both cash and liabilities, keeping Neraca balanced.
     */
    public function test_repaying_loan_balances_neraca_and_excludes_from_laba_rugi(): void
    {
        $this->actingAs($this->bendahara);

        // Record loan receipt of 50.000.000
        Transaction::create([
            'transaction_number' => 'TRX-2026-000001',
            'transaction_date' => '2026-08-01',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->catLiabilityAdd->id,
            'type' => 'income',
            'amount' => 50000000,
            'recipient_payer_name' => 'Bank Mandiri',
            'description' => 'Pencairan pinjaman',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Record loan repayment of 20.000.000
        Transaction::create([
            'transaction_number' => 'TRX-2026-000002',
            'transaction_date' => '2026-08-02',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->catLiabilityRed->id,
            'type' => 'expense',
            'amount' => 20000000,
            'recipient_payer_name' => 'Bank Mandiri',
            'description' => 'Bayar cicilan pokok',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Get Neraca Sederhana
        $response = $this->get('/reports/balance-sheet?as_of_date=2026-08-05');
        $response->assertStatus(200);

        // Cash Balance = 50.000.000 - 20.000.000 = 30.000.000
        $this->assertEquals(30000000, $response->viewData('cashBalance'));
        // Liabilities = 50.000.000 - 20.000.000 = 30.000.000 (dynamically reduced)
        $this->assertEquals(30000000, $response->viewData('liabilities'));
        // Discrepancy = 0 (Balanced!)
        $this->assertEquals(0, $response->viewData('discrepancy'));

        // Get Laba Rugi
        $response = $this->get('/reports/profit-loss?start_date=2026-08-01&end_date=2026-08-05');
        $response->assertStatus(200);
        // Profit should be 0 because both borrowing and repaying are excluded!
        $this->assertEquals(0, $response->viewData('netProfit'));

        // Get /balances page (Saldo Neraca)
        $response = $this->get('/balances');
        $response->assertStatus(200);
        $this->assertEquals(30000000, $response->viewData('cashBalance'));
        $this->assertEquals(30000000, $response->viewData('liabilitiesValue'));
        $this->assertEquals(0, $response->viewData('currentNetIncome'));
        $this->assertEquals(0, $response->viewData('discrepancy'));
    }

    /**
     * Test capital addition increases cash and additional capital, keeping Neraca balanced.
     */
    public function test_receiving_capital_balances_neraca_and_excludes_from_laba_rugi(): void
    {
        $this->actingAs($this->bendahara);

        // Record a capital addition of 25.000.000
        Transaction::create([
            'transaction_number' => 'TRX-2026-000001',
            'transaction_date' => '2026-08-01',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->catCapitalAdd->id,
            'type' => 'income',
            'amount' => 25000000,
            'recipient_payer_name' => 'Pemerintah Desa',
            'description' => 'Penyertaan modal APBDes tambahan',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Get Neraca Sederhana
        $response = $this->get('/reports/balance-sheet?as_of_date=2026-08-05');
        $response->assertStatus(200);

        // Cash Balance = 25.000.000
        $this->assertEquals(25000000, $response->viewData('cashBalance'));
        // Additional Capital = 25.000.000
        $this->assertEquals(25000000, $response->viewData('additionalCapital'));
        // Discrepancy = 0 (Balanced!)
        $this->assertEquals(0, $response->viewData('discrepancy'));

        // Get Laba Rugi
        $response = $this->get('/reports/profit-loss?start_date=2026-08-01&end_date=2026-08-05');
        $response->assertStatus(200);
        // Excluded from profit!
        $this->assertEquals(0, $response->viewData('netProfit'));

        // Get /balances page (Saldo Neraca)
        $response = $this->get('/balances');
        $response->assertStatus(200);
        $this->assertEquals(25000000, $response->viewData('cashBalance'));
        $this->assertEquals(25000000, $response->viewData('totalCapital')); // (initial: 0 + additional: 25.000.000)
        $this->assertEquals(0, $response->viewData('currentNetIncome'));
        $this->assertEquals(0, $response->viewData('discrepancy'));
    }
}
