<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\BusinessUnit;
use App\Models\TransactionCategory;
use App\Models\FiscalYear;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $direktur;
    protected User $bendahara;
    protected User $pengawas;
    protected FiscalYear $fiscalYear;
    protected BusinessUnit $unit;
    protected TransactionCategory $catIncome;
    protected TransactionCategory $catExpense;
    protected TransactionCategory $catCapital;
    protected TransactionCategory $catAsset;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');

        $this->admin = User::role('super-admin')->first();
        $this->direktur = User::role('direktur')->first();
        $this->bendahara = User::role('bendahara')->first();
        $this->pengawas = User::role('pengawas')->first();
        
        $this->fiscalYear = FiscalYear::where('year', 2026)->first();
        $this->unit = BusinessUnit::first();

        // Setup some categories for Laba Rugi testing
        $this->catIncome = TransactionCategory::where('code', 'INC-AGRI')->first();
        $this->catExpense = TransactionCategory::where('code', 'EXP-SALARY')->first();
        $this->catCapital = TransactionCategory::where('code', 'INC-CAPITAL')->first(); // classification: capital_addition
        $this->catAsset = TransactionCategory::where('code', 'EXP-TRUCK')->first(); // classification: asset_acquisition
    }

    /**
     * Test report access rights.
     */
    public function test_guest_cannot_view_reports(): void
    {
        $response = $this->get('/reports/cash-book');
        $response->assertRedirect('/login');

        $response = $this->get('/reports/cash-flow');
        $response->assertRedirect('/login');
    }

    public function test_all_roles_can_view_reports(): void
    {
        foreach ([$this->admin, $this->direktur, $this->bendahara, $this->pengawas] as $user) {
            $this->actingAs($user);
            
            $response = $this->get('/reports/cash-book');
            $response->assertStatus(200);

            $response = $this->get('/reports/cash-flow');
            $response->assertStatus(200);

            $response = $this->get('/reports/monthly-recap');
            $response->assertStatus(200);

            $response = $this->get('/reports/yearly-recap');
            $response->assertStatus(200);

            $response = $this->get('/reports/profit-loss');
            $response->assertStatus(200);

            $response = $this->get('/reports/balance-sheet');
            $response->assertStatus(200);

            $response = $this->get('/reports/assets-list');
            $response->assertStatus(200);

            $response = $this->get('/reports/corrections-list');
            $response->assertStatus(200);
        }
    }

    /**
     * Test Cash Book running balance calculation.
     */
    public function test_cash_book_running_balance(): void
    {
        $this->actingAs($this->bendahara);

        // Record some transactions
        // Trx 1: Income 1.000.000
        Transaction::create([
            'transaction_number' => 'TRX-2026-000001',
            'transaction_date' => '2026-08-01',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->catIncome->id,
            'type' => 'income',
            'amount' => 1000000,
            'recipient_payer_name' => 'Warga A',
            'description' => 'Penjualan sawi',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Trx 2: Expense 300.000
        Transaction::create([
            'transaction_number' => 'TRX-2026-000002',
            'transaction_date' => '2026-08-02',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->catExpense->id,
            'type' => 'expense',
            'amount' => 300000,
            'recipient_payer_name' => 'Toko ATK',
            'description' => 'Kertas hvs',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Trx 3: Income 500.000
        Transaction::create([
            'transaction_number' => 'TRX-2026-000003',
            'transaction_date' => '2026-08-03',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->catIncome->id,
            'type' => 'income',
            'amount' => 500000,
            'recipient_payer_name' => 'Warga B',
            'description' => 'Penjualan cabai',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Access cash book view for August 2026
        $response = $this->get('/reports/cash-book?start_date=2026-08-01&end_date=2026-08-05');
        
        $response->assertStatus(200);
        
        // Assert view has variables and running balance calculates properly
        $transactions = $response->viewData('transactions');
        $this->assertCount(3, $transactions);
        
        // Trx 1 running balance = 1.000.000
        $this->assertEquals(1000000, $transactions[0]->running_balance);
        // Trx 2 running balance = 700.000
        $this->assertEquals(700000, $transactions[1]->running_balance);
        // Trx 3 running balance = 1.200.000
        $this->assertEquals(1200000, $transactions[2]->running_balance);
    }

    /**
     * Test Laba Rugi isolates non-operating categories.
     */
    public function test_profit_loss_isolates_capital_and_fixed_assets(): void
    {
        $this->actingAs($this->bendahara);

        // Record a capital addition (INC-CAPITAL) -> Should be ignored in profit/loss
        Transaction::create([
            'transaction_number' => 'TRX-2026-000004',
            'transaction_date' => '2026-08-01',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->catCapital->id,
            'type' => 'income',
            'amount' => 50000000, // 50 Juta Modal Desa
            'recipient_payer_name' => 'Pemerintah Desa',
            'description' => 'Modal desa',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Record normal income -> included
        Transaction::create([
            'transaction_number' => 'TRX-2026-000005',
            'transaction_date' => '2026-08-01',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->catIncome->id,
            'type' => 'income',
            'amount' => 3000000, // 3 Juta
            'recipient_payer_name' => 'Pembeli',
            'description' => 'Jual bawang',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Record normal expense -> included
        Transaction::create([
            'transaction_number' => 'TRX-2026-000006',
            'transaction_date' => '2026-08-01',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->catExpense->id,
            'type' => 'expense',
            'amount' => 1000000, // 1 Juta
            'recipient_payer_name' => 'Karyawan',
            'description' => 'Gaji sawi',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Record asset acquisition (EXP-TRUCK) -> Should be ignored in profit/loss
        Transaction::create([
            'transaction_number' => 'TRX-2026-000007',
            'transaction_date' => '2026-08-01',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->catAsset->id,
            'type' => 'expense',
            'amount' => 40000000, // 40 Juta Beli Truk
            'recipient_payer_name' => 'Dealer',
            'description' => 'Beli truk operasional',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Access Profit Loss report
        $response = $this->get('/reports/profit-loss?start_date=2026-08-01&end_date=2026-08-05');
        $response->assertStatus(200);

        // Profit should be: 3 Juta (Normal Income) - 1 Juta (Normal Expense) = 2 Juta.
        // Capital (50 Juta) and Asset purchase (40 Juta) must be excluded!
        $netProfit = $response->viewData('netProfit');
        $this->assertEquals(2000000, $netProfit);
    }

    /**
     * Test PDF and Excel export responses.
     */
    public function test_reports_can_be_exported_to_pdf_and_excel(): void
    {
        $this->actingAs($this->bendahara);

        // 1. Cash Book PDF
        $response = $this->get('/reports/cash-book?format=pdf');
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');

        // 2. Cash Book Excel
        $response = $this->get('/reports/cash-book?format=excel');
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // 3. Profit Loss PDF
        $response = $this->get('/reports/profit-loss?format=pdf');
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');

        // 4. Neraca Excel
        $response = $this->get('/reports/balance-sheet?format=excel');
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // 5. Cash Flow PDF
        $response = $this->get('/reports/cash-flow?format=pdf');
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');

        // 6. Cash Flow Excel
        $response = $this->get('/reports/cash-flow?format=excel');
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    /**
     * Test Cash Flow report groupings and calculations.
     */
    public function test_cash_flow_report_calculations(): void
    {
        $this->actingAs($this->bendahara);

        $catLiabilityAdd = TransactionCategory::where('code', 'INC-LOAN')->first();
        $catLiabilityRed = TransactionCategory::where('code', 'EXP-LOAN-REPAY')->first();

        // Saldo Awal (before 2026-08-01)
        // Trx 0: Operating Income 500.000
        Transaction::create([
            'transaction_number' => 'TRX-2026-000000',
            'transaction_date' => '2026-07-31',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->catIncome->id,
            'type' => 'income',
            'amount' => 500000,
            'recipient_payer_name' => 'Warga',
            'description' => 'Pendapatan Juli',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Trx 1: Operating Income 3.000.000
        Transaction::create([
            'transaction_number' => 'TRX-2026-000001',
            'transaction_date' => '2026-08-01',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->catIncome->id,
            'type' => 'income',
            'amount' => 3000000,
            'recipient_payer_name' => 'Pembeli',
            'description' => 'Jual hasil bumi',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Trx 2: Operating Expense 1.000.000
        Transaction::create([
            'transaction_number' => 'TRX-2026-000002',
            'transaction_date' => '2026-08-01',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->catExpense->id,
            'type' => 'expense',
            'amount' => 1000000,
            'recipient_payer_name' => 'Karyawan',
            'description' => 'Gaji bulanan',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Trx 3: Investing Expense (Asset) 5.000.000
        Transaction::create([
            'transaction_number' => 'TRX-2026-000003',
            'transaction_date' => '2026-08-01',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->catAsset->id,
            'type' => 'expense',
            'amount' => 5000000,
            'recipient_payer_name' => 'Supplier',
            'description' => 'Beli mesin giling',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Trx 4: Financing Income (Capital) 10.000.000
        Transaction::create([
            'transaction_number' => 'TRX-2026-000004',
            'transaction_date' => '2026-08-01',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->catCapital->id,
            'type' => 'income',
            'amount' => 10000000,
            'recipient_payer_name' => 'Pemerintah Desa',
            'description' => 'Modal tambahan',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Trx 5: Financing Income (Loan addition) 2.000.000
        Transaction::create([
            'transaction_number' => 'TRX-2026-000005',
            'transaction_date' => '2026-08-01',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $catLiabilityAdd->id,
            'type' => 'income',
            'amount' => 2000000,
            'recipient_payer_name' => 'Bank',
            'description' => 'Pinjaman cair',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Trx 6: Financing Expense (Loan reduction) 1.500.000
        Transaction::create([
            'transaction_number' => 'TRX-2026-000006',
            'transaction_date' => '2026-08-01',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $catLiabilityRed->id,
            'type' => 'expense',
            'amount' => 1500000,
            'recipient_payer_name' => 'Bank',
            'description' => 'Bayar cicilan pokok',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded'
        ]);

        // Access Cash Flow View
        $response = $this->get('/reports/cash-flow?start_date=2026-08-01&end_date=2026-08-05');
        $response->assertStatus(200);

        // Verify calculations
        $this->assertEquals(500000, $response->viewData('startingCash'));
        $this->assertEquals(2000000, $response->viewData('netOperatingCash'));   // 3M - 1M
        $this->assertEquals(-5000000, $response->viewData('netInvestingCash')); // 0 - 5M
        $this->assertEquals(10500000, $response->viewData('netFinancingCash')); // (10M + 2M) - 1.5M = 10.5M
        $this->assertEquals(7500000, $response->viewData('netIncreaseDecrease')); // 2M - 5M + 10.5M = 7.5M
        $this->assertEquals(8000000, $response->viewData('endingCash'));       // 500k + 7.5M = 8M
    }
}
